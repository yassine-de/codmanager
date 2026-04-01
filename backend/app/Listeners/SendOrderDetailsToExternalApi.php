<?php

namespace App\Listeners;

use App\Models\Order;
use App\Events\OrderUpdated;
use App\Services\DeliveryManager;
use App\Contracts\DeliveryServiceInterface;
use Illuminate\Support\Facades\Log;

class SendOrderDetailsToExternalApi
{
    public function __construct() {}

    public function handle(OrderUpdated &$event): void
    {
        $order = $event->order;
        $order->load('items');

        $oldDeliveryId = $order->getOriginal('delivery_id');
        $newDeliveryId = $order->getAttribute('delivery_id');

        try {
            if ($newDeliveryId != $oldDeliveryId || $order->wasRecentlyCreated) {
                $newProvider = DeliveryManager::resolveProvider($newDeliveryId);
                $oldProvider = DeliveryManager::resolveProvider($oldDeliveryId);

                if ($newProvider) {
                    $this->handleInsert($order, $newProvider);
                } elseif ($oldProvider && ! $newProvider) {
                    $this->handleDelete($order, $oldProvider);
                }
            }
        } catch (\Throwable $e) {
            throw new \Exception($e->getMessage(), $e->getCode(), $e);
        }
    }

    private function handleInsert(Order &$order, DeliveryServiceInterface $provider): void
    {
        $result = $provider->insert($order);

        Log::channel('api_calls')->info('Delivery insert', [
            'order_id' => $order->id,
            'provider' => get_class($provider),
            'result'   => $result,
        ]);

        if ($result['success']) {
            $order->courier_tracking_code = $result['tracking_code'];
        } else {
            $order->courier_tracking_code = null;
            $order->delivery_id           = null;

            throw new \Exception($result['error'] ?? 'Delivery insert failed', 500);
        }
    }

    private function handleDelete(Order &$order, DeliveryServiceInterface $provider): void
    {
        $result = $provider->delete($order->courier_tracking_code ?? '');

        Log::channel('api_calls')->info('Delivery delete', [
            'order_id'             => $order->id,
            'provider'             => get_class($provider),
            'courier_tracking_code' => $order->courier_tracking_code,
            'result'               => $result,
        ]);

        if ($result['success']) {
            $order->courier_tracking_code = null;
        } else {
            throw new \Exception($result['error'] ?? 'Delivery delete failed', 500);
        }
    }
}
