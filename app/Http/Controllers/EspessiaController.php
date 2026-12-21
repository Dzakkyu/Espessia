<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ToppingResource;
use App\Jobs\SendWhatsAppNotification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemTopping;
use App\Models\Product;
use App\Models\Topping;
use App\Models\User;
use App\Notifications\OrderWhatsAppNotification;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EspessiaController extends Controller
{
    public function home(): View
    {
        return view('welcome', ['products' => Product::where('is_available', true)->where('type', 'custom')->get(), 'defaultProducts' => Product::where('is_available', true)->where('type', 'default')->get(), 'toppings' => Topping::where('is_available', true)->get()]);
    }

    public function login(): View
    {
        return view('admin', ['mode' => 'login']);
    }

    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->role === 'penjual' ? '/admin/dashboard' : '/');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['role'] = 'pembeli';
        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function forgotPasswordForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email:rfc', 'max:100', 'exists:users,email'],
        ]);

        $status = Password::sendResetLink($credentials);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', 'Tautan reset kata sandi telah dikirim.')
            : back()->withErrors(['email' => 'Kami tidak dapat mengirim tautan reset.']);
    }

    public function resetPasswordForm(string $token, Request $request): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email:rfc', 'max:100', 'exists:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $status = Password::reset(
            $credentials,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();
                $message = 'Kata sandi akun Espessia Anda berhasil diperbarui.';
                $user->notify(new OrderWhatsAppNotification('ACCOUNT', $message));
                if ($user->phone) {
                    SendWhatsAppNotification::dispatch($user->phone, $message);
                }
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui.')
            : back()->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.']);
    }

    public function menu(): JsonResponse
    {
        $menu = Cache::get('espessia.menu');
        $menuKeys = ['products', 'default_products', 'toppings'];
        $validCache = is_array($menu);
        foreach ($menuKeys as $key) {
            if (! is_array($menu[$key] ?? null)) {
                $validCache = false;
                break;
            }

            foreach ($menu[$key] as $item) {
                if (! is_array($item)) {
                    $validCache = false;
                    break 2;
                }
            }
        }

        if (! $validCache) {
            Cache::forget('espessia.menu');
            $menu = Cache::remember('espessia.menu', now()->addMinutes(10), fn (): array => [
                'products' => Product::where('is_available', true)->where('stock', '>', 0)->where('type', 'custom')->get()->toArray(),
                'default_products' => Product::where('is_available', true)->where('stock', '>', 0)->where('type', 'default')->get()->toArray(),
                'toppings' => Topping::where('is_available', true)->where('stock', '>', 0)->get()->toArray(),
            ]);
        }

        return response()->json([
            'products' => ProductResource::collection(Product::hydrate($menu['products']))->resolve(),
            'default_products' => ProductResource::collection(Product::hydrate($menu['default_products']))->resolve(),
            'toppings' => ToppingResource::collection(Topping::hydrate($menu['toppings']))->resolve(),
        ]);
    }

    public function createOrder(CreateOrderRequest $request): JsonResponse
    {
        Gate::authorize('create', Order::class);
        $data = $request->validated();
        $productIds = collect($data['items'])->pluck('product_id')->unique();
        $products = Product::whereIn('id', $productIds)->where('is_available', true)->lockForUpdate()->get()->keyBy('id');
        if ($products->count() !== $productIds->count()) {
            throw ValidationException::withMessages(['items' => 'Satu atau lebih produk tidak tersedia.']);
        }
        foreach ($data['items'] as $line) {
            $product = $products->get($line['product_id']);
            if ((int) $product->stock < (int) $line['quantity']) {
                throw ValidationException::withMessages(['items' => 'Stok produk '.$product->flavor_name.' tidak mencukupi.']);
            }
            if ($product->type === 'default' && ! empty($line['topping_ids'])) {
                throw ValidationException::withMessages(['items' => 'Produk siap jual tidak menerima topping kustom.']);
            }
            if ($product->type === 'custom' && empty($line['topping_ids'])) {
                throw ValidationException::withMessages(['items' => 'Pilih minimal satu rasa rakitan untuk produk kustom.']);
            }
        }
        $toppingIds = collect($data['items'])->flatMap(fn (array $item): array => $item['topping_ids'] ?? [])->unique();
        $availableToppings = Topping::whereIn('id', $toppingIds)->where('is_available', true)->lockForUpdate()->get()->keyBy('id');
        $availableToppingIds = $availableToppings->keys()->all();
        if (count($availableToppingIds) !== $toppingIds->count()) {
            throw ValidationException::withMessages(['items' => 'Satu atau lebih topping tidak tersedia.']);
        }
        foreach ($data['items'] as $line) {
            foreach ($line['topping_ids'] ?? [] as $toppingId) {
                if ((int) $availableToppings->get($toppingId)->stock < 1) {
                    throw ValidationException::withMessages(['items' => 'Stok topping tidak mencukupi.']);
                }
            }
        }
        $order = DB::transaction(function () use ($data, $request, $products, $availableToppings): Order {
            $order = Order::create(['user_id' => $request->user()?->id, 'customer_name' => $data['customer_name'], 'customer_phone' => $data['customer_phone'], 'order_code' => 'ESP-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)), 'delivery_method' => $data['delivery_method'], 'pickup_point' => $data['delivery_method'] === 'delivery' ? $data['home_address'] : $data['pickup_point'], 'total_amount' => 0, 'status' => 'menunggu', 'payment_status' => 'pending', 'payment_method' => 'midtrans']);
            $total = 0;
            foreach ($data['items'] as $line) {
                $product = $products->get($line['product_id']);
                $product->decrement('stock', (int) $line['quantity']);
                $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => $line['quantity'], 'unit_base_price' => $product->base_price, 'subtotal' => $product->base_price * $line['quantity']]);
                $total += $product->base_price * $line['quantity'];
                foreach ($line['topping_ids'] ?? [] as $toppingId) {
                    $topping = $availableToppings->get($toppingId);
                    $topping->decrement('stock');
                    OrderItemTopping::create(['order_item_id' => $item->id, 'topping_id' => $topping->id, 'unit_topping_price' => $topping->price]);
                    $total += $topping->price;
                }
            }
            $order->update(['total_amount' => $total + ($data['delivery_method'] === 'delivery' ? 2000 : 0)]);

            return $order;
        });

        $midtrans = app(MidtransService::class)->createTransaction($order);
        $message = 'Pesanan '.$order->order_code.' berhasil dibuat. Total Rp '.number_format($order->total_amount, 0, ',', '.').'.';
        $request->user()?->notify(new OrderWhatsAppNotification($order->order_code, $message));
        SendWhatsAppNotification::dispatch($order->customer_phone, $message);

        return response()->json([
            'order_code' => $order->order_code,
            'payment_status' => $order->payment_status,
            'snap_token' => $midtrans['transaction']['token'] ?? null,
            'payment_url' => $midtrans['transaction']['redirect_url'] ?? null,
        ], 201);
    }

    public function myOrders(Request $request): View
    {
        return view('orders', ['orders' => $request->user()->orders()->with('items.product', 'items.toppings.topping')->latest()->paginate(10)]);
    }

    public function dashboard(): JsonResponse
    {
        $productsSold = OrderItem::query()->whereHas('order', fn ($query) => $query->whereIn('status', ['diproses', 'diantar', 'selesai']))->selectRaw('product_id, SUM(quantity) as sold')->groupBy('product_id')->orderByDesc('sold')->with('product')->limit(5)->get();
        $toppingsSold = OrderItemTopping::query()->whereHas('item.order', fn ($query) => $query->whereIn('status', ['diproses', 'diantar', 'selesai']))->selectRaw('topping_id, COUNT(*) as sold')->groupBy('topping_id')->orderByDesc('sold')->with('topping')->limit(5)->get();

        return response()->json([
            'revenue' => Order::whereIn('status', ['diproses', 'diantar', 'selesai'])->sum('total_amount'),
            'revenue_today' => Order::whereIn('status', ['diproses', 'diantar', 'selesai'])->whereDate('created_at', today())->sum('total_amount'),
            'orders_today' => Order::whereDate('created_at', today())->count(),
            'products' => Product::where('is_available', true)->count(), 'toppings' => Topping::where('is_available', true)->count(),
            'best_selling_products' => $productsSold, 'favorite_toppings' => $toppingsSold,
            'products_list' => Product::paginate(50), 'toppings_list' => Topping::paginate(50),
            'orders_list' => Order::with('items.product', 'items.toppings.topping')->latest()->paginate(20),
        ]);
    }

    public function saveProduct(Request $request, ?Product $product = null): JsonResponse
    {
        $data = $request->validate(['flavor_name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string'], 'base_price' => ['required', 'integer', 'min:0'], 'color_hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'is_available' => ['sometimes', 'boolean'], 'image' => ['nullable', 'image', 'max:4096']]);
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $data['image_data'] = $image->getContent();
            $data['image_mime'] = $image->getMimeType();
        }
        unset($data['image']);
        $product ? $product->update($data) : $product = Product::create($data);

        return response()->json($product);
    }

    public function saveTopping(Request $request, ?Topping $topping = null): JsonResponse
    {
        $data = $request->validate(['topping_name' => ['required', 'string', 'max:100'], 'category' => ['required', Rule::in(['topping', 'sauce', 'side'])], 'price' => ['required', 'integer', 'min:0'], 'color_hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'is_available' => ['sometimes', 'boolean'], 'image' => ['nullable', 'image', 'max:4096']]);
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $data['image_data'] = $image->getContent();
            $data['image_mime'] = $image->getMimeType();
        }
        unset($data['image']);
        $topping ? $topping->update($data) : $topping = Topping::create($data);

        return response()->json($topping);
    }

    public function orderStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        Gate::authorize('update', $order);
        $data = $request->validated();
        $previousStatus = $order->status;
        $order->update($data);
        if ($previousStatus !== 'dibatalkan' && $data['status'] === 'dibatalkan') {
            DB::transaction(function () use ($order): void {
                foreach ($order->items()->with('product', 'toppings.topping')->get() as $item) {
                    if ($item->product) {
                        $item->product->increment('stock', (int) $item->quantity);
                    }
                    foreach ($item->toppings as $entry) {
                        if ($entry->topping) {
                            $entry->topping->increment('stock');
                        }
                    }
                }
            });
        }
        $message = 'Pesanan '.$order->order_code.' status diperbarui menjadi '.$data['status'].'.';
        $order->user?->notify(new OrderWhatsAppNotification($order->order_code, $message));
        SendWhatsAppNotification::dispatch($order->customer_phone, $message);

        return response()->json($order);
    }
}
