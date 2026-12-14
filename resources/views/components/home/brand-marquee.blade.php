@php
    $brands = [
        ['name' => 'Semen Gresik', 'file' => 'semen-gresik', 'width' => 71, 'height' => 88, 'scale' => 1.35],
        ['name' => 'Semen Merdeka', 'file' => 'semen-merdeka', 'width' => 87, 'height' => 88, 'scale' => 1.25],
        ['name' => 'Dynamix', 'file' => 'dynamix', 'width' => 272, 'height' => 50, 'scale' => 0.7],
        ['name' => 'Avian', 'file' => 'avian', 'width' => 272, 'height' => 87, 'scale' => 0.92],
        ['name' => 'Avitex', 'file' => 'avitex', 'width' => 272, 'height' => 77, 'scale' => 0.78],
        ['name' => 'Lem Rajawali', 'file' => 'lem-rajawali', 'width' => 196, 'height' => 88, 'scale' => 1.05],
    ];
    $trackCopies = 4;
@endphp

<section data-hero-brands aria-labelledby="brand-marquee-title" class="page-gutter max-w-7xl pt-6 sm:pt-12">
    <h2 id="brand-marquee-title" class="text-center text-sm font-medium text-ink-muted">Menjual merek-merek terpercaya</h2>

    <div class="brand-marquee mt-6 sm:mt-8">
        <ul class="brand-marquee-track">
            @for ($copy = 0; $copy < $trackCopies; $copy++)
                @foreach ($brands as $brand)
                    <li class="brand-marquee-item" @if ($copy > 0) aria-hidden="true" @endif>
                        <x-media.picture
                            :src="'/images/brands/'.$brand['file'].'.png'"
                            :alt="$copy > 0 ? '' : $brand['name']"
                            :width="$brand['width']"
                            :height="$brand['height']"
                            loading="lazy"
                            class="brand-logo"
                            style="--logo-scale: {{ $brand['scale'] }}"
                        />
                    </li>
                @endforeach
            @endfor
        </ul>
    </div>
</section>
