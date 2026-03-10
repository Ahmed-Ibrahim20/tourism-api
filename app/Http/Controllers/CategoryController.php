<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::with('children')
            ->whereNull('parent_id')
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->is_active))
            ->orderBy('sort_order')
            ->get();

        return response()->json($categories);
    }

    public function all(Request $request)
    {
        $categories = Category::with(['parent', 'children'])
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->is_active))
            ->orderBy('sort_order')
            ->paginate($request->per_page ?? 20);

        return response()->json($categories);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $category = Category::create($validated);

        return response()->json($category->load('parent'), 201);
    }

    public function show(Category $category)
    {
        $category->load(['parent', 'children', 'trips' => fn($q) => $q->where('seats_available', '>', 0)]);
        return response()->json($category);
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:categories,slug,' . $category->id,
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'parent_id' => 'nullable|exists:categories,id',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $category->update($validated);

        return response()->json($category->load('parent'));
    }

    public function destroy(Category $category)
    {
        $category->delete();
        return response()->json(null, 204);
    }

    public function trips(Category $category, Request $request)
    {
        $trips = $category->trips()
            ->with(['destination', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->when($request->available, fn($q) => $q->where('seats_available', '>', 0))
            ->paginate($request->per_page ?? 15);

        return response()->json($trips);
    }
}
