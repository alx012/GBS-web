<?php

namespace App\Http\Controllers;

class WallController extends Controller
{
    public function index($building, $floor, $unit, $room)
    {
        $walls = $room->walls()->with('windows')->get();

        return response()->json($walls);
    }

    public function store($building, $floor, $unit, $room)
    {
        request()->validate([
            'room_id' => 'required|exists:rooms,id',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
            'coordinates' => 'nullable|array',
        ]);

        $wall = $room->walls()->create(request()->only(['height', 'length', 'area', 'angle', 'coordinates']));

        return response()->json($wall->load('windows'), 201);
    }

    public function show($building, $floor, $unit, $room, $wall)
    {
        $wall->load('room.unit.floor.building', 'windows');

        return response()->json($wall);
    }

    public function update($building, $floor, $unit, $room, $wall)
    {
        request()->validate([
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
            'coordinates' => 'nullable|array',
        ]);

        $area = request('length', 0) * request('height', 0);
        request()->merge([
            'area' => $area,
        ]);

        $wall->update(request()->only(['height', 'length', 'area', 'angle', 'coordinates']));

        return response()->json($wall->load('windows'));
    }

    public function destroy($building, $floor, $unit, $room, $wall)
    {
        $wall->delete();

        return response()->noContent();
    }
}
