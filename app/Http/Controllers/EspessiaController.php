<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemTopping;
use App\Models\Product;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->role === 'penjual' ? '/admin/dashboard' : '/');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'phone' => ['nullable', 'string', 'max:20'], 'email' => ['required', 'email', 'max:100', 'unique:users,email'], 'password' => ['required', 'string', 'min:8', 'confirmed']]);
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

    public function menu(): JsonResponse
    {
        return response()->json(['products' => Product::where('is_available', true)->where('type', 'custom')->get(), 'default_products' => Product::where('is_available', true)->where('type', 'default')->get(), 'toppings' => Topping::where('is_available', true)->get()]);
    }

    public function createOrder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'], 'customer_phone' => ['required', 'string', 'max:20'],
            'delivery_method' => ['required', Rule::in(['pickup', 'delivery'])],
            'pickup_point' => [Rule::requiredIf($request->input('delivery_method') === 'pickup'), 'string', Rule::in(['Rumah Nathan', 'Kampus'])],
            'home_address' => [Rule::requiredIf($request->input('delivery_method') === 'delivery'), 'string', 'max:150'],
            'items' => ['required', 'array', 'min:1'], 'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'], 'items.*.topping_ids' => ['sometimes', 'array', 'max:10'],
            'items.*.topping_ids.*' => ['integer', 'distinct', 'exists:toppings,id'],
        ]);
        $productIds = collect($data['items'])->pluck('product_id')->unique();
        $products = Product::whereIn('id', $productIds)->where('is_available', true)->get()->keyBy('id');
        if ($products->count() !== $productIds->count()) {
            throw ValidationException::withMessages(['items' => 'Satu atau lebih produk tidak tersedia.']);
        }
        foreach ($data['items'] as $line) {
            $product = $products->get($line['product_id']);
            if ($product->type === 'default' && ! empty($line['topping_ids'])) {
                throw ValidationException::withMessages(['items' => 'Produk siap jual tidak menerima topping kustom.']);
            }
            if ($product->type === 'custom' && empty($line['topping_ids'])) {
                throw ValidationException::withMessages(['items' => 'Pilih minimal satu rasa rakitan untuk produk kustom.']);
            }
        }
        $toppingIds = collect($data['items'])->flatMap(fn (array $item): array => $item['topping_ids'] ?? [])->unique();
        $availableToppingIds = Topping::whereIn('id', $toppingIds)->where('is_available', true)->pluck('id')->all();
        if (count($availableToppingIds) !== $toppingIds->count()) {
            throw ValidationException::withMessages(['items' => 'Satu atau lebih topping tidak tersedia.']);
        }
        $order = DB::transaction(function () use ($data, $request, $products): Order {
            $order = Order::create(['user_id' => $request->user()?->id, 'customer_name' => $data['customer_name'], 'customer_phone' => $data['customer_phone'], 'order_code' => 'ESP-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)), 'delivery_method' => $data['delivery_method'], 'pickup_point' => $data['delivery_method'] === 'delivery' ? $data['home_address'] : $data['pickup_point'], 'total_amount' => 0, 'status' => 'menunggu']);
            $total = 0;
            foreach ($data['items'] as $line) {
                $product = $products->get($line['product_id']);
                $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => $line['quantity'], 'unit_base_price' => $product->base_price, 'subtotal' => $product->base_price * $line['quantity']]);
                $total += $product->base_price * $line['quantity'];
                $toppings = Topping::whereIn('id', $line['topping_ids'] ?? [])->where('is_available', true)->get();
                foreach ($toppings as $topping) {
                    OrderItemTopping::create(['order_item_id' => $item->id, 'topping_id' => $topping->id, 'unit_topping_price' => $topping->price]);
                    $total += $topping->price;
                }
            }
            $order->update(['total_amount' => $total + ($data['delivery_method'] === 'delivery' ? 2000 : 0)]);

            return $order;
        });

        return response()->json(['order_code' => $order->order_code], 201);
    }

    public function myOrders(Request $request): View
    {
        return view('orders', ['orders' => $request->user()->orders()->with('items.product', 'items.toppings.topping')->latest()->get()]);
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
            'products_list' => Product::all(), 'toppings_list' => Topping::all(),
            'orders_list' => Order::with('items.product', 'items.toppings.topping')->latest()->limit(100)->get(),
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

    public function orderStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['menunggu', 'diproses', 'diantar', 'selesai', 'dibatalkan'])]]);
        $order->update($data);

        return response()->json($order);
    }
}
