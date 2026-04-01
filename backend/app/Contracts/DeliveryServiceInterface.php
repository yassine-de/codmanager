<?php

namespace App\Contracts;

use App\Models\Order;

interface DeliveryServiceInterface
{
    /**
     * Send order to the delivery company.
     *
     * @return array{success: bool, tracking_code: ?string, error: ?string}
     */
    public function insert(Order $order): array;

    /**
     * Cancel/delete order from the delivery company.
     *
     * @return array{success: bool, error: ?string}
     */
    public function delete(string $trackingCode): array;

    /**
     * Fetch available cities from the delivery company.
     */
    public function cities(): array;
}
