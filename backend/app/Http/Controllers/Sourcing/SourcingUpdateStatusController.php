<?php

namespace App\Http\Controllers\Sourcing;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Resources\Sourcing\SourcingListResource;
use App\Repositories\Contracts\SourcingRepositoryInterface;

class SourcingUpdateStatusController extends Controller
{
    public function __construct(
        private SourcingRepositoryInterface $sourcingRepository
    ) {}

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string',
        ]);

        $sourcing = $this->sourcingRepository->find($id);

        if (!$sourcing) {
            return response()->json(['message' => 'Sourcing not found'], 404);
        }

        $sourcing->status = $request->status;
        $sourcing->save();
        
        return response()->json([
            'message' => 'Sourcing status updated successfully',
            'sourcing' => new SourcingListResource($sourcing)
        ]);
    }
}
