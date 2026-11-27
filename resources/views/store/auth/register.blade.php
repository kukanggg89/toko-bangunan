<x-layouts.store :title="'Daftar Akun'">
    <x-auth-card title="Daftar Akun" subtitle="Buat akun untuk menyimpan alamat dan melacak pengiriman material.">
        <form action="{{ route('register.submit') }}" method="POST" class="mt-7 space-y-4">
            @csrf

            <x-form.field label="Nama Lengkap" for="name">
                <x-form.input name="name" :value="old('name')" required autocomplete="name" placeholder="Nama lengkap" />
            </x-form.field>

            <x-form.field label="Email" for="email">
                <x-form.input type="email" name="email" :value="old('email')" required autocomplete="email" placeholder="nama@email.com" />
            </x-form.field>

            <x-form.field label="Telepon / WhatsApp" for="phone">
                <x-form.input type="tel" name="phone" :value="old('phone')" required autocomplete="tel" placeholder="08xx-xxxx-xxxx" />
            </x-form.field>

            <x-form.field label="Kata Sandi" for="password">
                <x-form.input type="password" name="password" required autocomplete="new-password" placeholder="Minimal 4 karakter" />
            </x-form.field>

            <x-form.field label="Konfirmasi Kata Sandi" for="password_confirmation">
                <x-form.input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi kata sandi" />
            </x-form.field>

            <x-button type="submit" class="w-full">Buat Akun</x-button>
        </form>

        <x-slot:footer>
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-medium text-accent hover:underline">Masuk</a>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.store>
