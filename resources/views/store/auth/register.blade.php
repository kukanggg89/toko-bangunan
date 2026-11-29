<x-layouts.store :title="'Daftar'" :bare="true">
    <x-auth-card :store-name="$storeSettings['store_name']" title="Buat akun" subtitle="Daftar untuk menyimpan alamat dan memantau pengiriman.">
        <form action="{{ route('register.submit') }}" method="POST" class="mt-8 space-y-5">
            @csrf

            <x-form.field label="Nama Lengkap" for="name">
                <x-form.input name="name" :value="old('name')" required autocomplete="name" placeholder="Nama sesuai penerima barang" />
            </x-form.field>

            <x-form.field label="Email" for="email">
                <x-form.input type="email" name="email" :value="old('email')" required autocomplete="email" inputmode="email" placeholder="nama@email.com" />
            </x-form.field>

            <x-form.field label="Nomor HP (WhatsApp)" for="phone">
                <x-form.input type="tel" name="phone" :value="old('phone')" required autocomplete="tel" inputmode="tel" placeholder="0812 3456 7890" />
            </x-form.field>

            <x-form.field label="Kata Sandi" for="password">
                <x-form.password name="password" required autocomplete="new-password" aria-describedby="password-hint" placeholder="Buat kata sandi" />
                @unless ($errors->has('password'))
                    <p id="password-hint" class="mt-1.5 text-xs text-ink-muted">Minimal 8 karakter, ada huruf besar, huruf kecil, dan simbol.</p>
                @endunless
            </x-form.field>

            <x-form.field label="Ulangi Kata Sandi" for="password_confirmation">
                <x-form.password name="password_confirmation" required autocomplete="new-password" placeholder="Ketik ulang kata sandi" />
            </x-form.field>

            <x-button type="submit" size="lg" class="!mt-6 w-full">Buat Akun</x-button>
        </form>

        <x-slot:footer>
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-medium text-accent hover:underline">Masuk</a>
        </x-slot:footer>
    </x-auth-card>
</x-layouts.store>
