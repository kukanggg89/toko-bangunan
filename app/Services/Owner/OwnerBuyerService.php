<?php

namespace App\Services\Owner;

use App\Exceptions\OwnerActionException;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OwnerBuyerService
{
    private const RUNNING_STATUSES = ['awaiting_payment', 'awaiting_confirmation', 'processing', 'shipped', 'ready_for_pickup'];

    public function list(array $filters): LengthAwarePaginator
    {
        $buyers = User::query()
            ->where('role', 'buyer')
            ->withCount('orders')
            ->withMax('orders', 'created_at')
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $like = OwnerPresenter::like($search);
                $query->where(fn (Builder $query) => $query
                    ->whereRaw("name like ? escape '!'", [$like])
                    ->orWhereRaw("email like ? escape '!'", [$like])
                    ->orWhereRaw("phone like ? escape '!'", [$like]));
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $running = $this->runningCounts($buyers->pluck('id')->all());

        $buyers->through(fn (User $buyer): array => [
            'id' => $buyer->id,
            'name' => $buyer->name,
            'email' => $buyer->email,
            'phone' => $buyer->phone,
            'is_active' => $buyer->is_active,
            'joined_at' => $buyer->created_at->toIso8601String(),
            'orders' => $buyer->orders_count,
            'running_orders' => $running[$buyer->id] ?? 0,
            'last_order_at' => $buyer->orders_max_created_at === null ? null : CarbonImmutable::parse($buyer->orders_max_created_at)->toIso8601String(),
        ]);

        return $buyers;
    }

    public function detail(int $id): array
    {
        $buyer = User::where('role', 'buyer')->withCount('orders')->findOrFail($id);
        $orders = $buyer->orders()
            ->with('latestStatus')
            ->select('orders.*')
            ->selectSub(
                DB::table('order_items')->selectRaw('coalesce(sum(price * quantity), 0)')->whereColumn('order_items.order_id', 'orders.id'),
                'items_total',
            )
            ->latest('orders.id')
            ->paginate(15)
            ->withQueryString();

        $orders->through(fn ($order): array => [
            'number' => $order->order_number,
            'created_at' => $order->created_at->toIso8601String(),
            'fulfillment' => $order->fulfillment_method,
            'status' => $order->status->value,
            'total' => (int) $order->items_total + $order->shipping_fee,
        ]);

        return [
            'buyer' => [
                'id' => $buyer->id,
                'name' => $buyer->name,
                'email' => $buyer->email,
                'phone' => $buyer->phone,
                'is_active' => $buyer->is_active,
                'joined_at' => $buyer->created_at->toIso8601String(),
                'orders' => $buyer->orders_count,
                'running_orders' => $this->runningCounts([$buyer->id])[$buyer->id] ?? 0,
            ],
            'orders' => $orders,
        ];
    }

    public function resetPassword(int $id): string
    {
        return DB::transaction(function () use ($id): string {
            $buyer = $this->lockedBuyer($id);
            $password = Str::password(12, true, true, true, false);
            $buyer->forceFill([
                'password' => $password,
                'must_change_password' => true,
                'remember_token' => null,
            ])->save();
            $this->deleteSessions($buyer->id);

            return $password;
        }, 3);
    }

    public function setActive(int $id, bool $isActive): User
    {
        return DB::transaction(function () use ($id, $isActive): User {
            $buyer = $this->lockedBuyer($id);
            $buyer->forceFill(['is_active' => $isActive])->save();
            if (! $isActive) {
                $this->deleteSessions($buyer->id);
            }

            return $buyer;
        }, 3);
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $buyer = $this->lockedBuyer($id);
            $running = $this->runningCounts([$buyer->id])[$buyer->id] ?? 0;
            if ($running > 0) {
                throw new OwnerActionException("Selesaikan {$running} pesanan berjalan dulu sebelum menghapus akun.");
            }

            $buyer->addresses()->delete();
            $buyer->cartItems()->delete();
            $buyer->cartShare()->delete();
            $this->deleteSessions($buyer->id);
            $buyer->forceFill([
                'name' => 'Pembeli dihapus',
                'email' => 'deleted-'.$buyer->id.'@deleted.local',
                'phone' => '-',
                'password' => Str::password(32, true, true, true, false),
                'remember_token' => null,
                'is_active' => false,
                'must_change_password' => true,
            ])->save();
            $buyer->delete();
        }, 3);
    }

    private function lockedBuyer(int $id): User
    {
        return User::where('role', 'buyer')->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    private function runningCounts(array $buyerIds): array
    {
        if ($buyerIds === []) {
            return [];
        }

        return DB::table('orders')
            ->join('order_status_logs as latest_logs', 'latest_logs.id', '=', DB::raw('(select max(id) from order_status_logs where order_status_logs.order_id = orders.id)'))
            ->whereIn('orders.user_id', $buyerIds)
            ->whereIn('latest_logs.status', self::RUNNING_STATUSES)
            ->groupBy('orders.user_id')
            ->selectRaw('orders.user_id, count(*) as total')
            ->pluck('total', 'user_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    private function deleteSessions(int $userId): void
    {
        DB::table('sessions')->where('user_id', $userId)->delete();
    }
}
