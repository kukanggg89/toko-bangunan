<x-layouts.store :title="'Masuk Akun'">
    <x-auth-card title="Masuk" subtitle="Gunakan akun Anda untuk melanjutkan belanja dan memantau pesanan.">
        <div class="mt-5 rounded-2xl bg-surface px-4 py-3.5 text-sm text-ink">
            <p class="font-medium">Akun demo pembeli</p>
            <p class="mt-0.5 text-ink-muted">Username <span class="font-medium text-ink">user</span>, kata sandi <span class="font-medium text-ink">user</span>.</p>
        </div>

        <form action="{{ route('login.submit') }}" method="POST" class="mt-7 space-y-5">
            @csrf

            <x-form.field label="Email atau Username" for="identifier">
                <x-form.input name="identifier" :value="old('identifier')" required autocomplete="username" placeholder="email@contoh.com" />
            </x-form.field>

            <x-form.field label="Kata Sandi" for="password">
                <x-form.input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" />
            </x-form.field>

            <x-button type="submit" class="w-full">Masuk</x-button>
        </form>

        <x-slot:footer>
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-medium text-accent hover:underline">Daftar</a>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.store>
