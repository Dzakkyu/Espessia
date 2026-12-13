<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Product::all());
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->save($request, new Product), 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($product);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        return response()->json($this->save($request, $product));
    }

    public function destroy(Product $product): JsonResponse
    {
        if ($product->image_url) {
            Storage::disk('public')->delete($product->image_url);
        }
        $product->delete();

        return response()->json(['deleted' => true]);
    }

    private function save(Request $request, Product $product): Product
    {
        $data = $request->validate(['flavor_name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string'], 'base_price' => ['required', 'numeric', 'min:0'], 'color_hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'type' => ['required', 'in:default,custom'], 'is_available' => ['sometimes', 'boolean'], 'image' => ['nullable', 'image', 'max:4096']]);
        $data['base_price'] = (int) round((float) $data['base_price']);
        $data['description'] ??= '';
        if ($request->hasFile('image')) {
            if ($product->image_url) {
                Storage::disk('public')->delete($product->image_url);
            }
            $data['image_url'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image']);
        $product->fill($data)->save();

        return $product;
    }
}
