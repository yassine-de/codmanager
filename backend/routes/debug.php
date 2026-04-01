<?php

use Carbon\Carbon;
use App\Models\City;
use App\Models\User;
use App\Events\TestEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Services\Analytics\KPIsAnalyticsService;
use App\Models\OrderItem;
use App\Models\Order;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return ['Laravel' => app()->version()];
});

Route::get('/count-items', function () {
    try {
        // Count soft-deleted order items where item's deleted_at equals parent order's return_reason_read_at
        $deletedItems = OrderItem::withTrashed()
            ->whereNotNull('deleted_at')
            ->with(['order' => function($query) {
                $query->whereNotNull('return_reason_read_at');
            }])
            ->whereHas('order', function($query) {
                $query->whereNotNull('return_reason_read_at');
            })
            ->get()
            ->filter(function($item) {
                return $item->order && $item->deleted_at->equalTo($item->order->return_reason_read_at);
            });
        
        $itemCount = $deletedItems->count();
        $orderCount = $deletedItems->pluck('order_id')->unique()->count();
        
        return response()->json([
            'deleted_items_count' => $itemCount,
            'affected_orders_count' => $orderCount,
            'deleted_items' => $deletedItems->map(function($item) {
                return [
                    'item_id' => $item->id,
                    'order_id' => $item->order_id,
                    'order_customer_name' => $item->order ? $item->order->customer_name : 'N/A',
                    'item_deleted_at' => $item->deleted_at,
                    'order_return_reason_read_at' => $item->order ? $item->order->return_reason_read_at : null,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $item->quantity,
                    'price' => $item->price
                ];
            })
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to count items: ' . $e->getMessage(),
            'deleted_items_count' => 0,
            'affected_orders_count' => 0,
            'deleted_items' => []
        ], 500);
    }
});

Route::get('/restore-items', function () {
    try {
        // Restore soft-deleted order items where item's deleted_at equals parent order's return_reason_read_at
        $deletedItems = OrderItem::withTrashed()
            ->whereNotNull('deleted_at')
            ->with(['order' => function($query) {
                $query->whereNotNull('return_reason_read_at');
            }])
            ->whereHas('order', function($query) {
                $query->whereNotNull('return_reason_read_at');
            })
            ->get()
            ->filter(function($item) {
                return $item->order && $item->deleted_at->equalTo($item->order->return_reason_read_at);
            });
        
        $restoredCount = 0;
        $restoredItems = [];
        $errors = [];
        
        foreach ($deletedItems as $item) {
            try {
                // Store item details before restoration
                $itemDetails = [
                    'item_id' => $item->id,
                    'order_id' => $item->order_id,
                    'order_customer_name' => $item->order ? $item->order->customer_name : 'N/A',
                    'item_deleted_at' => $item->deleted_at,
                    'order_return_reason_read_at' => $item->order ? $item->order->return_reason_read_at : null,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'quantity' => $item->quantity,
                    'price' => $item->price
                ];
                
                $item->restore();
                $restoredCount++;
                $restoredItems[] = $itemDetails;
                
            } catch (\Exception $e) {
                $errors[] = [
                    'item_id' => $item->id,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return response()->json([
            'restored_items_count' => $restoredCount,
            'restored_items' => $restoredItems,
            'errors' => $errors,
            'message' => "Successfully restored {$restoredCount} order items" . (count($errors) > 0 ? " with " . count($errors) . " errors" : "")
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to restore items: ' . $e->getMessage(),
            'restored_items_count' => 0,
            'restored_items' => [],
            'errors' => []
        ], 500);
    }
});
