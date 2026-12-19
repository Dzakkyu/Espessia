<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    public function createTransaction(Order $order): ?array
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return null;
        }

        $items = $order->items()->with('product', 'toppings.topping')->get()->map(function ($item): array {
            $name = $item->product?->flavor_name ?? 'Produk';

            return [
                'id' => (string) $item->product_id,
                'price' => (int) $item->unit_base_price,
                'quantity' => (int) $item->quantity,
                'name' => $name,
            ];
        })->all();

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post(config('services.midtrans.snap_url'), [
                'transaction_details' => [
                    'order_id' => $order->order_code,
                    'gross_amount' => (int) $order->total_amount,
                ],
                'customer_details' => [
                    'first_name' => $order->customer_name,
                    'phone' => $order->customer_phone,
                ],
                'item_details' => $items,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Midtrans transaction creation failed.');
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'provider' => 'midtrans',
            'provider_reference' => $order->order_code,
            'status' => 'pending',
            'gross_amount' => $order->total_amount,
            'payload' => $response->json(),
        ]);

        return [
            'payment' => $payment,
            'transaction' => $response->json(),
        ];
    }

    public function isValidSignature(array $payload): bool
    {
        $signature = hash(
            'sha512',
            ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').config('services.midtrans.server_key')
        );

        return hash_equals($signature, (string) ($payload['signature_key'] ?? ''));
    }
}
