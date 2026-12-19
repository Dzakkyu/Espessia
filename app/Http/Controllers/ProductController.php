<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::paginate(50);

        return response()->json([
            'data' => ProductResource::collection($products)->resolve(),
            'links' => $products->linkCollection(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);
        $product = $this->save($request, new Product);

        return response()->json([
            ...(new ProductResource($product))->resolve(),
            'message' => 'Produk berhasil dibuat',
        ], 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json((new ProductResource($product))->resolve());
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        Gate::authorize('update', $product);

        return response()->json((new ProductResource($this->save($request, $product)))->resolve());
    }

    public function destroy(Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);
        $product->delete();
        Cache::forget('espessia.menu');

        return response()->json(['deleted' => true]);
    }

    private function save(Request $request, Product $product): Product
    {
        $data = $request->validated();
        $data['stock'] = (int) ($data['stock'] ?? $product->stock ?? 100);
        $data['base_price'] = (int) round((float) ($data['base_price'] ?? $product->base_price));
        $data['description'] ??= '';
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $data['image_data'] = $image->getContent();
            $data['image_mime'] = $image->getMimeType();
        }
        unset($data['image']);
        $product->fill($data)->save();
        Cache::forget('espessia.menu');

        return $product;
    }
}
