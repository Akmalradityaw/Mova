{{-- MOVA Framework - Dashboard --}}

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — MOVA Framework</title>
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

<body class="bg-slate-dark text-slate-300 min-h-screen flex flex-col relative overflow-x-hidden selection:bg-emerald selection:text-slate-dark">

    {{-- Subtle Background Glow --}}
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[800px] h-[350px] bg-emerald/10 blur-[140px] rounded-full pointer-events-none"></div>

    {{-- Navbar --}}
    <nav class="relative z-10 border-b border-slate-light/60 bg-slate/40 backdrop-blur-xl sticky top-0">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3.5 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-xl bg-slate-dark border border-slate-light shadow-inner">
                    <img src="/logo.svg" alt="MOVA Logo" class="w-6 h-6 object-contain">
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-white font-black tracking-tight">MOVA</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-emerald/10 border border-emerald/30 text-emerald-light font-medium">Dashboard</span>
                </div>
            </div>

            @auth
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-1.5 text-xs font-semibold text-slate-400 hover:text-red-400 bg-slate-dark/50 hover:bg-red-500/10 border border-slate-light hover:border-red-500/30 rounded-xl transition-all duration-150">
                    <span>Logout</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
            @endauth
        </div>
    </nav>

    {{-- Content --}}
    <main class="relative z-10 flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-12 flex items-center justify-center">
        @auth
            <div class="w-full max-w-2xl bg-slate/80 backdrop-blur-xl border border-slate-light rounded-2xl p-8 sm:p-10 shadow-2xl shadow-black/40 text-center relative overflow-hidden">
                
                {{-- Decorative Top Line Glow --}}
                <div class="absolute top-0 left-0 right-0 h-[1px] bg-gradient-to-r from-transparent via-emerald/40 to-transparent"></div>

                {{-- User Avatar Badge --}}
                <div class="relative w-20 h-20 mx-auto mb-6">
                    <div class="w-full h-full rounded-2xl bg-slate-dark border border-emerald/40 flex items-center justify-center shadow-lg shadow-emerald/10">
                        <span class="text-emerald-light font-black text-2xl">
                            {{ strtoupper(substr(auth()->user()->getAuthName(), 0, 1)) }}
                        </span>
                    </div>
                    <!-- Online Status Dot -->
                    <span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-emerald border-2 border-slate-dark shadow-md" title="Active Session"></span>
                </div>

                {{-- Greeting --}}
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight mb-2">
                    Selamat datang, <span class="text-emerald-light">{{ auth()->user()->getAuthName() }}</span>!
                </h1>
                <p class="text-slate-400 text-xs sm:text-sm max-w-md mx-auto mb-8">
                    Anda telah berhasil otentikasi dan masuk ke dalam sistem aplikasi MOVA Framework.
                </p>

                {{-- Session Info Card --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-left">
                    <div class="p-4 rounded-xl bg-slate-dark/60 border border-slate-light/60">
                        <span class="block text-[10px] uppercase font-bold text-slate-500 tracking-wider mb-1">Status Sesi</span>
                        <div class="flex items-center gap-2 text-xs font-semibold text-emerald-light">
                            <span class="w-2 h-2 rounded-full bg-emerald animate-pulse"></span>
                            Aktif & Terverifikasi
                        </div>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-dark/60 border border-slate-light/60">
                        <span class="block text-[10px] uppercase font-bold text-slate-500 tracking-wider mb-1">Sistem Framework</span>
                        <div class="text-xs font-semibold text-white">
                            MOVA v1.0 Standard
                        </div>
                    </div>
                </div>

            </div>
        @endauth

        @guest
            <div class="w-full max-w-md bg-slate/80 backdrop-blur-xl border border-slate-light rounded-2xl p-8 shadow-2xl shadow-black/40 text-center">
                <div class="p-3 w-12 h-12 mx-auto rounded-2xl bg-slate-dark border border-slate-light shadow-inner mb-4 flex items-center justify-center">
                    <svg class="w-6 h-6 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 002-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-white mb-1">Akses Terbatas</h2>
                <p class="text-slate-400 text-xs mb-6">Anda belum terautentikasi. Silakan masuk untuk mengakses area ini.</p>
                
                <a href="{{ route('login') }}" class="inline-flex justify-center items-center w-full py-2.5 bg-emerald hover:bg-emerald-light text-slate-dark font-bold rounded-xl transition-all shadow-lg shadow-emerald/20 text-xs">
                    Login Sekarang
                </a>
            </div>
        @endguest
    </main>

    {{-- Footer --}}
    <footer class="relative z-10 border-t border-slate-light/40 py-6 text-center text-xs text-slate-500">
        © 2026 MOVA Framework
    </footer>

</body>

</html>