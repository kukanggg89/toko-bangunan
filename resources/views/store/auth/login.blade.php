<x-layouts.store :title="'Masuk Akun'">
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
        <div class="mx-auto max-w-md card-float rounded-3xl p-7 sm:p-9">
            <h1 class="font-display text-2xl sm:text-3xl font-medium tracking-tight text-ink">Masuk</h1>
            <p class="mt-1.5 text-sm text-ink-muted">Gunakan akun Anda untuk melanjutkan belanja dan memantau pesanan.</p>

            <div class="mt-5 rounded-2xl bg-surface px-4 py-3.5 text-sm text-ink">
                <p class="font-medium">Akun demo pembeli</p>
                <p class="mt-0.5 text-ink-muted">Username <span class="font-medium text-ink">user</span>, kata sandi <span class="font-medium text-ink">user</span>.</p>
            </div>

            <form action="{{ route('login.submit') }}" method="POST" class="mt-7 space-y-5">
                @csrf

                <div>
                    <label for="identifier" class="block text-sm font-medium text-ink mb-1.5">Email atau Username</label>
                    <input
                        id="identifier"
                        type="text"
                        name="identifier"
                        value="{{ old('identifier') }}"
                        required
                        autocomplete="username"
                        placeholder="email@contoh.com"
                        class="w-full h-11 rounded-xl border {{ $errors->has('identifier') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                    @error('identifier')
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
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        class="w-full h-11 rounded-xl border {{ $errors->has('password') ? 'border-[#991B1B]' : 'border-ink/20' }} bg-canvas px-3.5 text-sm text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-[#991B1B]">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-press w-full min-h-11 rounded-full bg-ink px-6 py-3 text-sm font-medium text-white hover:bg-[#27272A]">
                    Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-ink-muted">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-medium text-accent hover:underline">Daftar</a>
            </p>
        </div>
    </section>
</x-layouts.store>
