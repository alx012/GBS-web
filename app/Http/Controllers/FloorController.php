<?php

namespace App\Http\Controllers;

class FloorController extends Controller
{
    public function index($building)
    {
        $floors = $building->floors()->with('units.rooms.walls.windows')->get();

        return response()->json($floors);
    }

    public function store($building)
    {
        request()->validate([
            'floor_number' => 'nullable',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'scale' => 'nullable|numeric|in:1,10,100',
            'coordinates' => 'nullable|array',
        ]);

        $area = request('length', 0) * request('width', 0);
        request()->merge([
            'area' => $area,
        ]);

        $floor = $building->floors()->create(request()->only(['floor_number', 'height', 'length', 'width', 'scale', 'area', 'coordinates']));
        $floor->refresh();

        return response()->json($floor->load('units.rooms.walls.windows'), 201);
    }

    public function show($building, $floor)
    {
        $floor->load('units.rooms.walls.windows');

        return response()->json($floor);
    }

    public function update($building, $floor)
    {
        request()->validate([
            'floor_number' => 'nullable',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'scale' => 'nullable|numeric|in:1,10,100',
            'coordinates' => 'nullable|array',
        ]);

        $area = request('length', 0) * request('width', 0);
        request()->merge([
            'area' => $area,
        ]);

        $floor->update(request()->only(['floor_number', 'height', 'length', 'width', 'scale', 'area', 'coordinates']));
        $floor->refresh();

        return response()->json($floor->load('units.rooms.walls.windows'), 200);
    }

    public function destroy($building, $floor)
    {
        $floor->delete();

        return response()->noContent();
    }
}
