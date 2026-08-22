{{-- MOVA Framework - Welcome --}}

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ env('APP_NAME', 'MOVA') }} — Clean Architecture for Enterprise</title>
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

<body class="bg-slate-dark text-slate-300 min-h-screen flex flex-col justify-between selection:bg-emerald selection:text-slate-dark relative overflow-x-hidden">

    {{-- Subtle Background Glow --}}
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[600px] h-[300px] bg-emerald/10 blur-[120px] rounded-full pointer-events-none"></div>

    <div class="max-w-6xl mx-auto px-4 py-8 w-full relative z-10 flex-1 flex flex-col justify-between">

        {{-- Top Navigation Header --}}
        <header class="flex flex-col sm:flex-row items-center justify-between pb-6 border-b border-slate-light/50 gap-4">
            <div class="flex items-center gap-3">
                <img src="/logo.svg" alt="MOVA Logo" class="w-10 h-10 object-contain">
                <span class="font-extrabold text-xl text-white tracking-wider">
                    {{ env('APP_NAME', 'MOVA') }}<span class="text-emerald">.</span>
                </span>
                
                {{-- System Version Badges --}}
                <div class="flex items-center gap-2 ml-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald/10 text-emerald-light border border-emerald/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald animate-pulse"></span>
                        v{{ \Mova\Application::VERSION }}
                    </span>
                    <span class="hidden md:inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate text-slate-400 border border-slate-light">
                        PHP {{ PHP_VERSION }}
                    </span>
                </div>
            </div>

            {{-- Conditional Dynamic Navigation --}}
            <nav class="flex items-center gap-2">
                
                {{-- Home Button (Only Appears If Route 'home' Exists) --}}
                @if (Route::has('home'))
                    <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-300 hover:text-white hover:bg-slate transition">
