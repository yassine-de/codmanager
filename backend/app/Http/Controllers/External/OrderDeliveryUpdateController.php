<?php

namespace App\Http\Controllers\External;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Repositories\Contracts\OrderRepositoryInterface;

class OrderDeliveryUpdateController extends Controller
{

    protected $repository;

    public function __construct(OrderRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }


    /**
     * Receive a delivery status webhook from any courier company.
     *
     * Expected payload:
     *   to_status_code  - numeric code mapped in config/status.php
     *   order_code      - the courier tracking code stored on the order
     *   return_reason   - optional reason text if the order is returned
     */
    public function __invoke(Request $request)
    {
        try {
            $options      = config('status.delivery.options');
            $toStatusCode = $request->to_status_code;
            $orderCode    = $request->order_code;
            $returnReason = $request->return_reason;

            if (! isset($options[$toStatusCode])) {
                return response()->json([
                    'message'     => 'Status code is not valid.',
                    'status_code' => $toStatusCode,
                ], 422);
            }

            $order = $this->repository->query()
                ->where('courier_tracking_code', $orderCode)
                ->first();

            if (! $order) {
                return response()->json([
                    'message'    => 'Order not found.',
                    'order_code' => $orderCode,
                ], 404);
            }

            $newStatus = $options[$toStatusCode];
            $oldStatus = $order->delivery_status;

            $order->update([
                'return_reason'   => $returnReason,
                'delivery_status' => $newStatus,
            ]);

            return response()->json([
                'message'    => 'Order updated successfully.',
                'order_code' => $orderCode,
                'new_status' => $newStatus,
                'old_status' => $oldStatus,
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], 500);
        }
    }
}
