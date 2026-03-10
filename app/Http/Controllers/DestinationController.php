<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $destinations = Destination::all();
        return response()->json($destinations);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
        'name' => 'required|string|max:255',
        'city' => 'required|string|max:100',
        'type' => 'required|string|max:50',
        'image' => 'nullable|string|max:255',
        'description' => 'nullable|string',
        'best_season' => 'nullable|string|max:50',
    ]);

    $destination = Destination::create($request->all());
    return response()->json($destination, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Destination $destination)
    {
        return response()->json($destination);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Destination $destination)
    {
        $request->validate([
        'name' => 'sometimes|string|max:255',
        'city' => 'sometimes|string|max:100',
        'type' => 'sometimes|string|max:50',
        'image' => 'nullable|string|max:255',
        'description' => 'nullable|string',
        'best_season' => 'nullable|string|max:50',
    ]);

        $destination->update($request->all());
        return response()->json($destination);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Destination $destination)
    {
        $destination->delete();
        return response()->json(null, 204);
    }
}
