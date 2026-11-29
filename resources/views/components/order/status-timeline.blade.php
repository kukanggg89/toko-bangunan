@props(['order', 'isBuyer'])

@use('App\Enums\OrderStatus')

@php
    $describe = fn ($log, bool $isFirstLog): ?string => $log->note ?? match (true) {
        $log->status === OrderStatus::AwaitingPayment && ! $isFirstLog => 'Bukti transfer ditolak. Kirim ulang bukti yang benar.',
        $log->status === OrderStatus::Cancelled && $log->changed_by === null => 'Batas waktu pembayaran terlewati.',
        $log->status === OrderStatus::Cancelled && $log->changed_by === $order->user_id => $isBuyer ? 'Anda membatalkan pesanan ini.' : 'Dibatalkan oleh pembeli.',
        $log->status === OrderStatus::Cancelled => 'Dibatalkan oleh toko.',
        default => null,
    };
@endphp

<div {{ $attributes }}>
    <h2 class="heading-section">Jejak Status</h2>
    <ol class="mt-6">
        @foreach ($order->statusLogs as $log)
            @php($description = $describe($log, $loop->last))
            <li class="grid grid-cols-[5.5rem_1fr] sm:grid-cols-[7rem_1fr] gap-3 sm:gap-4 text-sm">
                <p class="tabular-nums {{ $loop->first ? 'font-medium text-ink' : 'text-ink-muted' }}">
                    {{ $log->created_at->format('d M') }}<br>{{ $log->created_at->format('H:i') }} WIB
                </p>
                <div class="relative pl-6 {{ $loop->last ? '' : 'pb-6' }}">
                    <span class="absolute left-0 top-1.5 h-2.5 w-2.5 rounded-full {{ $loop->first ? 'bg-accent' : 'bg-control/50' }}" aria-hidden="true"></span>
                    @unless ($loop->last)
                        <span class="absolute left-[4.5px] top-5 bottom-0.5 w-px bg-line" aria-hidden="true"></span>
                    @endunless
                    <p class="font-medium {{ $loop->first ? 'text-ink' : 'text-ink-muted' }}">{{ $log->status->label() }}</p>
                    @if ($description)
                        <p class="mt-0.5 text-ink-muted leading-relaxed">{{ $description }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</div>
