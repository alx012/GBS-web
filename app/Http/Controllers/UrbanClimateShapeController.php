<?php

namespace App\Http\Controllers;

class UrbanClimateShapeController extends Controller
{
    public function index($building, $climate)
    {
        $shapes = $climate->shapes()->get();

        return response()->json($shapes);
    }

    public function store($building, $climate)
    {
        request()->validate([
            'area' => 'required|numeric',
            'coordinates' => 'required|array',
            'height' => 'nullable|numeric',
            'is_target' => 'nullable|boolean',
            'type' => 'required|string',
        ]);

        $shape = $climate->shapes()->create(request()->only(['area', 'coordinates', 'height', 'is_target', 'type']));

        return response()->json($shape);
    }

    public function show($building, $climate, $shape)
    {
        return response()->json($shape);
    }

    public function update($building, $climate, $shape)
    {
        request()->validate([
            'area' => 'required|numeric',
            'coordinates' => 'required|array',
            'height' => 'nullable|numeric',
            'is_target' => 'nullable|boolean',
            'type' => 'required|string',
        ]);

        $shape->update(request()->only(['area', 'coordinates', 'height', 'is_target', 'type']));

        return response()->json($shape);
    }

    public function destroy($building, $climate, $shape)
    {
        $shape->delete();

        return response()->noContent();
    }
}
