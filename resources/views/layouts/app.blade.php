<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'FadilaMart Inventory')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --dm-canvas: #E3E6EB;
            --dm-shell: #F6F6F7;
            --dm-surface: #FFFFFF;
            --dm-ink: #111111;
            --dm-muted: #71757D;
            --dm-border: rgba(17, 17, 17, 0.06);
            --dm-accent: #F36827;
            --dm-accent-hover: #DF5617;
            --dm-accent-soft: #FFF0E8;
        }

        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            background: radial-gradient(1200px circle at 20% 0%, #ECEEF2 0%, #DFE3E8 55%, #D5DAE1 100%);
            color: var(--dm-ink);
            -webkit-font-smoothing: antialiased;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        .dm-heading {
            letter-spacing: -0.025em;
        }

        .dm-shell {
            background:
                radial-gradient(680px circle at 88% 0%, rgba(243, 104, 39, 0.13), transparent 62%),
                radial-gradient(480px circle at 10% 100%, rgba(243, 104, 39, 0.05), transparent 65%),
                rgba(246, 246, 247, 0.94);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.75);
            box-shadow: 0 30px 70px rgba(17, 17, 17, 0.09), 0 4px 16px rgba(17, 17, 17, 0.04);
        }

        .dm-card {
            background: var(--dm-surface);
            border: 1px solid var(--dm-border);
            box-shadow: 0 10px 30px rgba(17, 17, 17, 0.03);
        }

        .dm-card-glass {
            background: rgba(255, 255, 255, 0.84);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 10px 28px rgba(17, 17, 17, 0.04);
        }

        .dm-card-dark {
            background:
                radial-gradient(240px circle at 88% 12%, rgba(243, 104, 39, 0.36), transparent 72%),
                linear-gradient(155deg, #1E1917 0%, #111111 60%);
            color: #FFFFFF;
            box-shadow: 0 18px 40px rgba(17, 17, 17, 0.20);
        }

        .dm-nav-pill {
            color: #5C6068;
            transition: color 160ms ease, background-color 160ms ease;
        }

        .dm-nav-pill:hover {
            color: #111111;
            background: rgba(17, 17, 17, 0.04);
        }

        .dm-nav-pill-active {
            background: #111111;
            color: #FFFFFF !important;
            box-shadow: 0 6px 16px rgba(17, 17, 17, 0.16);
        }

        .dm-btn-dark {
            background: #111111;
            color: #FFFFFF;
            transition: background-color 160ms ease, transform 160ms ease;
        }

        .dm-btn-dark:hover {
            background: #262626;
            transform: translateY(-1px);
        }

        .dm-btn-orange {
            background: var(--dm-accent);
            color: #FFFFFF;
            transition: background-color 160ms ease, transform 160ms ease;
        }

        .dm-btn-orange:hover {
            background: var(--dm-accent-hover);
            transform: translateY(-1px);
        }

        .dm-btn-light {
            background: #FFFFFF;
            color: #111111;
            border: 1px solid rgba(17, 17, 17, 0.09);
            transition: background-color 160ms ease, transform 160ms ease;
        }

        .dm-btn-light:hover {
            background: #F4F5F6;
            transform: translateY(-1px);
        }

        .dm-input {
            background: #FAFAFB;
            border: 1px solid rgba(17, 17, 17, 0.10);
            color: #111111;
            transition: border-color 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
        }

        .dm-input:focus {
            outline: none;
            background: #FFFFFF;
            border-color: #111111;
            box-shadow: 0 0 0 3px rgba(243, 104, 39, 0.14);
        }

        .ag-preview-3d {
            transform-style: preserve-3d;
            transition: transform 260ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
            .ag-preview-3d {
                transform: none !important;
            }
        }
    </style>
</head>
<body class="min-h-screen relative overflow-x-hidden">
    <!-- Lapisan kedalaman spatial halus (parallax saat scroll) -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden z-0">
        <div class="ag-parallax-slow absolute -top-32 right-12 h-96 w-96 rounded-full bg-[#F36827]/10 blur-3xl"></div>
        <div class="ag-parallax-fast absolute -bottom-32 left-12 h-96 w-96 rounded-full bg-white/50 blur-3xl"></div>
    </div>

    @auth
    <div class="relative z-10 max-w-[1440px] mx-auto px-3 sm:px-6 py-4 sm:py-6 min-h-screen flex flex-col">
        <div class="dm-shell rounded-[30px] flex-1 flex flex-col overflow-hidden">
            <!-- Top Navigation Bar (gaya Domora: Brand Kiri + Floating Pill Tengah + Search & User Kanan) -->
            <header class="px-5 sm:px-7 py-4 flex items-center justify-between gap-4">
                <!-- Brand -->
                <div class="flex items-center gap-3 shrink-0">
                    <button type="button" onclick="document.getElementById('mobile-menu').classList.toggle('hidden')"
                            class="lg:hidden p-2 rounded-full bg-white border border-black/10 text-[#111111]"
                            aria-label="Buka menu">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <span class="h-9 w-9 rounded-xl bg-[#111111] flex items-center justify-center shadow-sm">
                            <svg class="w-4 h-4 text-[#F36827]" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 3L3 10.5V20a1 1 0 001 1h5.5v-6h5v6H20a1 1 0 001-1v-9.5L12 3z" />
                            </svg>
                        </span>
                        <span class="text-[17px] font-bold tracking-tight text-[#111111]">FadilaMart</span>
                    </a>
                </div>

                <!-- Floating Center Pill Navigation -->
                <nav class="hidden lg:flex items-center gap-1 dm-card-glass rounded-full p-1.5 text-[13px] font-medium">
                    <a href="{{ route('dashboard') }}"
                       class="dm-nav-pill flex items-center gap-1.5 px-4 py-1.5 rounded-full {{ request()->routeIs('dashboard') ? 'dm-nav-pill-active' : '' }}">
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('products.index') }}"
                       class="dm-nav-pill flex items-center gap-1.5 px-4 py-1.5 rounded-full {{ request()->routeIs('products.*') ? 'dm-nav-pill-active' : '' }}">
                        <span>Barang</span>
                    </a>
                    <a href="{{ route('transactions.index') }}"
                       class="dm-nav-pill flex items-center gap-1.5 px-4 py-1.5 rounded-full {{ request()->routeIs('transactions.*') ? 'dm-nav-pill-active' : '' }}">
                        <span>Transaksi</span>
                    </a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('categories.index') }}"
                           class="dm-nav-pill flex items-center gap-1.5 px-4 py-1.5 rounded-full {{ request()->routeIs('categories.*') ? 'dm-nav-pill-active' : '' }}">
                            <span>Kategori</span>
                        </a>
                        <a href="{{ route('reports.category-summary') }}"
                           class="dm-nav-pill flex items-center gap-1.5 px-4 py-1.5 rounded-full {{ request()->routeIs('reports.*') ? 'dm-nav-pill-active' : '' }}">
                            <span>Laporan</span>
                        </a>
                        <a href="{{ route('users.index') }}"
                           class="dm-nav-pill flex items-center gap-1.5 px-4 py-1.5 rounded-full {{ request()->routeIs('users.*') ? 'dm-nav-pill-active' : '' }}">
                            <span>Pengguna</span>
                        </a>
                    @endif
                </nav>

                <!-- Search + Low-Stock Bell + User + Logout -->
                <div class="flex items-center gap-2.5 shrink-0">
                    <form method="GET" action="{{ route('products.index') }}" class="hidden xl:flex items-center dm-card-glass rounded-full px-3.5 py-1.5 w-60">
                        <svg class="w-3.5 h-3.5 text-slate-400 mr-2 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                        </svg>
                        <input id="global-search" type="text" name="q" value="{{ request('q') }}" placeholder="Cari SKU, barang..."
                               class="bg-transparent text-xs text-[#111111] placeholder:text-slate-400 focus:outline-none w-full">
                        <span class="text-[10px] font-medium text-slate-400 ml-1">/</span>
                    </form>

                    <a href="{{ route('products.index', ['low_stock' => 1]) }}"
                       title="Barang stok menipis"
                       class="relative h-9 w-9 rounded-full dm-card-glass flex items-center justify-center text-slate-600 hover:text-[#111111] transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="absolute top-2 right-2.5 h-1.5 w-1.5 rounded-full bg-[#F36827]"></span>
                    </a>

                    <div class="hidden sm:flex items-center gap-2.5 pl-1">
                        <div class="h-9 w-9 rounded-full bg-[#111111] text-white flex items-center justify-center text-xs font-semibold">
                            {{ strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}
                        </div>
                        <div class="leading-tight hidden md:block">
                            <div class="text-xs font-semibold text-[#111111]">{{ auth()->user()->nama }}</div>
                            <div class="text-[11px] text-[#71757D] capitalize">{{ auth()->user()->role }}</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                        @csrf
                        <button type="submit" class="dm-btn-light px-3.5 py-1.5 rounded-full text-xs font-medium">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <!-- Menu Mobile -->
            <div id="mobile-menu" class="hidden lg:hidden px-5 pb-4 space-y-1.5 text-sm font-medium border-b border-black/5">
                <a href="{{ route('dashboard') }}" class="block px-4 py-2 rounded-full {{ request()->routeIs('dashboard') ? 'dm-nav-pill-active' : 'text-slate-600' }}">Dashboard</a>
                <a href="{{ route('products.index') }}" class="block px-4 py-2 rounded-full {{ request()->routeIs('products.*') ? 'dm-nav-pill-active' : 'text-slate-600' }}">Barang</a>
                <a href="{{ route('transactions.index') }}" class="block px-4 py-2 rounded-full {{ request()->routeIs('transactions.*') ? 'dm-nav-pill-active' : 'text-slate-600' }}">Transaksi</a>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('categories.index') }}" class="block px-4 py-2 rounded-full {{ request()->routeIs('categories.*') ? 'dm-nav-pill-active' : 'text-slate-600' }}">Kategori</a>
                    <a href="{{ route('reports.category-summary') }}" class="block px-4 py-2 rounded-full {{ request()->routeIs('reports.*') ? 'dm-nav-pill-active' : 'text-slate-600' }}">Laporan</a>
                    <a href="{{ route('users.index') }}" class="block px-4 py-2 rounded-full {{ request()->routeIs('users.*') ? 'dm-nav-pill-active' : 'text-slate-600' }}">Pengguna</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="pt-2">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded-full dm-btn-light text-xs font-semibold">Keluar</button>
                </form>
            </div>

            <!-- Konten -->
            <main class="flex-1 px-5 sm:px-7 pb-7 pt-2 space-y-5">
                @if(session('status'))
                    <div class="rounded-2xl bg-emerald-50 border border-emerald-200/80 px-4 py-3 text-sm text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="rounded-2xl bg-rose-50 border border-rose-200/80 px-4 py-3 text-sm text-rose-900">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @else
    @stack('backdrop')
    <main class="relative z-10 min-h-screen flex flex-col justify-center px-4 py-8">
        @if(session('status'))
            <div class="max-w-md w-full mx-auto mb-4 rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="max-w-md w-full mx-auto mb-4 rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-900">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
    @endauth

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // Pintasan keyboard '/' untuk fokus pencarian global
        const globalSearch = document.getElementById('global-search');
        if (globalSearch) {
            document.addEventListener('keydown', function (e) {
                if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA' && document.activeElement.tagName !== 'SELECT') {
                    e.preventDefault();
                    globalSearch.focus();
                }
            });
        }

        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReduced) {
            return;
        }

        document.querySelectorAll('.ag-preview-3d').forEach(function (card) {
            card.addEventListener('mouseenter', function () {
                card.style.willChange = 'transform';
            });
            card.addEventListener('mousemove', function (e) {
                const rect = card.getBoundingClientRect();
                const x = (e.clientX - rect.left) / rect.width - 0.5;
                const y = (e.clientY - rect.top) / rect.height - 0.5;
                card.style.transform = 'perspective(900px) rotateX(' + (-y * 5).toFixed(2) + 'deg) rotateY(' + (x * 5).toFixed(2) + 'deg)';
            });
            card.addEventListener('mouseleave', function () {
                card.style.transform = '';
                card.style.willChange = 'auto';
            });
        });

        if (typeof window.gsap !== 'undefined') {
            if (typeof window.ScrollTrigger !== 'undefined') {
                window.gsap.registerPlugin(window.ScrollTrigger);
            }

            const staggerItems = document.querySelectorAll('.ag-stagger');
            if (staggerItems.length > 0) {
                window.gsap.fromTo(
                    staggerItems,
                    { y: 12, opacity: 0 },
                    {
                        y: 0,
                        opacity: 1,
                        duration: 0.38,
                        stagger: 0.05,
                        ease: 'power2.out',
                        clearProps: 'transform,opacity,willChange'
                    }
                );
            }

            if (typeof window.ScrollTrigger !== 'undefined') {
                window.gsap.to('.ag-parallax-slow', {
                    y: -24,
                    ease: 'none',
                    scrollTrigger: { trigger: document.body, start: 'top top', end: 'bottom bottom', scrub: 0.6 }
                });
                window.gsap.to('.ag-parallax-fast', {
                    y: -44,
                    ease: 'none',
                    scrollTrigger: { trigger: document.body, start: 'top top', end: 'bottom bottom', scrub: 0.4 }
                });
            }
        }
    });
    </script>
</body>
</html>
