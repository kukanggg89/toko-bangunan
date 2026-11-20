<x-layouts.store :title="'Daftar Akun'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
        <div class="mx-auto max-w-md card-float rounded-3xl p-7 sm:p-9">
            <h1 class="font-display text-2xl sm:text-3xl font-medium tracking-tight text-ink">Daftar Akun</h1>
            <p class="mt-1.5 text-sm text-ink-muted">Buat akun untuk menyimpan alamat dan melacak pengiriman material.</p>

            <form action="{{ route('register.submit') }}" method="POST" class="mt-7 space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-ink mb-1.5">Nama Lengkap</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        autocomplete="name"
                        placeholder="Nama lengkap"
                        class="w-full h-11 rounded-xl border {{ $errors->has('name') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-ink mb-1.5">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        placeholder="nama@email.com"
                        class="w-full h-11 rounded-xl border {{ $errors->has('email') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-ink mb-1.5">Telepon / WhatsApp</label>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="{{ old('phone') }}"
                        required
                        autocomplete="tel"
                        placeholder="08xx-xxxx-xxxx"
                        class="w-full h-11 rounded-xl border {{ $errors->has('phone') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                    @error('phone')
                        <p class="mt-1.5 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-ink mb-1.5">Kata Sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        placeholder="Minimal 4 karakter"
                        class="w-full h-11 rounded-xl border {{ $errors->has('password') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-ink mb-1.5">Konfirmasi Kata Sandi</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi"
                        class="w-full h-11 rounded-xl border border-ink/20 bg-canvas px-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                </div>

                <button type="submit" class="btn-press w-full min-h-11 rounded-full bg-ink px-6 py-3 text-sm font-medium text-white hover:bg-[#27272A]">
                    Buat Akun
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-ink-muted">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-medium text-accent hover:underline">Masuk</a>
            </p>
        </div>
    </section>
</x-layouts.store>
