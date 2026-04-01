<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Notifications\AssignmentNotification;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderStatusNotification;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send a notification about order status change.
     */
    public function notifyOrderStatusChange(Order $order, string $statusType, ?string $oldStatus, string $newStatus)
    {
        try {
            $notification = new OrderStatusNotification($order, $statusType, $oldStatus, $newStatus);
            
            // Determine which users should receive this notification
            $users = $this->getOrderRelatedUsers($order);
            
            foreach ($users as $user) {
                $notification->send($user);
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send order status notification: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send a notification about new order creation.
     */
    public function notifyNewOrder(Order $order)
    {
        try {
            $notification = new NewOrderNotification($order);
            
            // Get users who should be notified about new orders
            // This could be admins, managers, or other appropriate roles
            $users = User::role(['admin', 'manager'])->get();
            
            // Also notify the assigned agent if any
            if ($order->agent_id) {
                $users->push($order->agent);
            }
            
            foreach ($users as $user) {
                $notification->send($user);
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send new order notification: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send a notification about order assignment.
     */
    public function notifyAssignment(Order $order, string $assignmentType, ?User $assignedBy = null)
    {
        try {
            $notification = new AssignmentNotification($order, $assignmentType, $assignedBy);
            
            $user = null;
            
            // Determine who to notify based on assignment type
            if ($assignmentType === 'agent' && $order->agent_id) {
                $user = $order->agent;
            } elseif ($assignmentType === 'followup' && $order->followup_id) {
                $user = $order->followup;
            } elseif ($assignmentType === 'delivery' && $order->delivery_id) {
                $user = $order->delivery;
            }
            
            if ($user) {
                $notification->send($user);
                return true;
            }
            
            return false;
        } catch (\Exception $e) {
            Log::error('Failed to send assignment notification: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send a system notification to specific users or roles.
     */
    public function sendSystemNotification(string $title, string $message, array $data = [], string $severityType = 'info', $users = null)
    {
        try {
            $notification = new SystemNotification($title, $message, $data, $severityType);
            
            // If no specific users provided, send to all admins (only admin role, not manager)
            if (!$users) {
                $users = User::role(['admin'])->get();
            }
            
            $notification->broadcastToUsers($users);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send system notification: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get users related to an order who should receive notifications.
     */
    protected function getOrderRelatedUsers(Order $order)
    {
        $users = collect();
        
        // Add agent if assigned
        if ($order->agent_id) {
            $users->push($order->agent);
        }
        
        // Add followup if assigned
        if ($order->followup_id) {
            $users->push($order->followup);
        }
        
        // Add delivery if assigned
        if ($order->delivery_id) {
            $users->push($order->delivery);
        }
        
        // Add admins (only admin role, not manager)
        $adminUsers = User::role(['admin'])->get();
        $users = $users->merge($adminUsers);
        
        // Remove duplicates
        return $users->unique('id');
    }
    
    /**
     * Send a notification to admins when an order status changes from delivered/settled to something else.
     */
    public function notifyDeliveryStatusRegression(Order $order, string $oldStatus, string $newStatus)
    {
        try {
            // Get only admin users for this special notification
            $adminUsers = User::role(['admin'])->get();
            
            if ($adminUsers->isEmpty()) {
                // If no admins found, try to find user ID 1
                $user = User::find(1);
                if ($user) {
                    $adminUsers = collect([$user]);
                } else {
                    // No admins found, can't send notification
                    return false;
                }
            }
            
            $title = "⚠️ Order #{$order->id} Status Alert";
            $message = "This order was previously delivered or settled.";
            
            // Use system notification with warning severity
            $notification = new SystemNotification(
                $title, 
                $message, 
                [
                    'order' => [
                        'id' => $order->id,
                        'old_status' => $oldStatus,
                        'new_status' => $newStatus,
                    ],
                    'type' => 'delivery_regression'
                ],
                'warning'
            );
            
            $notification->broadcastToUsers($adminUsers);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send delivery status regression notification: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send reminder notification to followup user for a single order with due reminder
     *
     * @param User $followupUser
     * @param Order $order
     * @return bool
     */
    public function sendReminderNotification(User $followupUser, Order $order)
    {
        try {
            $title = "تذكير بطلب #{$order->id}";
            $message = "الطلب #{$order->id} يحتاج إلى متابعة. العميل: {$order->customer_name}";
            
            // Create system notification
            $notification = new SystemNotification(
                $title,
                $message,
                [
                    'order' => [
                        'id' => $order->id,
                        'customer_name' => $order->customer_name,
                        'customer_phone' => $order->customer_phone,
                        'reminder_at' => $order->reminder_at,
                        'followup_status' => $order->followup_status,
                    ],
                    'type' => 'order_reminder'
                ],
                'warning'
            );
            
            // Send notification to the followup user
            $notification->send($followupUser);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send reminder notification for order #' . $order->id . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send notification to followup user for reconfirmed order not delivered within 48 hours
     *
     * @param User $followupUser
     * @param Order $order
     * @return bool
     */
    public function sendReconfirmedOrderNotification(User $followupUser, Order $order)
    {
        try {
            $hoursSinceReconfirmed = now()->diffInHours($order->reconfirmed_at);
            
            $title = "⚠️ طلب مؤكد لم يتم توصيله";
            $message = "الطلب #{$order->id} تم تأكيده منذ {$hoursSinceReconfirmed} ساعة ولم يتم توصيله بعد. العميل: {$order->customer_name}";
            
            // Create system notification
            $notification = new SystemNotification(
                $title,
                $message,
                [
                    'order' => [
                        'id' => $order->id,
                        'customer_name' => $order->customer_name,
                        'customer_phone' => $order->customer_phone,
                        'reconfirmed_at' => $order->reconfirmed_at,
                        'delivery_status' => $order->delivery_status,
                        'hours_since_reconfirmed' => $hoursSinceReconfirmed,
                    ],
                    'type' => 'reconfirmed_order_alert'
                ],
                'error'
            );
            
            // Send notification to the followup user
            $notification->send($followupUser);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send reconfirmed order notification for order #' . $order->id . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send notification to admins for reconfirmed order not delivered within 48 hours
     *
     * @param Order $order
     * @return bool
     */
    public function sendReconfirmedOrderAdminNotification(Order $order)
    {
        try {
            $hoursSinceReconfirmed = now()->diffInHours($order->reconfirmed_at);
            
            $title = "🚨 طلب مؤكد لم يتم توصيله - يتطلب اهتمام";
            $message = "الطلب #{$order->id} تم تأكيده منذ {$hoursSinceReconfirmed} ساعة ولم يتم توصيله بعد. العميل: {$order->customer_name}";
            
            // Get admin users
            $adminUsers = User::role(['admin'])->get();
            
            if ($adminUsers->isEmpty()) {
                // If no admins found, try to find user ID 1
                $user = User::find(1);
                if ($user) {
                    $adminUsers = collect([$user]);
                } else {
                    return false;
                }
            }
            
            // Create system notification
            $notification = new SystemNotification(
                $title,
                $message,
                [
                    'order' => [
                        'id' => $order->id,
                        'customer_name' => $order->customer_name,
                        'customer_phone' => $order->customer_phone,
                        'reconfirmed_at' => $order->reconfirmed_at,
                        'delivery_status' => $order->delivery_status,
                        'hours_since_reconfirmed' => $hoursSinceReconfirmed,
                        'followup_user' => $order->followup ? $order->followup->name : 'غير محدد',
                    ],
                    'type' => 'reconfirmed_order_admin_alert'
                ],
                'error'
            );
            
            // Send notification to all admin users
            $notification->broadcastToUsers($adminUsers);
            
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send reconfirmed order admin notification for order #' . $order->id . ': ' . $e->getMessage());
            return false;
        }
    }
} 