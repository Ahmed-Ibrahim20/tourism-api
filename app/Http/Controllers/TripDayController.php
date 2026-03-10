<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\TripDay;
use Illuminate\Http\Request;

class TripDayController extends Controller
{
    public function index(Request $request)
    {
        $tripDays = TripDay::with('trip')
            ->when($request->trip_id, fn($q) => $q->where('trip_id', $request->trip_id))
            ->orderBy('day_number')
            ->paginate($request->per_page ?? 20);

        return response()->json($tripDays);
    }

    public function byTrip(Trip $trip)
    {
        $tripDays = $trip->tripDays()->orderBy('day_number')->get();
        return response()->json($tripDays);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'day_number' => 'required|integer|min:1',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'activities' => 'nullable|array',
            'activities.*.name' => 'required_with:activities|string',
            'activities.*.time' => 'required_with:activities|string',
            'activities.*.location' => 'nullable|string',
            'meals_included' => 'nullable|array',
            'accommodation' => 'nullable|string|max:255',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
        ]);

        $trip = Trip::findOrFail($validated['trip_id']);

        if ($validated['day_number'] > $trip->duration_days) {
            return response()->json(['message' => 'Day number exceeds trip duration'], 422);
        }

        $tripDay = TripDay::create($validated);

        return response()->json($tripDay, 201);
    }

    public function show(TripDay $tripDay)
    {
        $tripDay->load('trip');
        return response()->json($tripDay);
    }

    public function update(Request $request, TripDay $tripDay)
    {
        $validated = $request->validate([
            'day_number' => 'sometimes|integer|min:1',
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'activities' => 'nullable|array',
            'activities.*.name' => 'required_with:activities|string',
            'activities.*.time' => 'required_with:activities|string',
            'activities.*.location' => 'nullable|string',
            'meals_included' => 'nullable|array',
            'accommodation' => 'nullable|string|max:255',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
        ]);

        if (isset($validated['day_number'])) {
            $trip = $tripDay->trip;
            if ($validated['day_number'] > $trip->duration_days) {
                return response()->json(['message' => 'Day number exceeds trip duration'], 422);
            }
        }

        $tripDay->update($validated);

        return response()->json($tripDay);
    }

    public function destroy(TripDay $tripDay)
    {
        $tripDay->delete();
        return response()->json(null, 204);
    }

    public function reorder(Request $request, Trip $trip)
    {
        $validated = $request->validate([
            'days' => 'required|array',
            'days.*.id' => 'required|exists:trip_days,id',
            'days.*.day_number' => 'required|integer|min:1',
        ]);

        foreach ($validated['days'] as $day) {
            TripDay::where('id', $day['id'])->where('trip_id', $trip->id)->update(['day_number' => $day['day_number']]);
        }

        return response()->json(['message' => 'Days reordered successfully']);
    }
}
