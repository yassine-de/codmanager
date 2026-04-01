<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Services\NotificationService;

class SendOrderReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-order-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminders for orders with due reminders to followup users';

    /**
     * The order repository instance.
     *
     * @var OrderRepositoryInterface
     */
    protected $orderRepository;

    /**
     * The notification service instance.
     *
     * @var NotificationService
     */
    protected $notificationService;

    /**
     * Create a new command instance.
     *
     * @param OrderRepositoryInterface $orderRepository
     * @param NotificationService $notificationService
     */
    public function __construct(OrderRepositoryInterface $orderRepository, NotificationService $notificationService)
    {
        parent::__construct();
        $this->orderRepository = $orderRepository;
        $this->notificationService = $notificationService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting order reminder check...');
        
        // Get system user ID from environment
        $systemUserId = env('SYSTEM_USER_ID');
        
        if (!$systemUserId) {
            $this->error('SYSTEM_USER_ID not found in environment variables. Please add SYSTEM_USER_ID to your .env file.');
            return 1;
        }
        
        // Authenticate as system user
        try {
            Auth::loginUsingId($systemUserId);
            $this->info("Authenticated as system user (ID: {$systemUserId})");
        } catch (\Exception $e) {
            $this->error("Failed to authenticate as system user (ID: {$systemUserId}): " . $e->getMessage());
            return 1;
        }
        
        try {
            // Clear reminders for delivered orders first
            $clearedReminders = $this->orderRepository->clearRemindersForDeliveredOrders();
            
            if ($clearedReminders > 0) {
                $this->info("Cleared {$clearedReminders} reminder(s) for delivered orders.");
            }
            
            // Get orders with due reminders grouped by followup_id
            $reminderGroups = $this->orderRepository->getOrdersWithDueReminders();
            
            if (empty($reminderGroups)) {
                $this->info('No orders with due reminders found.');
                return 0;
            }
            
            $totalOrders = 0;
            $totalNotifications = 0;
            $failedNotifications = 0;
            
            $this->info('Found ' . count($reminderGroups) . ' followup users with due reminders.');
            
            foreach ($reminderGroups as $followupId => $orders) {
                $followupUser = $orders->first()->followup;
                
                if (!$followupUser) {
                    $this->warn("  → Followup user (ID: {$followupId}) not found, skipping orders.");
                    continue;
                }
                
                $this->line("  → Processing followup user: {$followupUser->name} (ID: {$followupId})");
                $this->line("    Orders to remind: " . $orders->count());
                
                $successfulOrders = [];
                $failedOrders = [];
                
                // Send individual reminder notification for each order
                foreach ($orders as $order) {
                    $success = $this->notificationService->sendReminderNotification($followupUser, $order);
                    
                    if ($success) {
                        $successfulOrders[] = $order->id;
                        $totalNotifications++;
                    } else {
                        $failedOrders[] = $order->id;
                        $failedNotifications++;
                    }
                }
                
                // Update reminder_sent_at for successful notifications
                if (!empty($successfulOrders)) {
                    $this->orderRepository->markRemindersAsSent($successfulOrders);
                    $this->info("    ✅ Sent reminder notifications for " . count($successfulOrders) . " orders");
                }
                
                if (!empty($failedOrders)) {
                    $this->error("    ❌ Failed to send reminder notifications for " . count($failedOrders) . " orders");
                }
                
                $totalOrders += $orders->count();
            }
            
            $this->newLine();
            $this->info("=== SUMMARY ===");
            $this->info("Total followup users processed: " . count($reminderGroups));
            $this->info("Total orders processed: {$totalOrders}");
            $this->info("Successful notifications: {$totalNotifications}");
            $this->info("Failed notifications: {$failedNotifications}");
            
            if ($failedNotifications > 0) {
                $this->warn("⚠️  {$failedNotifications} notification(s) failed to send.");
            } else {
                $this->info("✅ All reminder notifications sent successfully.");
            }
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("Error during command execution: " . $e->getMessage());
            return 1;
        } finally {
            // Always logout the system user
            Auth::logout();
            $this->info('Logged out system user');
        }
    }
} 