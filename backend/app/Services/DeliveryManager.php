<?php

namespace App\Services;

use App\Contracts\DeliveryServiceInterface;

class DeliveryManager
{
    /**
     * Resolve the delivery provider for the given system user ID.
     *
     * The mapping is defined in config/delivery.php under 'providers'.
     * To add a new delivery company:
     *   1. Create a class implementing DeliveryServiceInterface in app/Services/Delivery/
     *   2. Add YOURCOMPANY_DELIVERY_USER_ID to .env
     *   3. Register the mapping in config/delivery.php
     */
    public static function resolveProvider(int|string|null $deliveryUserId): ?DeliveryServiceInterface
    {
        if ($deliveryUserId === null) {
            return null;
        }

        $providers = config('delivery.providers', []);
        $class = $providers[(string) $deliveryUserId] ?? null;

        if (! $class || ! class_exists($class)) {
            return null;
        }

        return new $class();
    }

    /**
     * Check whether the given user ID is a registered delivery provider.
     */
    public static function isProvider(int|string|null $userId): bool
    {
        if ($userId === null) {
            return false;
        }

        $providers = config('delivery.providers', []);
        return isset($providers[(string) $userId]);
    }
}
