<?php

namespace App\Http\Controllers;

use App\Models\Topping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ToppingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Topping::all());
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->save($request, new Topping), 201);
    }

    public function show(Topping $topping): JsonResponse
    {
        return response()->json($topping);
    }

    public function update(Request $request, Topping $topping): JsonResponse
    {
        return response()->json($this->save($request, $topping));
    }

    public function destroy(Topping $topping): JsonResponse
    {
        if ($topping->orderItemToppings()->exists()) {
            return response()->json(['message' => 'Topping sudah dipakai dalam pesanan; tandai habis.'], 422);
        }
        if ($topping->image_url) {
            Storage::disk('public')->delete($topping->image_url);
        }
        $topping->delete();

        return response()->json(['deleted' => true]);
    }

    private function save(Request $request, Topping $topping): Topping
    {
        $data = $request->validate(['topping_name' => ['required', 'string', 'max:100'], 'category' => ['required', Rule::in(['topping', 'sauce', 'side'])], 'price' => ['required', 'numeric', 'min:0'], 'color_hex' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'is_available' => ['sometimes', 'boolean'], 'image' => ['nullable', 'image', 'max:4096']]);
        $data['price'] = (int) round((float) $data['price']);
        if ($request->hasFile('image')) {
            if ($topping->image_url) {
                Storage::disk('public')->delete($topping->image_url);
            }
            $data['image_url'] = $request->file('image')->store('toppings', 'public');
        }
        unset($data['image']);
        $topping->fill($data)->save();

        return $topping;
    }
}
