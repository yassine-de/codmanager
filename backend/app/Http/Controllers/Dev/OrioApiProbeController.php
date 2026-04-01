<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

/**
 * Probe controller — hits Orio API endpoints and returns raw responses.
 * Used to inspect actual response shapes so OrioService can be tuned.
 *
 * Routes (registered in web.php under /orio-probe/...):
 *   GET  /orio-probe/cities           — calls POST /api/v2/cities
 *   GET  /orio-probe/platform         — calls POST /api/v2/platform/details
 *   GET  /orio-probe/products         — calls POST /api/v2/product/items
 *   GET  /orio-probe/create-order     — calls POST /api/v2/order/bulk-create
 *
 * REMOVE THIS FILE (and its routes) before going to production.
 */
class OrioApiProbeController extends Controller
{
    private function http()
    {
        return Http::withToken(env('ORIO_AUTH_TOKEN'))->withHeaders([
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
        ]);
    }

    private function v2Url(string $endpoint): string
    {
        return rtrim(env('ORIO_API_URL'), '/') . '/' . $endpoint;
    }

    private function base(): array
    {
        return [
            'acno'    => env('ORIO_ACNO'),
            'user_id' => (int) env('ORIO_API_USER_ID'),
        ];
    }

    // ──────────────────────────────────────────────────────────────────────────

    public function cities()
    {
        $payload  = array_merge($this->base(), ['country_id' => 1]);
        $response = $this->http()->post($this->v2Url('cities'), $payload);

        return response()->json([
            'endpoint'        => $this->v2Url('cities'),
            'request_payload' => $payload,
            'http_status'     => $response->status(),
            'raw_response'    => $response->json(),
        ]);
    }

    public function platform()
    {
        $payload  = $this->base();
        $response = $this->http()->post($this->v2Url('platform/details'), $payload);

        return response()->json([
            'endpoint'        => $this->v2Url('platform/details'),
            'request_payload' => $payload,
            'http_status'     => $response->status(),
            'raw_response'    => $response->json(),
        ]);
    }

    public function products()
    {
        $payload  = array_merge($this->base(), ['country_id' => 1]);
        $response = $this->http()->post($this->v2Url('product/items'), $payload);

        return response()->json([
            'endpoint'        => $this->v2Url('product/items'),
            'request_payload' => $payload,
            'http_status'     => $response->status(),
            'raw_response'    => $response->json(),
        ]);
    }

    /**
     * Tries platform/details without a user_id to see if the token alone authenticates.
     * Also tries with user_id derived from the account number (e.g. OR-04820 → 4820).
     */
    public function discover()
    {
        $attempts = [];

        foreach ([0, 4820, 820] as $userId) {
            $payload  = ['acno' => env('ORIO_ACNO'), 'user_id' => $userId];
            $response = $this->http()->post($this->v2Url('platform/details'), $payload);
            $attempts[] = [
                'user_id_tried' => $userId,
                'http_status'   => $response->status(),
                'raw_response'  => $response->json(),
            ];

            // Stop if we get a successful response
            if ($response->successful() && data_get($response->json(), 'status') == 1) {
                break;
            }
        }

        return response()->json(['endpoint' => $this->v2Url('platform/details'), 'attempts' => $attempts]);
    }

    /**
     * Sends one dummy order via POST /api/v2/order/bulk-create.
     * Uses a clearly fake order_ref (PROBE-TEST-...) so it's easy to identify and cancel.
     */
    public function createOrder()
    {
        $url = $this->v2Url('order/bulk-create');

        $payload = [
            'acno'    => env('ORIO_ACNO'),
            'user_id' => (int) env('ORIO_API_USER_ID'),
            'orders'  => [
                [
                    'consignee_name'       => 'Test Consignee',
                    'consignee_address'    => '456 Test Avenue, Karachi',
                    'consignee_email'      => 'probe@test.com',
                    'consignee_contact'    => '03001234567',
                    'destination_city_id'  => 12,
                    'order_ref'            => 'PROBE-TEST-' . time(),
                    'platform_id'          => (int) env('ORIO_PLATFORM_ID', 7),
                    'customer_platform_id' => (int) env('ORIO_CUSTOMER_PLATFORM_ID'),
                    'payment_method_id'    => 1,
                    'remarks'              => 'THIS IS A PROBE TEST ORDER — PLEASE IGNORE / CANCEL',
                    'shipping_charges'     => 120,
                    'line_items'           => [
                        [
                            'product_name' => 'Test Product',
                            'quantity'     => 1,
                            'amount'       => 100,
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->http()->post($url, $payload);

        return response()->json([
            'endpoint'        => $url,
            'request_payload' => $payload,
            'http_status'     => $response->status(),
            'raw_response'    => $response->json(),
        ]);
    }
}
