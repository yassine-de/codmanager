<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\UserGoal;
use Illuminate\Http\Request;

class UserGoalController extends Controller
{
    public function setGoal(Request $request)
    {
        $user_ids = $request->ids;

        foreach ($user_ids as $user_id) {
            UserGoal::where('user_id', $user_id)->delete();

            $goal = UserGoal::create([
            'user_id' => $user_id,
            'type' => $request->type,
            'value' => $request->value,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            ]);
        }

        return response()->json([
            'message' => 'Goals set successfully',
            'code' => 'SUCCESS',
        ]);
    }

    public function getGoal(Request $request)
    {
        $user_id = auth()->user()->id;

        
    }
}
