<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreToppingRequest;
use App\Http\Requests\UpdateToppingRequest;
use App\Http\Resources\ToppingResource;
use App\Models\Topping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class ToppingController extends Controller
{
    public function index(): JsonResponse
    {
        $toppings = Topping::paginate(50);

        return response()->json([
            'data' => ToppingResource::collection($toppings)->resolve(),
            'links' => $toppings->linkCollection(),
            'meta' => [
                'current_page' => $toppings->currentPage(),
                'last_page' => $toppings->lastPage(),
                'per_page' => $toppings->perPage(),
                'total' => $toppings->total(),
            ],
        ]);
    }

    public function store(StoreToppingRequest $request): JsonResponse
    {
        Gate::authorize('create', Topping::class);
        $topping = $this->save($request, new Topping);

        return response()->json([
            ...(new ToppingResource($topping))->resolve(),
            'message' => 'Topping berhasil dibuat',
        ], 201);
    }

    public function show(Topping $topping): JsonResponse
    {
        return response()->json((new ToppingResource($topping))->resolve());
    }

    public function update(UpdateToppingRequest $request, Topping $topping): JsonResponse
    {
        Gate::authorize('update', $topping);

        return response()->json((new ToppingResource($this->save($request, $topping)))->resolve());
    }

    public function destroy(Topping $topping): JsonResponse
    {
        Gate::authorize('delete', $topping);
        if ($topping->orderItemToppings()->exists()) {
            return response()->json(['message' => 'Topping sudah dipakai dalam pesanan; tandai habis.'], 422);
        }
        $topping->delete();
        Cache::forget('espessia.menu');

        return response()->json(['deleted' => true]);
    }

    private function save(Request $request, Topping $topping): Topping
    {
        $data = $request->validated();
        $data['stock'] = (int) ($data['stock'] ?? $topping->stock ?? 100);
        $data['price'] = (int) round((float) ($data['price'] ?? $topping->price));
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $data['image_data'] = $image->getContent();
            $data['image_mime'] = $image->getMimeType();
        }
        unset($data['image']);
        $topping->fill($data)->save();
        Cache::forget('espessia.menu');

        return $topping;
    }
}
