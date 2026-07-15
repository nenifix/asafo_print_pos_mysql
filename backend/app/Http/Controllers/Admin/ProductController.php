<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index() { return view('admin.products.index', ['products' => Product::orderBy('name')->get()]); }
    public function create() { return view('admin.products.form', ['product' => new Product]); }
    public function store(Request $request) { Product::create($this->validated($request)); return redirect()->route('admin.products.index')->with('status', 'Retail item created.'); }
    public function edit(Product $product) { return view('admin.products.form', compact('product')); }
    public function update(Request $request, Product $product) { $product->update($this->validated($request, $product)); return redirect()->route('admin.products.index')->with('status', 'Retail item updated.'); }
    public function destroy(Product $product) { $product->delete(); return redirect()->route('admin.products.index')->with('status', 'Retail item deleted.'); }
    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate(['name' => ['required','string','max:255',Rule::unique('products')->ignore($product)], 'price' => ['required','numeric','min:0'], 'stock_quantity' => ['required','integer','min:0'], 'unit' => ['required','string','max:50'], 'sku' => ['nullable','string','max:100'], 'notes' => ['nullable','string'], 'is_active' => ['nullable','boolean']]);
        $data['is_active'] = $request->boolean('is_active'); return $data;
    }
}
