<?php

namespace App\Http\Controllers\Product;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Resources\Product\ProductListResource;
use App\Repositories\Contracts\ProductRepositoryInterface;

class ProductUploadImageController extends Controller
{
    public function __construct(
        private ProductRepositoryInterface $productRepository
    ) {}
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, $id)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $product = $this->productRepository->find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('images/product', $imageName, 'public');
            $product->image_url = $imagePath;
            $product->save();
        }

        return response()->json([
            'message' => 'Image uploaded successfully',
            'image_url' => asset('storage/' . $product->image_url)
        ]);
    }
}
