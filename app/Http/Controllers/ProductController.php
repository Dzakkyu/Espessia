<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Product::all());
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);

        return response()->json($this->save($request, new Product), 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($product);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        return response()->json($this->save($request, $product));
    }

    public function destroy(Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);
        $product->delete();

        return response()->json(['deleted' => true]);
    }

    private function save(Request $request, Product $product): Product
    {
        $data = $request->validated();
        $data['base_price'] = (int) round((float) ($data['base_price'] ?? $product->base_price));
        $data['description'] ??= '';
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $data['image_data'] = $image->getContent();
            $data['image_mime'] = $image->getMimeType();
        }
        unset($data['image']);
        $product->fill($data)->save();

        return $product;
    }
}
