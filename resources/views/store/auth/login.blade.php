<x-layouts.store :title="'Masuk'" :bare="true">
    <x-auth-card :store-name="$storeSettings['store_name']" title="Selamat datang kembali" subtitle="Masuk untuk lanjut belanja dan cek pesanan.">
        <form action="{{ route('login.submit') }}" method="POST" class="mt-8" x-data="{ forgotOpen: false }">
            @csrf

            <div class="space-y-5">
                <x-form.field label="Email" for="email">
                    <x-form.input type="email" name="email" :value="old('email')" required autocomplete="email" inputmode="email" placeholder="nama@email.com" />
                </x-form.field>

                <x-form.field label="Kata Sandi" for="password">
                    <x-form.password name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" />
                </x-form.field>
            </div>

            <div class="mt-2 flex items-center justify-between gap-3">
                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 cursor-pointer accent-ink">
                    Ingat saya
                </label>
                <button
                    type="button"
                    x-on:click="forgotOpen = ! forgotOpen"
                    x-bind:aria-expanded="forgotOpen.toString()"
                    aria-expanded="false"
                    aria-controls="forgot-help"
                    class="inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-ink underline-offset-4 hover:underline"
                >
                    Lupa kata sandi?
                </button>
            </div>

            <p id="forgot-help" x-show="forgotOpen" x-cloak class="mb-1 rounded-2xl bg-surface px-4 py-3 text-sm text-ink-muted">
                Hubungi toko di
                <a href="tel:{{ preg_replace('/\D/', '', $storeSettings['store_phone']) }}" class="font-medium text-ink underline underline-offset-4">{{ $storeSettings['store_phone'] }}</a>.
                Kami bantu atur ulang kata sandi Anda.
            </p>

            <x-button type="submit" size="lg" class="mt-4 w-full">Masuk</x-button>
        </form>

        <x-slot:footer>
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-medium text-accent hover:underline">Daftar</a>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.store>
