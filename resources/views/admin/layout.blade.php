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
    @php
        $manifestPath = public_path('build/manifest.json');
        $manifest = file_exists($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : [];
        $cssFile = $manifest['resources/css/app.css']['file'] ?? null;
        $jsFile = $manifest['resources/js/app.js']['file'] ?? null;
    @endphp
    @if($cssFile)<link rel="stylesheet" href="/build/{{ $cssFile }}">@endif
    @if($jsFile)<script type="module" src="/build/{{ $jsFile }}"></script>@endif
    <style>[x-cloak]{display:none!important;}</style>
</head>
<body class="bg-[#F4F4F4] text-[#101010] min-h-screen flex flex-col lg:flex-row antialiased"
      x-data="{ navOpen: false, collapsed: localStorage.getItem('ym_adm_col') === '1', notifOpen: false, profileOpen: false, toggleCol() { this.collapsed = !this.collapsed; localStorage.setItem('ym_adm_col', this.collapsed ? '1' : '0'); } }">
    @php
        $u = auth()->user();
        $role = $u?->primaryRoleSlug() ?? 'owner';
        $storeCfg = \App\Models\Setting::getConfig('store_config');
        $staffEnabled = (bool) ($storeCfg['staff_management_enabled'] ?? false);
        $navGroups = [
            'Core' => [
                ['route' => 'admin.dashboard', 'href' => '/admin', 'label' => 'Overview', 'perm' => 'overview.read', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6'],
                ['route' => 'admin.orders', 'href' => '/admin/orders', 'label' => 'Orders & Returns', 'perm' => 'orders.read', 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
                ['route' => 'admin.customers*', 'href' => '/admin/customers', 'label' => 'Customers', 'perm' => 'orders.read', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
            ],
            'Catalog' => [
                ['route' => 'admin.products*', 'href' => '/admin/products', 'label' => 'Products', 'perm' => 'catalog.write', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                ['route' => 'admin.categories*', 'href' => '/admin/categories', 'label' => 'Categories', 'perm' => 'catalog.write', 'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
                ['route' => 'admin.brands*', 'href' => '/admin/brands', 'label' => 'Brands', 'perm' => 'catalog.write', 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
                ['route' => 'admin.collections*', 'href' => '/admin/collections', 'label' => 'Collections', 'perm' => 'catalog.write', 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                ['route' => 'admin.inventory', 'href' => '/admin/inventory', 'label' => 'Inventory', 'perm' => 'inventory.write', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                ['route' => 'admin.media*', 'href' => '/admin/media', 'label' => 'Media Library', 'perm' => 'catalog.write', 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ],
            'Storefront' => [
                ['route' => 'admin.cms*', 'href' => '/admin/cms', 'label' => 'Homepage Editor', 'perm' => 'cms.write', 'icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z'],
                ['route' => 'admin.navigation*', 'href' => '/admin/navigation', 'label' => 'Navigation', 'perm' => 'cms.write', 'icon' => 'M4 6h16M4 12h16M4 18h10'],
                ['route' => 'admin.pages*', 'href' => '/admin/pages', 'label' => 'Pages & Policies', 'perm' => 'cms.write', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                ['route' => 'admin.marketing*', 'href' => '/admin/marketing', 'label' => 'Coupons, Bundles & Reviews', 'perm' => 'reviews.moderate', 'icon' => 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
                ['route' => 'admin.quotes*', 'href' => '/admin/quotes', 'label' => 'B2B Quotes', 'perm' => 'quotes.manage', 'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
            ],
            'Operations' => [
                ['route' => 'admin.shipping*', 'href' => '/admin/shipping', 'label' => 'Shipping & COD', 'perm' => 'settings.write', 'icon' => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1'],
                ['route' => 'admin.settings*', 'href' => '/admin/settings', 'label' => 'Settings & Audit', 'perm' => 'settings.write', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
            ],
        ];
        $pendingFulfil = \App\Models\Order::where('order_status', '!=', 'cancelled')->whereIn('fulfilment_status', ['unfulfilled', 'packed'])->count();
        $lowStk = \App\Models\InventoryLevel::whereColumn('available_qty', '<=', 'low_stock_threshold')->count();
        $pendingRev = \App\Models\Review::where('status', 'pending')->count();
        $alertCount = ($pendingFulfil > 0 ? 1 : 0) + ($lowStk > 0 ? 1 : 0) + ($pendingRev > 0 ? 1 : 0);
    @endphp

    {{-- Collapsible Desktop Sidebar --}}
    <aside :class="collapsed ? 'lg:w-[72px]' : 'lg:w-[248px]'"
           class="hidden lg:flex shrink-0 bg-[#101010] text-white flex-col min-h-screen sticky top-0 h-screen transition-[width] duration-150">
        <div class="p-4 border-b border-white/10 flex items-center justify-between gap-2">
            <a href="/admin" class="font-display font-extrabold italic text-[20px] tracking-[-0.04em] inline-flex items-baseline overflow-hidden whitespace-nowrap">
                <span x-show="!collapsed">YoungMoney</span>
                <span x-show="collapsed" x-cloak>YM</span>
                <span class="ml-[2px] w-[6px] h-[6px] bg-[#C1FA00] inline-block shrink-0"></span>
            </a>
            <button type="button" @click="toggleCol()" aria-label="Collapse sidebar" class="w-8 h-8 flex items-center justify-center rounded-[4px] hover:bg-white/10 text-white/70 cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
            </button>
        </div>

        <nav aria-label="Admin navigation" class="flex-1 p-2.5 space-y-4 overflow-y-auto">
            @foreach($navGroups as $groupName => $items)
                <div class="space-y-0.5">
                    <div x-show="!collapsed" class="px-2.5 pb-1 text-[10px] font-bold uppercase tracking-[0.12em] text-white/40">{{ $groupName }}</div>
                    @foreach($items as $item)
                        @if($u && $u->hasPermission($item['perm']))
                            <a href="{{ $item['href'] }}" title="{{ $item['label'] }}"
                               class="flex items-center gap-2.5 px-2.5 h-9 rounded-[4px] text-[13px] font-medium transition-colors {{ request()->routeIs($item['route']) ? 'bg-[#C1FA00] text-[#101010] font-extrabold' : 'text-white/80 hover:bg-white/10 hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                                <span x-show="!collapsed" class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="p-3 border-t border-white/10 space-y-1.5 text-[12px]">
            <a href="/" target="_blank" class="flex items-center gap-2 text-white/75 hover:text-[#C1FA00] px-1.5 py-1">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span x-show="!collapsed">View storefront</span>
            </a>
            <div x-show="!collapsed" class="text-[11px] text-white/45 px-1.5 truncate">Sole owner · {{ $role }}</div>
        </div>
    </aside>

    {{-- Mobile Top Bar --}}
    <div class="lg:hidden bg-[#101010] text-white px-4 h-14 flex items-center justify-between sticky top-0 z-30">
        <button type="button" @click="navOpen = !navOpen" aria-label="Toggle admin menu" class="w-10 h-10 flex items-center justify-center rounded-[4px] hover:bg-white/10 cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span class="font-display font-extrabold italic text-[17px]">YoungMoney<span class="ml-[2px] w-[5px] h-[5px] bg-[#C1FA00] inline-block"></span></span>
        <a href="/" class="text-[12px] text-[#C1FA00] font-bold">Store</a>
    </div>
    <div x-show="navOpen" x-cloak class="lg:hidden bg-[#101010] text-white px-4 pb-4 space-y-2 border-b border-white/10 max-h-[75vh] overflow-y-auto">
        @foreach($navGroups as $groupName => $items)
            <div class="text-[10px] uppercase tracking-[0.12em] text-white/40 pt-2">{{ $groupName }}</div>
            @foreach($items as $item)
                @if($u && $u->hasPermission($item['perm']))
                    <a href="{{ $item['href'] }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[4px] text-[13px] {{ request()->routeIs($item['route']) ? 'bg-[#C1FA00] text-[#101010] font-bold' : 'text-white/85' }}">{{ $item['label'] }}</a>
                @endif
            @endforeach
        @endforeach
        <form action="/admin/logout" method="POST" class="pt-2">@csrf<button type="submit" class="px-3 text-[13px] text-white/70 underline">Sign out</button></form>
    </div>

    {{-- Main Workspace --}}
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="bg-white border-b border-[#e5e5e5] px-4 lg:px-8 h-16 flex items-center justify-between gap-4 sticky top-0 z-20">
            <h1 class="font-display text-[19px] lg:text-[21px] font-bold truncate">@yield('heading', 'Overview')</h1>

            <div class="flex items-center gap-2.5 shrink-0">
                <form action="/admin/products" method="GET" class="hidden md:block w-[240px]">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search catalog..." aria-label="Global admin search"
                           class="w-full h-9 px-3 bg-[#F4F4F4] border border-transparent focus:border-[#101010] focus:bg-white rounded-[4px] text-[13px] outline-none">
                </form>

                {{-- Notification Centre --}}
                <div class="relative" @click.outside="notifOpen = false">
                    <button type="button" @click="notifOpen = !notifOpen" aria-label="Notifications" class="relative w-9 h-9 rounded-[4px] hover:bg-[#F4F4F4] flex items-center justify-center cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        @if($alertCount > 0)
                            <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-[#15499A]"></span>
                        @endif
                    </button>
                    <div x-show="notifOpen" x-cloak class="absolute right-0 mt-2 w-[280px] bg-white border border-[#e5e5e5] rounded-[6px] shadow-lg p-3 space-y-2 z-40 text-[13px]">
                        <div class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">Store Alerts</div>
                        @if($pendingFulfil > 0)<a href="/admin/orders" class="block p-2 rounded-[4px] hover:bg-[#F4F4F4]">{{ $pendingFulfil }} order(s) awaiting dispatch</a>@endif
                        @if($lowStk > 0)<a href="/admin/inventory" class="block p-2 rounded-[4px] hover:bg-[#F4F4F4]">{{ $lowStk }} SKU(s) low or out of stock</a>@endif
                        @if($pendingRev > 0)<a href="/admin/marketing" class="block p-2 rounded-[4px] hover:bg-[#F4F4F4]">{{ $pendingRev }} review(s) pending approval</a>@endif
                        @if($alertCount === 0)<p class="text-[#525252] text-[12px]">All caught up.</p>@endif
                    </div>
                </div>

                {{-- Profile Dropdown --}}
                <div class="relative" @click.outside="profileOpen = false">
                    <button type="button" @click="profileOpen = !profileOpen" class="h-9 px-2.5 rounded-[4px] border border-[#e5e5e5] hover:border-[#101010] flex items-center gap-2 text-[12px] font-bold cursor-pointer">
                        <span class="w-6 h-6 rounded-[4px] bg-[#101010] text-[#C1FA00] flex items-center justify-center text-[11px] font-extrabold">{{ strtoupper(substr($u?->name ?? 'O', 0, 1)) }}</span>
                        <span class="hidden sm:inline max-w-[110px] truncate">{{ $u?->name ?? 'Owner' }}</span>
                    </button>
                    <div x-show="profileOpen" x-cloak class="absolute right-0 mt-2 w-[220px] bg-white border border-[#e5e5e5] rounded-[6px] shadow-lg p-2 z-40 text-[13px] space-y-1">
                        <div class="px-2.5 py-1.5 border-b border-[#f0f0f0]">
                            <div class="font-bold truncate">{{ $u?->name }}</div>
                            <div class="text-[11px] text-[#525252] truncate">{{ $u?->email }}</div>
                        </div>
                        <a href="/admin/settings" class="block px-2.5 py-1.5 rounded-[4px] hover:bg-[#F4F4F4]">Store Settings</a>
                        <a href="/" target="_blank" class="block px-2.5 py-1.5 rounded-[4px] hover:bg-[#F4F4F4]">Open Storefront ↗</a>
                        <form action="/admin/logout" method="POST">@csrf<button type="submit" class="w-full text-left px-2.5 py-1.5 rounded-[4px] hover:bg-[#fef2f2] text-[#b91c1c] cursor-pointer">Sign out</button></form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 lg:p-8 max-w-[1360px] w-full">
            @if(session('status'))
                <div class="mb-5 p-3.5 bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] rounded-[4px] text-[13px] font-semibold">{{ session('status') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-5 p-3.5 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] rounded-[4px] text-[13px] font-semibold">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-5 p-3.5 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] rounded-[4px] text-[13px] font-semibold">{{ $errors->first() }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</body>
</html>
