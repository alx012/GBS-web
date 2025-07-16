<?php

namespace App\Http\Controllers;

use App\Models\UrbanClimate;

class UrbanClimateController extends Controller
{
    public function index($building)
    {
        $climates = $building->climates()->get();

        return view('urban-climates.index', [
            'building' => $building,
            'climates' => $climates,
        ]);
    }

    public function create($building)
    {
        return view('urban-climates.create', [
            'building' => $building,
        ]);
    }

    public function store($building)
    {
        request()->validate([
            'name' => 'string|max:255',
            'length' => 'numeric|min:0',
            'width' => 'numeric|min:0',
            'input_method' => 'string|in:draw,select',
        ]);

        $climate = new UrbanClimate(request()->only('name', 'length', 'width', 'input_method'));
        $climate->user()->associate(auth()->user());
        $climate->building()->associate($building);
        $climate->save();

        return response()->json($climate);
    }

    public function edit($building, $climate)
    {
        return view('urban-climates.edit', [
            'building' => $building,
            'climate' => $climate->load(['shapes', 'distances']),
        ]);
    }

    public function update($building, $climate)
    {
        //
    }

    public function destroy($building, $climate)
    {
        //
    }
}
