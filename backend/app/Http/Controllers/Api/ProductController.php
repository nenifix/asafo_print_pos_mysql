<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Product::orderBy('name')->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return response()->json(Product::create($this->validated($request)), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        return $product;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request, true));

        return $product->fresh();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return response()->noContent();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate(['name' => [$required, 'string', 'max:255'], 'price' => [$required, 'numeric', 'min:0'], 'stock_quantity' => ['sometimes', 'integer', 'min:0'], 'unit' => ['sometimes', 'string', 'max:50'], 'sku' => ['sometimes', 'nullable', 'string', 'max:100'], 'notes' => ['sometimes', 'nullable', 'string'], 'is_active' => ['sometimes', 'boolean']]);
    }
}
