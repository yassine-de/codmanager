<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'login_times',
        'last_login_at',
        'last_action_at',
        'is_active'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'login_times' => 'integer',
        'last_login_at' => 'datetime',
        'last_action_at' => 'datetime',
        'is_active' => 'boolean'
    ];

    public function agent_orders() {
        return $this->hasMany(Order::class, 'agent_id', 'id');
    }

    public function followup_orders() {
        return $this->hasMany(Order::class, 'followup_id', 'id');
    }
    
    /**
     * Get the user's custom notifications.
     */
    public function user_notifications()
    {
        return $this->hasMany(UserNotification::class);
    }
    
    /**
     * Get count of unread notifications.
     */
    public function unreadNotificationsCount()
    {
        return $this->user_notifications()->whereNull('read_at')->count();
    }

    public function goals()
    {
        return $this->hasMany(UserGoal::class);
    }

    public function goal()
    {
        return $this->hasOne(UserGoal::class);
    }

    /**
     * Get the user's ads.
     */
    public function ads()
    {
        return $this->hasMany(Ad::class);
    }

    /**
     * Get the calculated leads based on user's goal.
     */
    public function getLeadsAttribute()
    {
        // Get user's active goal
        $goal = $this->goal;
        
        if (!$goal) {
            return 0;
        }

        // Calculate date range based on goal type
        $startDate = null;
        $endDate = null;
        $now = Carbon::now();

        switch (strtolower($goal->type)) {
            case 'daily':
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;
                
            case 'weekly':
                $startDate = $now->copy()->startOfWeek(Carbon::MONDAY);
                $endDate = $now->copy()->endOfWeek(Carbon::SUNDAY);
                break;
                
            case 'monthly':
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfMonth();
                break;
                
            case 'custom':
                if ($goal->start_date && $goal->end_date) {
                    $startDate = Carbon::parse($goal->start_date)->startOfDay();
                    $endDate = Carbon::parse($goal->end_date)->endOfDay();
                } else {
                    return 0;
                }
                break;
                
            default:
                return 0;
        }

        // Sum leads from ads table within the calculated date range
        return $this->ads()
            ->whereBetween('spent_in', [$startDate, $endDate])
            ->sum('leads');
    }

}
