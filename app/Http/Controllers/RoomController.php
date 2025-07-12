<?php

namespace App\Http\Controllers;

class RoomController extends Controller
{
    public function index($building, $floor, $unit)
    {
        $rooms = $unit->rooms()->with('walls.windows')->get();

        return response()->json($rooms);
    }

    public function store($building, $floor, $unit)
    {
        request()->validate([
            'room_number' => 'nullable',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
            'coordinates' => 'nullable|array',
        ]);

        $room = $unit->rooms()->create(request()->only(['room_number', 'height', 'length', 'width', 'area', 'angle', 'coordinates']));

        return response()->json($room->load('walls.windows'), 201);
    }

    public function show($building, $floor, $unit, $room)
    {
        $room->load('walls.windows');

        return response()->json($room);
    }

    public function update($building, $floor, $unit, $room)
    {
        request()->validate([
            'room_number' => 'nullable',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
            'coordinates' => 'nullable|array',
        ]);

        $room->update(request()->only(['room_number', 'height', 'length', 'width', 'area', 'angle', 'coordinates']));

        return response()->json($room->load('walls.windows'));
    }

    public function destroy($building, $floor, $unit, $room)
    {
        $room->delete();

        return response()->noContent();
    }
}