Home
                    </a>
                @endif

                @auth
                    {{-- Dashboard Button (If Logged In & Route 'dashboard' Exists) --}}
                    @if (Route::has('dashboard'))
                        <a href="{{ route('dashboard') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald text-slate-dark hover:bg-emerald-light transition shadow-sm">
                            Dashboard
                        </a>
                    @endif

                    {{-- Logout Button (If Route 'logout' Exists) --}}
                    @if (Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 transition">
                                Logout
                            </button>
                        </form>
                    @endif
                @else
                    {{-- Login Button (If Not Logged In & Route 'login' Exists) --}}
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold text-white bg-slate border border-slate-light hover:border-emerald/40 hover:text-emerald-light transition">
                            Sign In
                        </a>
                    @endif

                    {{-- Register Button (If Not Logged In & Route 'register' Exists) --}}
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald text-slate-dark hover:bg-emerald-light transition shadow-sm">
                            Sign Up
                        </a>
                    @endif
                @endauth

            </nav>
        </header>

        {{-- Hero & Bento Grid --}}
        <main class="py-10 space-y-8">
            
            {{-- Hero Title Block --}}
            <div class="max-w-2xl space-y-4">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-slate border border-slate-light text-emerald-light">
                    <span>Enterprise Framework</span>
                </div>
                <h1 class="text-4xl sm:text-5xl font-black text-white tracking-tight leading-none">
                    Architected for Scale. <br>
                    <span class="text-emerald">Built for Clean Code.</span>
                </h1>
                <p class="text-base text-slate-300 font-light leading-relaxed">
                    "Clean architecture for enterprise" — Elegant domain logic separation with Action-Driven Architecture, CQRS, and native Multi-Tenant support.
                </p>
            </div>

            {{-- Bento Layout --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                {{-- Card 1: Main Logo & Pillars Showcase (Spans 2 columns) --}}
                <div class="md:col-span-2 p-6 rounded-2xl bg-slate/60 border border-slate-light flex flex-col justify-between gap-6 hover:border-emerald/30 transition duration-300 relative overflow-hidden group">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-4">
                            <div class="p-3 rounded-xl bg-slate-dark border border-slate-light shadow-inner">
                                <img src="/logo.svg" alt="MOVA Logo" class="w-16 h-16 object-contain">
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-white">Core Architecture</h2>
                                <p class="text-xs text-slate-400">Core principles of MOVA system development</p>
                            </div>
                        </div>
                    </div>

                    {{-- 3 Pillars Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-xl bg-slate-dark/80 border border-slate-light/60">
                            <div class="text-emerald font-bold text-sm mb-1 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald"></span>
                                Stability
                            </div>
                            <p class="text-[11px] text-slate-400 leading-snug">Enterprise-grade reliability, Clean Architecture & SOLID principles.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-dark/80 border border-slate-light/60">
                            <div class="text-emerald font-bold text-sm mb-1 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald"></span>
                                Scalability
                            </div>
                            <p class="text-[11px] text-slate-400 leading-snug">Multi-tenant ready, isolated queues & horizontal scaling support.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-dark/80 border border-slate-light/60">
                            <div class="text-emerald font-bold text-sm mb-1 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald"></span>
                                Security
                            </div>
                            <p class="text-[11px] text-slate-400 leading-snug">RBAC built-in, SQL injection protection, XSS/CSRF hardened.</p>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Feature Tags Badge Matrix --}}
                <div class="p-6 rounded-2xl bg-slate/60 border border-slate-light flex flex-col justify-between gap-4 hover:border-emerald/30 transition duration-300">
                    <div>
                        <h3 class="text-sm font-semibold uppercase tracking-wider text-emerald-light mb-1">Architecture Specs</h3>
                        <p class="text-xs text-slate-400 mb-4">Standard features and integrated patterns</p>
                        
                        <div class="flex flex-wrap gap-2">
                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-dark text-slate-200 border border-slate-light">
                                Clean Architecture
                            </span>
                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-dark text-slate-200 border border-slate-light">
                                CQRS Pattern
                            </span>
                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-dark text-slate-200 border border-slate-light">
                                DDD
                            </span>
                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-dark text-slate-200 border border-slate-light">
                                Multi-Tenant
                            </span>
                            <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-dark text-emerald-light border border-emerald/20">
                                PHP {{ PHP_VERSION }}
                            </span>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-light/60">
                        <div class="text-[11px] text-slate-400">Framework Engine:</div>
                        <div class="text-xs font-mono font-bold text-white">MOVA v{{ \Mova\Application::VERSION }} Stable</div>
                    </div>
                </div>

                {{-- Card 3: Quick Navigation Links (4-Grid) --}}
                <div class="md:col-span-2 p-6 rounded-2xl bg-slate/60 border border-slate-light space-y-4 hover:border-emerald/30 transition duration-300">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-white">Developer Ecosystem</h3>
                        <span class="text-xs text-emerald-light">Quick Access</span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <a href="https://docs.hexatech.tech/mova" target="_blank" class="p-3.5 rounded-xl bg-slate-dark border border-slate-light hover:border-emerald/40 hover:bg-slate transition-all group flex flex-col justify-between h-24">
                            <svg class="w-5 h-5 text-slate-400 group-hover:text-emerald-light transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                            <span class="text-xs font-semibold text-slate-300 group-hover:text-white">Documentation</span>
                        </a>

                        <a href="https://github.com/4lyaya/Mova" target="_blank" class="p-3.5 rounded-xl bg-slate-dark border border-slate-light hover:border-emerald/40 hover:bg-slate transition-all group flex flex-col justify-between h-24">
                            <svg class="w-5 h-5 text-slate-400 group-hover:text-emerald-light transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" />
                            </svg>
                            <span class="text-xs font-semibold text-slate-300 group-hover:text-white">GitHub</span>
                        </a>

                        <a href="https://discord.gg/hexatech" target="_blank" class="p-3.5 rounded-xl bg-slate-dark border border-slate-light hover:border-emerald/40 hover:bg-slate transition-all group flex flex-col justify-between h-24">
                            <svg class="w-5 h-5 text-slate-400 group-hover:text-emerald-light transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                            </svg>
                            <span class="text-xs font-semibold text-slate-300 group-hover:text-white">Discord</span>
                        </a>

                        <a href="https://hexatech.tech" target="_blank" class="p-3.5 rounded-xl bg-slate-dark border border-slate-light hover:border-emerald/40 hover:bg-slate transition-all group flex flex-col justify-between h-24">
                            <svg class="w-5 h-5 text-slate-400 group-hover:text-emerald-light transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                            </svg>
                            <span class="text-xs font-semibold text-slate-300 group-hover:text-white">Website</span>
                        </a>
                    </div>
                </div>

                {{-- Card 4: Debug Console Panel --}}
                @env('local')
                <div class="p-6 rounded-2xl bg-slate-dark border border-slate-light flex flex-col justify-between font-mono text-xs">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-[11px] font-semibold text-emerald-light uppercase tracking-wider">// Local Debug</span>
                            <span class="w-2 h-2 rounded-full bg-emerald"></span>
                        </div>
                        <div class="space-y-1.5 text-slate-400">
                            <div class="flex justify-between">
                                <span>Env:</span>
                                <span class="text-emerald-light">{{ env('APP_ENV') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Debug:</span>
                                <span class="text-emerald-light">{{ env('APP_DEBUG') ? 'ON' : 'OFF' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>PHP:</span>
                                <span class="text-white">{{ PHP_VERSION }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span>MOVA:</span>
                                <span class="text-white">v{{ \Mova\Application::VERSION }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-light/60 text-[10px] text-slate-500">
                        System ready for active development
                    </div>
                </div>
                @endenv

            </div>
        </main>

        {{-- Footer --}}
        <footer class="pt-8 border-t border-slate-light/50 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
            <div>
                © 2026 <span class="text-white font-semibold">Hexaverse Technology</span> — 
                <span class="text-emerald-light font-medium">Akmal Raditya Wijaya</span>
            </div>
            <div class="italic text-slate-500">
                "From Earth to Orbit, Code with Hexatech."
            </div>
        </footer>

    </div>
</body>

</html>