<?php

namespace App\Http\Controllers;

use App\Models\Wall;
use App\Models\Window;
use Illuminate\Http\Request;

class WindowController extends Controller
{
    public function index()
    {
        $windows = Window::with('wall.room.unit.floor.building')->get();

        return response()->json($windows);
    }

    public function store(Request $request)
    {
        $request->validate([
            'wall_id' => 'required|exists:walls,id',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
        ]);

        $data = $request->only(['height', 'length', 'area', 'angle']);

        $wall = Wall::findOrFail($request->input('wall_id'));
        $window = $wall->windows()->create($data);

        return response()->json($window->load('wall'), 201);
    }

    public function show(Window $window)
    {
        $window->load('wall.room.unit.floor.building');

        return response()->json($window);
    }

    public function update(Request $request, Window $window)
    {
        $request->validate([
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
        ]);

        $data = $request->only(['height', 'length', 'area', 'angle']);

        $window->update($data);

        return response()->json($window->load('wall'));
    }

    public function destroy(Window $window)
    {
        $window->delete();

        return response()->noContent();
    }
}
