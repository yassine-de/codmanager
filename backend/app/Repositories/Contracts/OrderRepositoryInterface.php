<?php

namespace App\Repositories\Contracts;

interface OrderRepositoryInterface extends BaseRepositoryInterface
{
    public function insertMany(array $orders);
    public function getOrderStatusForAgent($agentId);
    public function getProductsConfirmationByAgent($agentId);
    public function getProductsReconfirmationByFollowup($followupId);
    public function checkCallCounterAndMarkPenalties($threeDaysAgo, $now);
    public function getOrdersWithDueReminders();
    public function markRemindersAsSent(array $orderIds);
    public function getReconfirmedOrdersNotDelivered();
    public function clearRemindersForDeliveredOrders();
}
