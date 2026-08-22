{{-- MOVA Framework - Register --}}

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — MOVA Framework</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        emerald: {
                            DEFAULT: '#10B981',
                            light: '#34D399',
                            dark: '#059669',
                        },
                        slate: {
                            DEFAULT: '#1E293B',
                            light: '#334155',
                            dark: '#0F172A',
                        },
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-slate-dark text-slate-300 min-h-screen flex items-center justify-center p-4 relative overflow-x-hidden selection:bg-emerald selection:text-slate-dark">

    {{-- Subtle Background Glow --}}
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[300px] bg-emerald/10 blur-[120px] rounded-full pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10">

        {{-- Card --}}
        <div class="bg-slate/80 backdrop-blur-xl border border-slate-light rounded-2xl p-8 shadow-2xl shadow-black/40">

            {{-- Logo & Header --}}
            <div class="flex flex-col items-center justify-center mb-6 text-center">
                <div class="p-3 rounded-2xl bg-slate-dark border border-slate-light shadow-inner mb-3">
                    <img src="/logo.svg" alt="MOVA Logo" class="w-12 h-12 object-contain">
                </div>
                <h1 class="text-2xl font-black text-white tracking-tight">Daftar</h1>
                <p class="text-xs text-slate-400 mt-1">Buat akun MOVA baru</p>
            </div>

            {{-- Form --}}
            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf

                {{-- Name --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Nama</label>
                    <input
                        type="text"
                        name="name"
                        value="@old('name')"
                        class="w-full px-4 py-2.5 bg-slate-dark border border-slate-light rounded-xl text-sm text-white placeholder-slate-500 focus:border-emerald focus:ring-1 focus:ring-emerald focus:outline-none transition-all"
                        placeholder="Nama lengkap"
                        required>
                    @error('name')
                    <p class="mt-1.5 text-xs text-red-400 flex items-center gap-1">
                        <span class="w-1 h-1 rounded-full bg-red-400"></span>
                        {{ $__errors['name'][0] }}
                    </p>
                    @enderror
                </div>

                {{-- Email --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Email</label>
                    <input
                        type="email"
                        name="email"
                        value="@old('email')"
                        class="w-full px-4 py-2.5 bg-slate-dark border border-slate-light rounded-xl text-sm text-white placeholder-slate-500 focus:border-emerald focus:ring-1 focus:ring-emerald focus:outline-none transition-all"
                        placeholder="nama@email.com"
                        required>
                    @error('email')
                    <p class="mt-1.5 text-xs text-red-400 flex items-center gap-1">
                        <span class="w-1 h-1 rounded-full bg-red-400"></span>
                        {{ $__errors['email'][0] }}
                    </p>
                    @enderror
                </div>

                {{-- Password --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Password</label>
                    <input
                        type="password"
                        name="password"
                        class="w-full px-4 py-2.5 bg-slate-dark border border-slate-light rounded-xl text-sm text-white placeholder-slate-500 focus:border-emerald focus:ring-1 focus:ring-emerald focus:outline-none transition-all"
                        placeholder="Minimal 6 karakter"
                        required>
                    @error('password')
                    <p class="mt-1.5 text-xs text-red-400 flex items-center gap-1">
                        <span class="w-1 h-1 rounded-full bg-red-400"></span>
                        {{ $__errors['password'][0] }}
                    </p>
                    @enderror
                </div>

                {{-- Password Confirmation --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Konfirmasi Password</label>
                    <input
                        type="password"
                        name="password_confirmation"
                        class="w-full px-4 py-2.5 bg-slate-dark border border-slate-light rounded-xl text-sm text-white placeholder-slate-500 focus:border-emerald focus:ring-1 focus:ring-emerald focus:outline-none transition-all"
                        placeholder="Ulangi password"
                        required>
                </div>

                {{-- Submit Button --}}
                <button type="submit" class="w-full py-2.5 mt-2 bg-emerald hover:bg-emerald-light text-slate-dark font-bold rounded-xl transition-all shadow-lg shadow-emerald/20">
                    Daftar
                </button>
            </form>

            {{-- Link Login --}}
            <p class="mt-6 pt-6 border-t border-slate-light/60 text-center text-xs text-slate-400">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="text-emerald-light hover:text-emerald font-semibold transition-colors ml-1">
                    Login
                </a>
            </p>
        </div>

        {{-- Footer --}}
        <p class="text-center text-xs text-slate-500 mt-6">
            © 2026 MOVA Framework
        </p>
    </div>
</body>

</html>