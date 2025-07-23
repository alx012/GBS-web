<?php

namespace App\Http\Controllers;

class UnitController extends Controller
{
    public function index($building, $floor)
    {
        $units = $floor->units()->with('rooms.walls.windows')->get();

        return response()->json($units);
    }

    public function store($building, $floor)
    {
        request()->validate([
            'unit_number' => 'nullable|numeric',
            'area' => 'nullable|numeric|min:0',
            'coordinates' => 'nullable|array',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
        ]);

        request()->merge([
            'angle' => request('angle', $building->angle)
        ]);

        $area = request('length', 0) * request('width', 0);
        request()->merge([
            'area' => $area,
        ]);

        $unit = $floor->units()->create(request()->only(['unit_number', 'area', 'coordinates', 'height', 'length', 'width', 'angle']));
        $unit->refresh();

        return response()->json($unit->load('rooms.walls.windows'), 201);
    }

    public function show($building, $floor, $unit)
    {
        $unit->load('rooms.walls.windows');

        return response()->json($unit);
    }

    public function update($building, $floor, $unit)
    {
        request()->validate([
            'unit_number' => 'nullable',
            'area' => 'nullable|numeric|min:0',
            'coordinates' => 'nullable|array',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
        ]);

        $area = request('length', 0) * request('width', 0);
        request()->merge([
            'area' => $area,
        ]);

        $unit->update(request()->only(['unit_number', 'area', 'coordinates', 'height', 'length', 'width', 'angle']));
        $unit->refresh();

        return response()->json($unit->load('rooms.walls.windows'), 200);
    }

    public function destroy($building, $floor, $unit)
    {
        $unit->delete();

        return response()->noContent();
    }
}
