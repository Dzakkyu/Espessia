<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreToppingRequest;
use App\Http\Requests\UpdateToppingRequest;
use App\Models\Topping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ToppingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Topping::all());
    }

    public function store(StoreToppingRequest $request): JsonResponse
    {
        Gate::authorize('create', Topping::class);

        return response()->json($this->save($request, new Topping), 201);
    }

    public function show(Topping $topping): JsonResponse
    {
        return response()->json($topping);
    }

    public function update(UpdateToppingRequest $request, Topping $topping): JsonResponse
    {
        Gate::authorize('update', $topping);

        return response()->json($this->save($request, $topping));
    }

    public function destroy(Topping $topping): JsonResponse
    {
        Gate::authorize('delete', $topping);
        if ($topping->orderItemToppings()->exists()) {
            return response()->json(['message' => 'Topping sudah dipakai dalam pesanan; tandai habis.'], 422);
        }
        $topping->delete();

        return response()->json(['deleted' => true]);
    }

    private function save(Request $request, Topping $topping): Topping
    {
        $data = $request->validated();
        $data['price'] = (int) round((float) ($data['price'] ?? $topping->price));
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $data['image_data'] = $image->getContent();
            $data['image_mime'] = $image->getMimeType();
        }
        unset($data['image']);
        $topping->fill($data)->save();

        return $topping;
    }
}
