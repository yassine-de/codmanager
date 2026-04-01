<?php

namespace App\Repositories\Eloquent;

use App\Models\Order;
use App\Models\OrderItem;
use App\Events\OrderUpdated;
use App\Enums\OrderDeliveryEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Enums\OrderConfirmationEnum;
use App\Repositories\Contracts\OrderRepositoryInterface;

class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    public function __construct(Order $model)
    {
        parent::__construct($model);
    }


    public function create(array $data, array $items = [])
    {

        try {
            DB::beginTransaction();

            $order = parent::create($data);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => data_get($item, 'product_id'),
                    'product_variant_id' => data_get($item, 'product_variant_id'),
                    'price' => data_get($item, 'price', 0),
                    'quantity' => (int) data_get($item, 'quantity', 0),
                ]);
            }

            $order->save();
            event(new OrderUpdated($order));


            DB::commit();

            return $order;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error($e->getTraceAsString());
            throw new \Exception( $e->getMessage(), $e->getCode(), $e);
            // throw new \Exception('Order creation failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    public function insertMany(array $orders)
    {
        $result = [];
        foreach ($orders as $o) {
            $result[] = $this->create($o, $o['items']);
        }

        return $result;
    }

    public function update($id, array $data)
{
    try {
        DB::beginTransaction();

        $old_items = OrderItem::where('order_id', $id)->get();
        $new_items = data_get($data, 'items', []);

        // Only process items if the new_items array is not empty
        if (!empty($new_items)) {
            // Create arrays to hold item IDs
            $old_item_ids = $old_items->pluck('id')->toArray();
            $new_item_ids = collect($new_items)->pluck('id')->toArray();

            // Detect deleted items
            $deleted_item_ids = array_diff($old_item_ids, $new_item_ids);

            // Delete the removed items
            foreach ($deleted_item_ids as $deleted_item_id) {
                OrderItem::where([
                    'order_id' => $id,
                    'id' => $deleted_item_id
                ])->first()?->delete();
            }

            // Loop through the new items
            foreach ($new_items as $item) {
                if (isset($item['is_new']) && $item['is_new'] === true) {
                    // Handle new items
                    OrderItem::create([
                        ...$item,
                        'order_id' => $id
                    ]);
                } else {
                    // Update existing items
                    OrderItem::where([
                        'order_id' => $id,
                        'id' => $item['id']
                    ])->first()?->update([
                        'product_variant_id' => data_get($item, 'product_variant_id'),
                        'product_id' => data_get($item, 'product_id'),
                        'price' => (float) data_get($item, 'price'),
                        'quantity' => (int) data_get($item, 'quantity'),
                    ]);
                }
            }
        }

        // Update the order
        $order = parent::update($id, $data);

        // Reset the items relationship to reflect the changes
        $order->unsetRelation('items');
        $order->load('items');

        // Commit the transaction
        // throw new \Exception('Order updating failed: xx');
        DB::commit();

        return $order;
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error($e->getTraceAsString());
        throw new \Exception($e->getMessage(), $e->getCode(), $e);
    }
}



    public function paginate($perPage = 10, array $options = [])
    {
        return $this->model
            ->orderBy(data_get($options, 'order_by', 'id'), data_get($options, 'order_direction', 'desc'))
            ->paginate($perPage);
    }


    public function getOrderStatusForAgent($agentId) {
        $result = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', 'oi.order_id')
            ->where('o.agent_id', $agentId)
            ->whereNull('oi.deleted_at')
            ->whereNull('o.deleted_at')
            ->select(
                'o.agent_status',
                'o.delivery_status',
                DB::raw('SUM(oi.price) as total'),
                DB::raw('COUNT(DISTINCT o.id) as total_orders'),
            )
            ->groupBy('o.agent_status', 'o.delivery_status')
            ->get();

        return $result;
    }


    public function getProductsConfirmationByAgent($agentId) {
    
        $result = DB::table('order_items as oi')
        ->join('orders as o', 'o.id', 'oi.order_id')
        ->join('products as p', 'p.id', 'oi.product_id')
        ->where('o.agent_id', $agentId)
        ->select(
                'p.name',
                'p.id',
                'o.agent_status',
                DB::raw('COUNT(DISTINCT oi.order_id) as total_orders')
        )
        ->groupBy('p.name', 'p.id', 'o.agent_status')
        ->get();

        return $result;
    }

    public function getProductsReconfirmationByFollowup($followupId) {
    
        $result = DB::table('order_items as oi')
        ->join('orders as o', 'o.id', 'oi.order_id')
        ->join('products as p', 'p.id', 'oi.product_id')
        ->where('o.followup_id', $followupId)
        ->select(
                'p.name',
                'p.id',
                'o.followup_status',
                DB::raw('COUNT(DISTINCT oi.order_id) as total_orders')
        )
        ->groupBy('p.name', 'p.id', 'o.followup_status')
        ->get();

        return $result;
    }

    /**
     * Check orders dropped 3+ days ago and mark with penalty if calls < 9
     *
     * @param \Carbon\Carbon $fourDaysAgo
     * @param \Carbon\Carbon $now
     * @return array
     */
    public function checkCallCounterAndMarkPenalties($fourDaysAgo, $now)
    {
        // Get orders dropped 3+ days ago that haven't been penalized yet
        $droppedOrders = $this->model
            ->whereNotNull('dropped_at')
            ->where('dropped_at', '<', $fourDaysAgo)  // Changed from >= to <
            ->where('has_penalty', false)
            ->where('agent_status', OrderConfirmationEnum::NO_ANSWER->value)
            ->get();

        $penalizedCount = 0;
        $processedCount = 0;
        $penalizedOrders = [];

        foreach ($droppedOrders as $order) {
            $processedCount++;
            
            // Check if calls are less than 9
            if ($order->calls < 9) {
                $order->update(['has_penalty' => true]);
                $penalizedCount++;
                $penalizedOrders[] = [
                    'id' => $order->id,
                    'calls' => $order->calls,
                    'dropped_at' => $order->dropped_at,
                    'agent_id' => $order->agent_id
                ];
            }
        }

        return [
            'total_processed' => $processedCount,
            'penalized_count' => $penalizedCount,
            'sufficient_calls_count' => $processedCount - $penalizedCount,
            'penalized_orders' => $penalizedOrders,
            'all_orders' => $droppedOrders
        ];
    }

    /**
     * Get orders with due reminders grouped by followup_id
     *
     * @return \Illuminate\Support\Collection
     */
    public function getOrdersWithDueReminders()
    {
        $orders = $this->model
            ->whereNotNull('reminder_at')
            ->where('reminder_at', '<=', now())
            ->whereNull('reminder_sent_at')
            ->whereNotNull('followup_id')
            ->whereNotIn('delivery_status', [
                OrderDeliveryEnum::DELIVERED->value,
                OrderDeliveryEnum::SETTLED->value
            ])
            ->with('followup')
            ->get();

        // Group orders by followup_id
        return $orders->groupBy('followup_id');
    }

    /**
     * Mark reminders as sent for the given order IDs
     *
     * @param array $orderIds
     * @return int
     */
    public function markRemindersAsSent(array $orderIds)
    {
        return $this->model
            ->whereIn('id', $orderIds)
            ->update(['reminder_sent_at' => now()]);
    }

    /**
     * Clear reminders for delivered orders by setting reminder_at to null
     *
     * @return int
     */
    public function clearRemindersForDeliveredOrders()
    {
        return $this->model
            ->whereNotNull('reminder_at')
            ->whereIn('delivery_status', [
                OrderDeliveryEnum::DELIVERED->value,
                OrderDeliveryEnum::SETTLED->value
            ])
            ->update(['reminder_at' => null]);
    }

    /**
     * Get reconfirmed orders that haven't been delivered within 48 hours and don't have reminders set
     *
     * @return \Illuminate\Support\Collection
     */
    public function getReconfirmedOrdersNotDelivered()
    {
        $fortyEightHoursAgo = now()->subHours(48);
        
        return $this->model
            ->whereNotNull('reconfirmed_at')
            ->where('reconfirmed_at', '<=', $fortyEightHoursAgo)
            ->whereNull('reminder_at') // No reminder set
            ->whereNull('reminder_sent_at') // No reminder sent
            ->whereNull('return_reason') // No reminder set
            ->whereNotIn('delivery_status', [
                OrderDeliveryEnum::DELIVERED->value,
                OrderDeliveryEnum::SETTLED->value
            ])
            ->with('followup')
            ->get();
    }
}
