<?php

namespace App\Services\Delivery;

use App\Models\City;
use App\Models\Order;
use App\Contracts\DeliveryServiceInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OrioService implements DeliveryServiceInterface
{
    /**
     * Payment method IDs used by Orio.
     * 1 = COD (Cash on Delivery), 2 = CC (Credit Card / Prepaid)
     */
    const PAYMENT_METHOD_COD = 1;
    const PAYMENT_METHOD_CC  = 2;

    // ──────────────────────────────────────────────────────────────────────────
    // Interface implementation
    // ──────────────────────────────────────────────────────────────────────────

    public function insert(Order $order): array
    {
        $payload = [
            'acno'    => env('ORIO_ACNO'),
            'user_id' => (int) env('ORIO_API_USER_ID'),
            'orders'  => [$this->buildOrderPayload($order)],
        ];

        Log::channel('api_calls')->info('Orio Request', [
            'event'    => 'create',
            'order_id' => $order->id,
            'payload'  => $payload,
        ]);

        $response = $this->http()->post($this->url('order/bulk-create'), $payload);

        Log::channel('api_calls')->info('Orio Response', [
            'event'    => 'create',
            'order_id' => $order->id,
            'status'   => $response->status(),
            'body'     => $response->json(),
        ]);

        if (! $response->successful()) {
            return ['success' => false, 'tracking_code' => null, 'error' => 'HTTP ' . $response->status()];
        }

        // Response shape:
        // Success: {status:1, payload:[{status:"1", payload:{cn_number:"ORxxxx"}}]}
        // Failure: {status:0, payload:[{status:"0", message:"...", payload:{errors:[{property,message}]}}]}
        $data       = $response->json();
        $firstOrder = data_get($data, 'payload.0');

        if ((string) data_get($firstOrder, 'status') === '1') {
            // Orio returns the order ID as payload[0].payload.id
            $trackingCode = (string) data_get($firstOrder, 'payload.id');

            return ['success' => true, 'tracking_code' => $trackingCode, 'error' => null];
        }

        $errors = data_get($firstOrder, 'payload.errors', []);
        $msg    = count($errors)
            ? collect($errors)->map(fn($e) => data_get($e, 'property') . ': ' . data_get($e, 'message'))->implode(' | ')
            : (data_get($firstOrder, 'message') ?? data_get($data, 'message') ?? 'Order creation failed');

        return ['success' => false, 'tracking_code' => null, 'error' => $msg];
    }

    public function delete(string $trackingCode): array
    {
        // No cancel endpoint is documented for Orio.
        Log::channel('api_calls')->warning('Orio delete not implemented', [
            'tracking_code' => $trackingCode,
        ]);

        return ['success' => true, 'error' => null];
    }

    public function cities(): array
    {
        $response = $this->http()->post($this->url('cities'), [
            'acno'       => env('ORIO_ACNO'),
            'user_id'    => (int) env('ORIO_API_USER_ID'),
            'country_id' => 1,
        ]);

        $json = $response->json();

        // Response is a direct array of city objects: [{id, city_name}, ...]
        return is_array($json) ? $json : [];
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ──────────────────────────────────────────────────────────────────────────

    private function buildOrderPayload(Order $order): array
    {
        return [
            'consignee_name'       => $order->customer_name,
            'consignee_address'    => $order->customer_address,
            // 'consignee_email'      => $order->customer_email ?? '',
            'consignee_contact'    => $order->customer_phone,
            'destination_city_id'  => $this->resolveCityId($order->customer_city),
            'order_ref'            => 'ORD-' . $order->id,
            'platform_id'          => (int) env('ORIO_PLATFORM_ID', 7),
            'customer_platform_id' => (int) env('ORIO_CUSTOMER_PLATFORM_ID'),
            'payment_method_id'    => self::PAYMENT_METHOD_COD,
            'remarks'              => $order->agent_notes ?? '',
            'shipping_charges'     => $this->resolveShippingCharges($order) ?? 0,
            'line_items'           => $this->buildLineItems($order),
        ];
    }

    private function buildLineItems(Order $order): array
    {
        return $order->items->map(function ($item) {
            $name = '';

            if ($item->product_variant_id) {
                $variant = $item->product_variant;
                $name    = $variant->product->name . ' (' . $variant->variant_name . ')';
            } elseif ($item->product_id) {
                $name = $item->product->name;
            }

            return [
                'product_name' => $name,
                'quantity'     => (int) $item->quantity,
                'amount'       => (float) $item->price,
                'sku_code'          => $item->product->sku ?? '-',
            ];
        })->values()->toArray();
    }

    private function resolveCityId(string $cityName): ?int
    {
        return City::where('name', $cityName)->value('orio_city_id');
    }

    private function resolveShippingCharges(Order $order): ?float
    {
        $cost = City::where('name', $order->customer_city)->value('shipping_cost');
        return $cost ? (float) $cost : null;
    }

    private function http()
    {
        return Http::withToken(env('ORIO_AUTH_TOKEN'))->withHeaders([
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
        ]);
    }

    private function url(string $endpoint): string
    {
        return rtrim(env('ORIO_API_URL'), '/') . '/' . $endpoint;
    }
}
