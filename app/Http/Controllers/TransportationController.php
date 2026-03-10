<?php

namespace App\Http\Controllers;

use App\Models\Transportation;
use Illuminate\Http\Request;

class TransportationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $transportations = Transportation::all();
        return response()->json($transportations);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
        'type' => 'required|string|max:50',
        'class' => 'required|string|max:50',
        'price_modifier' => 'required|numeric|min:0',
    ]);

        $transportation = Transportation::create($request->all());
        return response()->json($transportation, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Transportation $transportation)
    {
        return response()->json($transportation);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Transportation $transportation)
    {
        $request->validate([
        'type' => 'sometimes|string|max:50',
        'class' => 'sometimes|string|max:50',
        'price_modifier' => 'sometimes|numeric|min:0',
    ]);

        $transportation->update($request->all());
        return response()->json($transportation);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Transportation $transportation)
    {
        $transportation->delete();
        return response()->json(null, 204);
    }
}
