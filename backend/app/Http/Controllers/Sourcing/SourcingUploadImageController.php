<?php

namespace App\Http\Controllers\Sourcing;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Resources\Sourcing\SourcingListResource;
use App\Repositories\Contracts\SourcingRepositoryInterface;

class SourcingUploadImageController extends Controller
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
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $sourcing = $this->sourcingRepository->find($id);

        if (!$sourcing) {
            return response()->json(['message' => 'Sourcing not found'], 404);
        }

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('images/sourcing', $imageName, 'public');
            $sourcing->image = $imagePath;
            $sourcing->save();
        }

        return response()->json([
            'message' => 'Image uploaded successfully',
            'image' => $sourcing->image,
            'sourcing' => new SourcingListResource($sourcing)
        ]);
    }
}
