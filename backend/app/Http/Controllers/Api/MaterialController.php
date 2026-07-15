<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Material::orderBy('category')->orderBy('name')->get()->groupBy('category');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return response()->json(Material::create($this->validated($request)), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Material $material)
    {
        return $material;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Material $material)
    {
        $material->update($this->validated($request, true));

        return $material->fresh();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Material $material)
    {
        $material->delete();

        return response()->noContent();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate(['name' => [$required, 'string', 'max:255'], 'category' => [$required, 'in:paper,finish,foil,foil_extra,large_format,dtf,service'], 'price' => [$required, 'numeric', 'min:0'], 'unit' => ['sometimes', 'string', 'max:50'], 'is_active' => ['sometimes', 'boolean']]);
    }
}
