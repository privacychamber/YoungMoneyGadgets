<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — YoungMoney Merchant</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important;}</style>
</head>
<body class="bg-[#F4F4F4] text-[#101010] min-h-screen flex flex-col lg:flex-row antialiased" x-data="{ navOpen: false }">
    @php
        $u = auth()->user();
        $role = $u?->primaryRoleSlug() ?? 'staff';
        $nav = [
            ['route' => 'admin.dashboard', 'href' => '/admin', 'label' => 'Overview', 'perm' => 'overview.read'],
            ['route' => 'admin.orders', 'href' => '/admin/orders', 'label' => 'Orders', 'perm' => 'orders.read'],
            ['route' => 'admin.products', 'href' => '/admin/products', 'label' => 'Products & CSV', 'perm' => 'catalog.write'],
            ['route' => 'admin.inventory', 'href' => '/admin/inventory', 'label' => 'Inventory', 'perm' => 'inventory.write'],
            ['route' => 'admin.cms', 'href' => '/admin/cms', 'label' => 'Storefront CMS', 'perm' => 'cms.write'],
            ['route' => 'admin.quotes', 'href' => '/admin/quotes', 'label' => 'B2B Quotes', 'perm' => 'quotes.manage'],
            ['route' => 'admin.marketing', 'href' => '/admin/marketing', 'label' => 'Marketing & Reviews', 'perm' => 'reviews.moderate'],
            ['route' => 'admin.settings', 'href' => '/admin/settings', 'label' => 'Settings & Audit', 'perm' => 'settings.write'],
        ];
    @endphp

    {{-- Sidebar Desktop --}}
    <aside class="hidden lg:flex lg:w-[240px] shrink-0 bg-[#101010] text-white flex-col min-h-screen sticky top-0 h-screen">
        <div class="p-5 border-b border-white/10">
            <a href="/admin" class="font-display font-extrabold italic text-[20px] tracking-[-0.04em] inline-flex items-baseline">
                YoungMoney<span class="ml-[2px] w-[6px] h-[6px] bg-[#C1FA00] inline-block"></span>
            </a>
            <div class="text-[11px] uppercase tracking-[0.08em] text-white/55 mt-1">Merchant Admin · {{ $role }}</div>
        </div>
        <nav aria-label="Admin navigation" class="flex-1 p-3 space-y-1 overflow-y-auto">
            @foreach($nav as $item)
                @if($u && $u->hasPermission($item['perm']))
                    <a href="{{ $item['href'] }}"
                       class="flex items-center px-3 h-10 rounded-[4px] text-[13px] font-semibold transition-colors {{ request()->routeIs($item['route']) ? 'bg-[#C1FA00] text-[#101010] font-extrabold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                        {{ $item['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="p-4 border-t border-white/10 space-y-2 text-[12px]">
            <a href="/" target="_blank" class="block text-white/75 hover:text-[#C1FA00]">↗ View storefront</a>
            <div class="text-white/55 truncate">{{ $u?->email }}</div>
            <form action="/admin/logout" method="POST">
                @csrf
                <button type="submit" class="text-white/75 hover:text-white underline cursor-pointer">Sign out</button>
            </form>
        </div>
    </aside>

    {{-- Mobile Top Header --}}
    <div class="lg:hidden bg-[#101010] text-white px-4 h-14 flex items-center justify-between sticky top-0 z-30">
        <button type="button" @click="navOpen = !navOpen" aria-label="Toggle admin menu" class="w-10 h-10 flex items-center justify-center rounded-[4px] hover:bg-white/10 cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span class="font-display font-extrabold italic text-[17px]">YM Admin · {{ $role }}</span>
        <a href="/" class="text-[12px] text-[#C1FA00] font-bold">Store</a>
    </div>
    <div x-show="navOpen" x-cloak class="lg:hidden bg-[#101010] text-white px-4 pb-4 space-y-1 border-b border-white/10">
        @foreach($nav as $item)
            @if($u && $u->hasPermission($item['perm']))
                <a href="{{ $item['href'] }}" class="block px-3 py-2.5 rounded-[4px] text-[14px] {{ request()->routeIs($item['route']) ? 'bg-[#C1FA00] text-[#101010] font-bold' : 'text-white/85' }}">{{ $item['label'] }}</a>
            @endif
        @endforeach
        <form action="/admin/logout" method="POST" class="pt-2">
            @csrf
            <button type="submit" class="px-3 text-[13px] text-white/70 underline">Sign out</button>
        </form>
    </div>

    {{-- Main Workspace --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="bg-white border-b border-[#e5e5e5] px-4 lg:px-8 h-16 flex items-center justify-between gap-4">
            <h1 class="font-display text-[20px] font-bold truncate">@yield('heading', 'Overview')</h1>
            <form action="/admin/products" method="GET" class="hidden sm:block w-full max-w-[300px]">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products / models..." aria-label="Search admin catalog"
                       class="w-full h-10 px-3 bg-[#F4F4F4] border border-transparent focus:border-[#101010] focus:bg-white rounded-[4px] text-[13px] outline-none">
            </form>
        </header>

        <main class="flex-1 p-4 lg:p-8 max-w-[1320px] w-full">
            @if(session('status'))
                <div class="mb-5 p-3.5 bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] rounded-[4px] text-[13px] font-semibold">{{ session('status') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-5 p-3.5 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] rounded-[4px] text-[13px] font-semibold">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
    <style>[x-cloak] { display: none !important; }</style>
</body>
</html>
