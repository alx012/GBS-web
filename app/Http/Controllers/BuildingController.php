<?php

namespace App\Http\Controllers;

class BuildingController extends Controller
{
    public function index()
    {
        $buildings = auth()->user()->buildings()->with('floors.units.rooms.walls.windows')->get();

        return view('building.index', [
            'buildings' => $buildings,
        ]);
    }

    public function create()
    {
        return view('building.create');
    }

    public function store()
    {
        request()->validate([
            'name' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'angle' => 'nullable|numeric|min:0|max:360',
            'input_method' => 'nullable|string|in:table,draw',
        ]);

        $building = auth()->user()->buildings()->create(request()->only(['name', 'address', 'angle', 'input_method']));

        return response()->json($building, 201);
    }

    public function show($building)
    {
        $building->load('floors.units.rooms.walls.windows');

        return response()->json($building);
    }

    public function edit($building)
    {
        return view('building.edit', [
            'building' => $building->load('floors.units.rooms.walls.windows'),
        ]);
    }

    public function update($building)
    {
        request()->validate([
            'name' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'angle' => 'nullable|numeric|min:0|max:360',
            'input_method' => 'nullable|string|in:table,draw',
        ]);

        $building->update(request()->only(['name', 'address', 'angle', 'input_method']));

        return response()->json($building->load('floors.units.rooms.walls.windows'), 200);
    }

    public function destroy($building)
    {
        $building->delete();

        return response()->noContent();
    }
}
