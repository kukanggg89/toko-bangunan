<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use App\Support\Kilometer;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public const MAX_ADDRESSES = 10;

    public function __construct(
        private CartService $cartService,
        private FulfillmentService $fulfillment,
    ) {}

    public function prepare(User $user, ?array $directItem): array
    {
        $requested = $this->requestedItems($user->id, $directItem);
        if ($requested === []) {
            return ['issue' => 'empty'];
        }

        $variants = $this->variantsFor(array_keys($requested));
        $shortages = $this->shortages($requested, $variants);
        if ($shortages !== []) {
            return ['issue' => 'shortage', 'shortages' => $shortages];
        }

        $lines = $this->lines($requested, $variants);
        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->latest('id')
            ->get()
            ->map($this->toAddressOption(...))
            ->all();

        return [
            'items' => $lines,
            'subtotal' => array_sum(array_column($lines, 'subtotal')),
            'addresses' => $addresses,
            'canAddAddress' => count($addresses) < self::MAX_ADDRESSES,
            'deliveryOpen' => $this->fulfillment->deliveryOpen(),
            'storePoint' => $this->fulfillment->storePoint(),
            'rates' => $this->fulfillment->rates(),
            'maxDistanceKm' => $this->fulfillment->maxDistanceKm(),
            'pickupDates' => $this->fulfillment->pickupDates(),
        ];
    }

    public function placeOrder(User $user, array $input, ?array $directItem): array
    {
        $doneKey = "checkout-done:{$user->id}:{$input['idempotency_key']}";

        try {
            return Cache::lock('checkout', 10)->block(5, function () use ($user, $input, $directItem, $doneKey): array {
                $doneOrder = Cache::get($doneKey);
                if ($doneOrder !== null) {
                    return ['order_number' => $doneOrder];
                }

                $result = DB::transaction(fn (): array => $this->createOrder($user, $input, $directItem));

                if (isset($result['order_number'])) {
                    Cache::put($doneKey, $result['order_number'], now()->addDay());
                }

                return $result;
            });
        } catch (LockTimeoutException) {
            return ['error' => 'Toko sedang memproses pesanan lain. Coba lagi sebentar.'];
        }
    }

    public static function describeShortages(array $shortages): string
    {
        return implode(', ', array_map(
            fn (array $row): string => "{$row['name']} tersisa {$row['available']} {$row['unit']}",
            $shortages,
        ));
    }

    private function createOrder(User $user, array $input, ?array $directItem): array
    {
        $requested = $this->requestedItems($user->id, $directItem);
        if ($requested === []) {
            return ['error' => 'Tambahkan minimal satu produk sebelum checkout.'];
        }

        $variants = $this->variantsFor(array_keys($requested), lock: true);
        $shortages = $this->shortages($requested, $variants);
        if ($shortages !== []) {
            return ['error' => 'Stok tidak mencukupi: '.self::describeShortages($shortages).'.'];
        }

        $fulfillment = $input['fulfillment_method'] === 'pickup'
            ? $this->pickupDetails($input)
            : $this->deliveryDetails($user, $input);
        if (isset($fulfillment['error'])) {
            return $fulfillment;
        }

        $order = Order::create($fulfillment + [
            'order_number' => $this->nextOrderNumber(),
            'user_id' => $user->id,
            'note' => $input['note'] ?? null,
            'payment_due_at' => now()->addHours((int) (StoreSetting::values()['payment_deadline_hours'] ?? 24)),
        ]);

        foreach ($this->lines($requested, $variants) as $line) {
            $order->items()->create([
                'product_variant_id' => $line['variant_id'],
                'product_name' => $line['name'],
                'variant_label' => $line['label'] !== '' ? $line['label'] : null,
                'unit_name' => $line['unit'],
                'price' => $line['price'],
                'quantity' => $line['quantity'],
            ]);
            $order->stockMovements()->create([
                'product_variant_id' => $line['variant_id'],
                'type' => 'order',
                'quantity' => -$line['quantity'],
            ]);
        }

        $order->statusLogs()->create(['status' => OrderStatus::AwaitingPayment, 'changed_by' => $user->id]);

        if ($directItem === null) {
            CartItem::where('user_id', $user->id)->whereIn('product_variant_id', array_keys($requested))->delete();
        }

        return ['order_number' => $order->order_number];
    }

    private function deliveryDetails(User $user, array $input): array
    {
        if (! $this->fulfillment->deliveryOpen()) {
            return ['error' => 'Pengiriman belum tersedia. Pilih Ambil di Toko.'];
        }

        $isNew = $input['saved_address_id'] === 'new';
        if ($isNew && $user->addresses()->count() >= self::MAX_ADDRESSES) {
            return ['error' => 'Alamat tersimpan sudah '.self::MAX_ADDRESSES.'. Hapus salah satu di profil dulu.'];
        }

        $address = $isNew
            ? $this->newAddress($user, $input)
            : $user->addresses()->find((int) $input['saved_address_id']);

        if ($address === null) {
            return ['error' => 'Alamat tidak ditemukan. Pilih alamat lain.'];
        }

        $quote = $this->fulfillment->quote((float) $address->latitude, (float) $address->longitude);
        if ($quote === null) {
            return ['error' => 'Alamat di luar jangkauan kirim (maksimal '.Kilometer::format((float) $this->fulfillment->maxDistanceKm()).' km dari toko).'];
        }

        if ($isNew) {
            $address->save();
        }

        return [
            'fulfillment_method' => 'delivery',
            'recipient_name' => $address->recipient_name,
            'recipient_phone' => $address->recipient_phone,
            'shipping_address' => $address->note ? "{$address->street}\nPatokan: {$address->note}" : $address->street,
            'shipping_latitude' => $address->latitude,
            'shipping_longitude' => $address->longitude,
            'shipping_distance_km' => $quote['distance_km'],
            'shipping_fee' => $quote['fee'],
        ];
    }

    private function newAddress(User $user, array $input): Address
    {
        $count = $user->addresses()->count();

        return $user->addresses()->make([
            'label' => filled($input['address_label'] ?? null) ? $input['address_label'] : 'Alamat '.($count + 1),
            'recipient_name' => $input['recipient_name'],
            'recipient_phone' => $input['recipient_phone'],
            'street' => $input['street'],
            'latitude' => $input['latitude'],
            'longitude' => $input['longitude'],
            'note' => $input['address_note'] ?? null,
            'is_default' => $count === 0,
        ]);
    }

    private function pickupDetails(array $input): array
    {
        return [
            'fulfillment_method' => 'pickup',
            'recipient_name' => $input['pickup_name'],
            'recipient_phone' => $input['pickup_phone'],
            'shipping_fee' => 0,
            'pickup_date' => $input['pickup_date'],
        ];
    }

    private function nextOrderNumber(): string
    {
        $prefix = 'TB-'.Carbon::now(FulfillmentService::TIMEZONE)->format('Ymd').'-';
        $last = Order::where('order_number', 'like', $prefix.'%')->max('order_number');
        $sequence = $last === null ? 1 : (int) substr($last, -4) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function requestedItems(int $userId, ?array $directItem): array
    {
        if ($directItem !== null) {
            return [(int) $directItem['variant_id'] => (int) $directItem['quantity']];
        }

        return $this->cartService->itemsFor($userId);
    }

    private function variantsFor(array $variantIds, bool $lock = false): Collection
    {
        return ProductVariant::whereIn('id', $variantIds)
            ->withStock()
            ->with([
                'brand:id,name',
                'unit:id,name',
                'product:id,name,slug,is_active',
                'product.images' => fn ($images) => $images->orderBy('sort_order'),
            ])
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()
            ->keyBy('id');
    }

    private function shortages(array $requested, Collection $variants): array
    {
        $shortages = [];

        foreach ($requested as $variantId => $quantity) {
            $variant = $variants->get($variantId);
            $available = $variant?->isSellable() ? $variant->availableStock() : 0;

            if ($quantity > $available) {
                $shortages[] = [
                    'name' => $variant?->product->name ?? 'Produk',
                    'available' => $available,
                    'unit' => $variant?->unit->name ?? '',
                ];
            }
        }

        return $shortages;
    }

    private function lines(array $requested, Collection $variants): array
    {
        $lines = [];

        foreach ($requested as $variantId => $quantity) {
            $variant = $variants->get($variantId);
            $lines[] = [
                'variant_id' => $variant->id,
                'name' => $variant->product->name,
                'label' => $variant->label(),
                'url' => route('catalog.show', ['slug' => $variant->product->slug, 'varian' => $variant->id]),
                'image' => $variant->product->images->first()?->path,
                'unit' => $variant->unit->name,
                'price' => $variant->price,
                'quantity' => $quantity,
                'subtotal' => $variant->price * $quantity,
            ];
        }

        return $lines;
    }

    private function toAddressOption(Address $address): array
    {
        $quote = $this->fulfillment->quote((float) $address->latitude, (float) $address->longitude);

        return [
            'id' => $address->id,
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'recipient_phone' => $address->recipient_phone,
            'street' => $address->street,
            'note' => $address->note,
            'quote' => $quote,
        ];
    }
}
