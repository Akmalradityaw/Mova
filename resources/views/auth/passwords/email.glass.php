{{-- MOVA Framework - Forgot Password --}}

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password — MOVA Framework</title>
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

<body class="bg-slate-dark min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">

        <div class="bg-slate border border-slate-light rounded-2xl p-8">

            {{-- Logo --}}
            <div class="flex items-center justify-center mb-6">
                <img src="/logo.svg" alt="MOVA Logo" class="w-20 h-20">
            </div>

            <h1 class="text-2xl font-bold text-white text-center mb-2">Lupa Password</h1>
            <p class="text-sm text-slate-400 text-center mb-8">Masukkan email untuk menerima tautan reset</p>

            {{-- Flash Status --}}
            <div class="mb-4 p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-light text-sm break-all {{ empty(session()->get('status')) ? 'hidden' : '' }}">
                {{ session()->get('status', '') }}
            </div>

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1">Email</label>
                    <input
                        type="email"
                        name="email"
                        value="@old('email')"
                        class="w-full px-4 py-2.5 bg-slate-dark border border-slate-light rounded-xl text-white placeholder-slate-500 focus:border-emerald/50 focus:outline-none transition-colors"
                        placeholder="nama@email.com"
                        required
                    >
                    @error('email')
                        <p class="mt-1 text-xs text-red-400">{{ $__errors['email'][0] }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full py-2.5 bg-emerald text-white font-medium rounded-xl hover:bg-emerald-dark transition-colors">
                    Kirim Tautan Reset
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-400">
                Ingat password?
                <a href="{{ route('login') }}" class="text-emerald-light hover:text-emerald transition-colors font-medium">
                    Kembali ke Login
                </a>
            </p>
        </div>

        <p class="text-center text-xs text-slate-500 mt-4">
            © 2026 MOVA Framework
        </p>
    </div>
</body>

</html>
