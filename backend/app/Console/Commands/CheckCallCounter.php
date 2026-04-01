<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use App\Services\NotificationService;
use App\Repositories\Contracts\OrderRepositoryInterface;

class CheckCallCounter extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check-call-counter';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check orders dropped in the previous 4 days and mark with penalty if calls < 9';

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
        $this->info('Starting call counter check for dropped orders...');
        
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
        
        // Calculate the date range (orders dropped 4+ days ago)
        $fourDaysAgo = Carbon::now()->subDays(4)->startOfDay();
        $now = Carbon::now()->endOfDay();
        
        $this->info("Checking orders dropped 4+ days ago (before: {$fourDaysAgo->format('Y-m-d H:i:s')})");
        
        try {
            // Use repository to check call counter and mark penalties
            $result = $this->orderRepository->checkCallCounterAndMarkPenalties($fourDaysAgo, $now);
            
            $this->info("Found {$result['total_processed']} orders dropped in the last 4 days");
            
            if ($result['total_processed'] === 0) {
                $this->info('No orders to process.');
                return 0;
            }
            
            // Display details for each processed order
            foreach ($result['all_orders'] as $order) {
                $this->line("Processing Order #{$order->id} - Calls: {$order->calls}, Dropped: {$order->dropped_at->format('Y-m-d H:i:s')}");
                
                if ($order->has_penalty) {
                    $this->warn("  → Order #{$order->id} marked with penalty (calls: {$order->calls} < 9)");
                } else {
                    $this->info("  → Order #{$order->id} has sufficient calls ({$order->calls} >= 9)");
                }
            }

            // send notification to agent
            foreach ($result['penalized_orders'] as $penalizedOrder) {
                try {
                    // Get the agent user
                    $agent = \App\Models\User::find($penalizedOrder['agent_id']);
                    
                    if (!$agent) {
                        $this->warn("  ⚠️  Agent with ID {$penalizedOrder['agent_id']} not found for Order #{$penalizedOrder['id']}");
                        continue;
                    }
                    
                    // Create Arabic notification message without revealing call threshold
                    $title = "تنبيه بشأن متابعة الطلبات";
                    $message = "يرجى تحسين جهود المتابعة للطلبات المخصصة لك. الطلب #{$penalizedOrder['id']} يتطلب اهتماماً إضافياً لضمان أفضل خدمة للعملاء.";
                    
                    // Send notification using the notification service
                    $success = $this->notificationService->sendSystemNotification(
                        $title,
                        $message,
                        [
                            'order' => [
                                'id' => $penalizedOrder['id'],
                                'calls_made' => $penalizedOrder['calls'],
                                'dropped_at' => $penalizedOrder['dropped_at'],
                            ],
                            'type' => 'insufficient_followup'
                        ],
                        'warning',
                        [$agent]
                    );
                    
                    if ($success) {
                        $this->info("  ✅ Sent notification to agent {$agent->name} for Order #{$penalizedOrder['id']}");
                    } else {
                        $this->error("  ❌ Failed to send notification to agent {$agent->name} for Order #{$penalizedOrder['id']}");
                    }
                    
                } catch (\Exception $e) {
                    $this->error("  ❌ Error sending notification for Order #{$penalizedOrder['id']}: " . $e->getMessage());
                }
            }
            
            $this->newLine();
            $this->info("=== SUMMARY ===");
            $this->info("Total orders processed: {$result['total_processed']}");
            $this->info("Orders marked with penalty: {$result['penalized_count']}");
            $this->info("Orders with sufficient calls: {$result['sufficient_calls_count']}");
            
            if ($result['penalized_count'] > 0) {
                $this->warn("⚠️  {$result['penalized_count']} orders have been marked with penalty due to insufficient calls.");
            } else {
                $this->info("✅ All processed orders have sufficient calls.");
            }
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("Error during command execution: " . $e->getMessage());
            return 1;
        } finally {
            // Always logout the system user
            Auth::logout();
            $this->info("Logged out system user");
        }
    }
}
