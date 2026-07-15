<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    public function index()
    {
        return view('admin.materials.index', ['materials' => Material::orderBy('category')->orderBy('name')->get()->groupBy('category')]);
    }

    public function create()
    {
        return view('admin.materials.form', ['material' => new Material]);
    }

    public function store(Request $request)
    {
        Material::create($this->validated($request));
        return redirect()->route('admin.materials.index')->with('status', 'Material and price created.');
    }

    public function edit(Material $material)
    {
        return view('admin.materials.form', compact('material'));
    }

    public function update(Request $request, Material $material)
    {
        $material->update($this->validated($request, $material));
        return redirect()->route('admin.materials.index')->with('status', 'Material and price updated.');
    }

    public function destroy(Material $material)
    {
        $material->delete();
        return redirect()->route('admin.materials.index')->with('status', 'Material deleted.');
    }

    private function validated(Request $request, ?Material $material = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('materials')->where(fn ($query) => $query->where('category', $request->category))->ignore($material)],
            'category' => ['required', 'in:paper,finish,foil,foil_extra,large_format,dtf,service'],
            'price' => ['required', 'numeric', 'min:0'], 'unit' => ['required', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
