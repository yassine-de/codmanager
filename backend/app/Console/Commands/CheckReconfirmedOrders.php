<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Services\NotificationService;
use App\Enums\OrderDeliveryEnum;

class CheckReconfirmedOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-reconfirmed-orders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for reconfirmed orders not delivered within 48 hours and send notifications';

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
        $this->info('Starting reconfirmed orders check...');
        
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
            // Get reconfirmed orders not delivered within 48 hours
            $reconfirmedOrders = $this->orderRepository->getReconfirmedOrdersNotDelivered();
            
            if ($reconfirmedOrders->isEmpty()) {
                $this->info('No reconfirmed orders found that need attention.');
                return 0;
            }
            
            $totalOrders = 0;
            $totalNotifications = 0;
            $failedNotifications = 0;
            $successfulOrderIds = []; // Track successful notifications
            
            $this->info('Found ' . $reconfirmedOrders->count() . ' reconfirmed orders not delivered within 48 hours.');
            
            foreach ($reconfirmedOrders as $order) {
                $orderSuccessCount = 0; // Track successful notifications for this order
                
                $this->line("  → Processing Order #{$order->id} - Reconfirmed: {$order->reconfirmed_at->format('Y-m-d H:i:s')}");
                
                // Set reminder_at to mark that we're processing this order
                $order->update(['reminder_at' => now()]);
                
                // Send notification to followup user if assigned
                if ($order->followup_id && $order->followup) {
                    $success = $this->notificationService->sendReconfirmedOrderNotification($order->followup, $order);
                    
                    if ($success) {
                        $totalNotifications++;
                        $orderSuccessCount++;
                        $this->info("    ✅ Sent notification to followup user: {$order->followup->name}");
                    } else {
                        $failedNotifications++;
                        $this->error("    ❌ Failed to send notification to followup user: {$order->followup->name}");
                    }
                } else {
                    $this->warn("    ⚠️  No followup user assigned to Order #{$order->id}");
                }
                
                // Also send notification to admins
                $adminSuccess = $this->notificationService->sendReconfirmedOrderAdminNotification($order);
                
                if ($adminSuccess) {
                    $totalNotifications++;
                    $orderSuccessCount++;
                    $this->info("    ✅ Sent admin notification for Order #{$order->id}");
                } else {
                    $failedNotifications++;
                    $this->error("    ❌ Failed to send admin notification for Order #{$order->id}");
                }
                
                // If at least one notification was successful, mark order as processed
                if ($orderSuccessCount > 0) {
                    $successfulOrderIds[] = $order->id;
                }
                
                $totalOrders++;
            }
            
            // Mark successful notifications as sent to prevent duplicates
            if (!empty($successfulOrderIds)) {
                $this->orderRepository->markRemindersAsSent($successfulOrderIds);
                $this->info("✅ Marked " . count($successfulOrderIds) . " orders as processed to prevent duplicates");
            }
            
            $this->newLine();
            $this->info("=== SUMMARY ===");
            $this->info("Total reconfirmed orders processed: {$totalOrders}");
            $this->info("Total notifications sent: {$totalNotifications}");
            $this->info("Failed notifications: {$failedNotifications}");
            $this->info("Orders marked as processed: " . count($successfulOrderIds));
            
            if ($failedNotifications > 0) {
                $this->warn("⚠️  {$failedNotifications} notification(s) failed to send.");
            } else {
                $this->info("✅ All notifications sent successfully.");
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