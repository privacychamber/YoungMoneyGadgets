<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $shared = StorefrontController::sharedData();
        $user = $request->user();
        $orders = $user
            ? Order::where('user_id', $user->id)->orWhere('guest_email', $user->email)->with('items')->latest()->get()
            : collect();
        return view('pages.account', array_merge($shared, compact('user', 'orders')));
    }

    public function login(Request $request)
    {
        $creds = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Preserve guest cart before regenerating session
        $guestCart = $request->session()->get('ym_cart', []);

        if (!Auth::attempt(['email' => strtolower($creds['email']), 'password' => $creds['password'], 'is_active' => true])) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->withInput();
        }
        $request->session()->regenerate();

        // Safe guest cart merge on login
        $merged = $request->session()->get('ym_cart', []);
        foreach ($guestCart as $variantId => $qty) {
            $merged[$variantId] = min(20, ($merged[$variantId] ?? 0) + (int) $qty);
        }
        $request->session()->put('ym_cart', $merged);

        return redirect('/account')->with('status', 'Signed in.');
    }

    public function register(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = User::create([
            'name' => $v['name'],
            'email' => strtolower($v['email']),
            'phone' => $v['phone'] ?? null,
            'password' => Hash::make($v['password']),
            'is_staff' => false,
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect('/account')->with('status', 'Account created.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function invoice(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', strtoupper($orderNumber))
            ->with(['items', 'shippingAddress'])
            ->firstOrFail();

        $user = $request->user();
        $contact = strtolower(trim((string) $request->query('contact', '')));
        $allowed = ($user && ($user->is_staff || $user->id === $order->user_id || strtolower($user->email) === strtolower($order->guest_email)))
            || ($contact !== '' && $contact === strtolower($order->guest_email));

        if (!$allowed) {
            abort(403, 'Unauthorized invoice access.');
        }

        $store = StorefrontController::sharedData()['store'];
        return view('pages.invoice', compact('order', 'store'));
    }
}
