@php
    $brands = [
        'Semen Gresik' => 'semen-gresik.svg',
        'Citicon' => 'citicon.webp',
        'Grand Elephant' => 'grand-elephant.webp',
        'Mortar Utama' => 'mortar-utama.webp',
        'Avian' => 'avian.svg',
        'Nippon Paint' => 'nippon-paint.webp',
        'Dulux' => 'dulux.webp',
        'Roman' => 'roman.webp',
        'Niro Granite' => 'niro-granite.svg',
        'Rucika' => 'rucika.webp',
        'Maspion' => 'maspion.svg',
        'Kencana' => 'kencana.webp',
        'TOTO' => 'toto.svg',
        'Penguin' => 'penguin.webp',
    ];
@endphp

<section data-hero-brands aria-labelledby="brand-marquee-title" class="page-gutter max-w-7xl pt-6 sm:pt-12">
    <h2 id="brand-marquee-title" class="text-center text-sm font-medium text-ink-muted">Menjual merek-merek terpercaya</h2>

    <div class="brand-marquee mt-6 sm:mt-8">
        <ul class="brand-marquee-track">
            @foreach ([false, true] as $isCopy)
                @foreach ($brands as $brandName => $brandLogo)
                    <li class="brand-marquee-item" @if ($isCopy) aria-hidden="true" @endif>
                        <img src="/images/brands/{{ $brandLogo }}" alt="{{ $isCopy ? '' : $brandName }}" loading="lazy" decoding="async" class="brand-logo">
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
</section>
