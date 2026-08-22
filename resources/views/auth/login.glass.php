<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — MOVA Framework</title>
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
                <h1 class="text-2xl font-black text-white tracking-tight">Login</h1>
                <p class="text-xs text-slate-400 mt-1">Masuk ke akun MOVA Anda</p>
            </div>

            {{-- Flash Status --}}
            <div class="mb-5 p-3.5 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400 text-xs flex items-center gap-2 {{ empty(session()->get('status')) ? 'hidden' : '' }}">
                <svg class="w-4 h-4 shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ session()->get('status', '') }}</span>
            </div>

            {{-- Form --}}
            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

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
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">Password</label>

                        {{-- Forgot Password --}}
                        <a href="{{ route('password.request') }}" class="text-xs text-slate-400 hover:text-emerald-light transition-colors">
                            Lupa password?
                        </a>
                    </div>
                    <input
                        type="password"
                        name="password"
                        class="w-full px-4 py-2.5 bg-slate-dark border border-slate-light rounded-xl text-sm text-white placeholder-slate-500 focus:border-emerald focus:ring-1 focus:ring-emerald focus:outline-none transition-all"
                        placeholder="••••••••"
                        required>
                    @error('password')
                    <p class="mt-1.5 text-xs text-red-400 flex items-center gap-1">
                        <span class="w-1 h-1 rounded-full bg-red-400"></span>
                        {{ $__errors['password'][0] }}
                    </p>
                    @enderror
                </div>

                {{-- Remember Me --}}
                <div class="pt-1">
                    <label class="group inline-flex items-center gap-2.5 text-xs text-slate-400 hover:text-slate-200 cursor-pointer select-none transition-colors">
                        <div class="relative flex items-center justify-center">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                class="peer sr-only">

                            <!-- Box Checkbox -->
                            <div class="w-4 h-4 rounded-md border border-slate-light bg-slate-dark peer-checked:bg-emerald peer-checked:border-emerald peer-focus-visible:ring-2 peer-focus-visible:ring-emerald/40 transition-all"></div>

                            <!-- Checkmark Icon -->
                            <svg class="absolute w-3 h-3 text-slate-dark opacity-0 peer-checked:opacity-100 transition-opacity pointer-events-none stroke-[3]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <span>Ingat saya</span>
                    </label>
                </div>

                {{-- Submit --}}
                <button type="submit" class="w-full py-2.5 mt-2 bg-emerald hover:bg-emerald-light text-slate-dark font-bold rounded-xl transition-all shadow-lg shadow-emerald/20">
                    Login
                </button>
            </form>

            {{-- Link Register --}}
            <p class="mt-6 pt-6 border-t border-slate-light/60 text-center text-xs text-slate-400">
                Belum punya akun?
                <a href="{{ route('register') }}" class="text-emerald-light hover:text-emerald font-semibold transition-colors ml-1">
                    Daftar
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