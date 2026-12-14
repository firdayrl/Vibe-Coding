<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ request()->routeIs('tickets.show') ? '#25134D' : '#6638C8' }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-base-path" content="{{ rtrim(request()->getBaseUrl(), '/') }}">
    <title>@yield('title', 'CampusEvent')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @php($isTicketPage = request()->routeIs('tickets.show'))
    <header class="border-b border-white/10 bg-[#25134D] shadow-[0_8px_24px_rgba(37,19,77,0.18)]">
        <nav class="shell flex h-16 items-center justify-between gap-2" aria-label="Navigasi utama">
            <a href="{{ url('/') }}" class="flex min-w-0 shrink-0 items-center gap-2.5 rounded-xl focus-visible:ring-offset-[#25134D] sm:gap-3">
                <span class="grid size-9 place-items-center rounded-xl bg-[#6638C8] text-sm font-black text-white shadow-md shadow-black/15 sm:size-10">CE</span>
                <span class="text-sm font-black tracking-tight text-white sm:text-base">CampusEvent</span>
            </a>
            <div class="flex min-w-0 items-center gap-1.5 sm:gap-2">
                <a href="{{ url('/events') }}" class="hidden min-h-10 items-center rounded-xl px-2.5 py-2 text-sm font-bold transition focus-visible:ring-offset-[#25134D] {{ request()->routeIs('events.*') ? 'text-[#B9A4F5] underline decoration-2 decoration-[#B9A4F5] underline-offset-8' : 'text-white/85 hover:bg-[#6638C8]/45 hover:text-[#B9A4F5]' }} sm:inline-flex">Event</a>
                <details class="relative sm:hidden">
                    <summary class="flex min-h-10 cursor-pointer list-none items-center rounded-xl border border-[#B9A4F5]/35 px-2.5 text-xs font-bold text-white transition hover:border-[#B9A4F5] hover:bg-[#6638C8]/50 hover:text-[#B9A4F5] focus-visible:ring-offset-[#25134D]" aria-label="Buka menu navigasi">
                        <svg class="mr-1.5 size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        Menu
                    </summary>
                    <div class="absolute right-0 top-full z-40 mt-2 w-52 rounded-2xl border border-[#B9A4F5]/30 bg-[#25134D] p-2 text-sm shadow-xl shadow-black/25">
                        <a href="{{ url('/') }}" class="block rounded-xl px-3 py-2.5 font-bold text-white transition hover:bg-[#6638C8] hover:text-[#B9A4F5]">Beranda</a>
                        <a href="{{ url('/events') }}" class="block rounded-xl px-3 py-2.5 font-bold transition {{ request()->routeIs('events.*') ? 'text-[#B9A4F5] underline decoration-2 decoration-[#B9A4F5] underline-offset-4' : 'text-white hover:bg-[#6638C8] hover:text-[#B9A4F5]' }}">Jelajahi event</a>
                        <div id="nav-mobile-auth" class="mt-2 grid gap-1 border-t border-white/15 pt-2">
                            <a href="{{ url('/login') }}" class="block rounded-xl border border-[#B9A4F5]/40 px-3 py-2.5 font-bold text-white transition hover:bg-[#6638C8] hover:text-[#B9A4F5]">Masuk</a>
                            <a href="{{ url('/register') }}" class="block rounded-xl bg-[#6638C8] px-3 py-2.5 font-bold text-white transition hover:bg-[#452080]">Daftar</a>
                        </div>
                    </div>
                </details>
                <div id="nav-auth" class="hidden items-center gap-1.5 sm:flex">
                    <a href="{{ url('/login') }}" class="inline-flex min-h-10 items-center rounded-xl border border-[#B9A4F5]/45 px-3 py-2 text-sm font-bold text-white transition hover:border-[#B9A4F5] hover:bg-[#6638C8]/45 hover:text-[#B9A4F5] focus-visible:ring-offset-[#25134D]">Masuk</a>
                    <a href="{{ url('/register') }}" class="inline-flex min-h-10 items-center rounded-xl bg-[#6638C8] px-3 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-[#452080] focus-visible:ring-offset-[#25134D]">Daftar</a>
                </div>
            </div>
        </nav>
    </header>

    <main>@yield('content')</main>

    <footer class="{{ $isTicketPage ? 'border-t border-white/10 bg-[#25134D]' : 'mt-16 border-t border-[#e9e1f8] bg-white/80' }}">
        <div class="shell py-6 text-sm {{ $isTicketPage ? 'text-campus-50/60' : 'text-slate-500' }}">
            <p>CampusEvent — Portal event dan tiket kampus.</p>
        </div>
    </footer>
</body>
</html>
