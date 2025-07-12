<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Wall;
use Illuminate\Http\Request;

class WallController extends Controller
{
    public function index()
    {
        $walls = Wall::with('room.unit.floor.building', 'windows')->get();

        return response()->json($walls);
    }

    public function store(Request $request)
    {
        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
            'edge_coordinates' => 'nullable|array',
        ]);

        $data = $request->only(['height', 'length', 'area', 'angle', 'edge_coordinates']);

        $room = Room::findOrFail($request->input('room_id'));
        $wall = $room->walls()->create($data);

        return response()->json($wall->load('windows'), 201);
    }

    public function show(Wall $wall)
    {
        $wall->load('room.unit.floor.building', 'windows');

        return response()->json($wall);
    }

    public function update(Request $request, Wall $wall)
    {
        $request->validate([
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
            'edge_coordinates' => 'nullable|array',
        ]);

        $data = $request->only(['height', 'length', 'area', 'angle', 'edge_coordinates']);

        $wall->update($data);

        return response()->json($wall->load('windows'));
    }

    public function destroy(Wall $wall)
    {
        $wall->delete();

        return response()->noContent();
    }
}
