<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Merchant Sign In — YoungMoney Gadgets</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-[#F4F4F4] text-[#101010] min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-[420px] bg-white border border-[#e5e5e5] rounded-[8px] p-7 space-y-5">
        <div>
            <div class="font-display font-extrabold italic text-[24px] tracking-[-0.04em]">YoungMoney<span class="ml-[2px] w-[6px] h-[6px] bg-[#C1FA00] inline-block"></span></div>
            <h1 class="font-display text-[22px] font-bold mt-2">Merchant Admin Sign In</h1>
            <p class="text-[13px] text-[#525252]">Independent workspace with least-privilege RBAC roles.</p>
        </div>

        @if($errors->any())
            <div class="p-3 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] rounded-[4px] text-[13px] font-semibold">{{ $errors->first() }}</div>
        @endif

        <form action="/admin/login" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Staff email</label>
                <input name="email" type="email" required value="{{ old('email') }}" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Password</label>
                <input name="password" type="password" required class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
            </div>
            <button type="submit" class="h-11 w-full bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer">
                Sign in to Admin
            </button>
        </form>

        @if(config('youngmoney.allow_demo_catalog', false))
            <div class="text-[11px] text-[#525252] bg-[#F4F4F4] p-3 rounded-[4px] space-y-1">
                <div class="font-bold uppercase tracking-[0.06em]">Development Demo Accounts</div>
                <div>Owner: <code class="font-mono">owner@youngmoneygadgets.in</code></div>
                <div>Catalog: <code class="font-mono">catalog@youngmoneygadgets.in</code></div>
                <div>Password: <code class="font-mono">YoungMoneyDemo#2026</code></div>
            </div>
        @endif
        <a href="/" class="block text-center text-[12px] text-[#525252] underline">← Back to storefront</a>
    </div>
</body>
</html>
