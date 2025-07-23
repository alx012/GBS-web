<?php

namespace App\Http\Controllers;

class WindowController extends Controller
{
    public function index($building, $floor, $unit, $room, $wall)
    {
        $windows = $wall->windows()->get();

        return response()->json($windows);
    }

    public function store($building, $floor, $unit, $room, $wall)
    {
        request()->validate([
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
        ]);

        request()->merge([
            'angle' => request('angle', $wall->angle)
        ]);

        $area = request('length', 0) * request('width', 0);
        request()->merge([
            'area' => $area,
        ]);

        $window = $wall->windows()->create(request()->only(['height', 'length', 'area', 'angle']));

        return response()->json($window);
    }

    public function show($building, $floor, $unit, $room, $wall, $window)
    {
        return response()->json($window);
    }

    public function update($building, $floor, $unit, $room, $wall, $window)
    {
        request()->validate([
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
        ]);

        $area = request('length', 0) * request('height', 0);
        request()->merge([
            'area' => $area,
        ]);

        $window->update(request()->only(['height', 'length', 'area', 'angle']));

        return response()->json($window->load('wall'));
    }

    public function destroy($building, $floor, $unit, $room, $wall, $window)
    {
        $window->delete();

        return response()->noContent();
    }
}
