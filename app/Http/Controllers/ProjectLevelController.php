<?php

namespace App\Http\Controllers;

use App\Models\Level;
use Illuminate\Support\Facades\DB;

class ProjectLevelController extends Controller
{
    protected $tableToColMap = [
        'envelopes' => 'envelope_design_plan',
        'air_conditionings' => 'air_conditioning_design_plan',
        'lightings' => 'lighting_design_plan',
        'co2_reductions' => 'co2_reduction_plan',
        'waste_reductions' => 'waste_reduction_plan',
        'indoor_environments' => 'indoor_environment_design_plan',
        'green_designs' => 'green_design_plan',
        'site_water_retentions' => 'site_water_retention_design_plan',
        'water_resources' => 'water_resource_saving_plan',
        'sewage_wastes' => 'sewage_waste_improvement_plan',
    ];

    public function search()
    {
        request()->validate([
            'table' => 'string|max:255',
            'id' => 'numeric',
        ]);

        $data = DB::table(request('table'))->where('plan_id', request('id'))->get();

        return response()->json($data);
    }

    public function getFilteredCosts()
    {
        request()->validate([
            'filters' => 'array',
        ]);

        $allData = [];
        foreach (request('filters', []) as $filter) {
            if ($filter['is_numeric'] == 'false' || $filter['is_numeric'] == false || $filter['is_numeric'] == 0) {
                $data = DB::table(($filter['table_name']))->where($filter['field_name'], $filter['value_one'])->get()->pluck('plan_id');
            } else {
                $data = DB::table(($filter['table_name']))
                    ->whereBetween($filter['field_name'], [$filter['value_one'], $filter['value_two']])
                    ->get()
                    ->pluck('plan_id');
            }

            $allData[$filter['table_name']] = $data;
        }

        return response()->json($allData);
    }

    public function getFieldValues()
    {
        request()->validate([
            'table' => 'string|max:255',
            'field' => 'string|max:255',
        ]);

        $data = DB::table(request('table'))->distinct()->pluck(request('field'));

        return response()->json($data);
    }

    public function index($building)
    {
        $levels = $building->levels()->get();

        return view('project-levels.index', [
            'building' => $building,
            'levels' => $levels,
        ]);
    }

    public function create($building)
    {
        return view('project-levels.create', [
            'building' => $building,
        ]);
    }

    public function store($building)
    {
        request()->validate([
            'name' => 'string|max:255',
        ]);

        $level = new Level([
            'name' => request('name'),
        ]);
        $level->user()->associate(auth()->user());
        $level->building()->associate($building);
        $level->save();

        return response()->json($level);
    }

    public function edit($building, $level)
    {
        $costs = DB::table('costs')->get();
        $translations = DB::table('field_translations')->get();

        return view('project-levels.edit', [
            'building' => $building,
            'level' => $level->load(['filters']),
            'costs' => $costs,
            'translations' => $translations,
        ]);
    }

    public function update($building, $level)
    {
        request()->validate([
            'name' => 'nullable|string|max:255',
            'comment' => 'nullable|string|max:1000',
        ]);

        $level->update(request()->only(['name', 'comment']));

        return response()->json($level);
    }

    public function destroy($building, $level) {}

    public function modifyFilters($building, $level)
    {
        request()->validate([
            'filters' => 'array',
        ]);

        if ($level->filters()->exists()) {
            $level->filters()->delete();
        }

        $filters = $level->filters()->createMany(request('filters', []));

        return response()->json($filters);
    }

    public function destroyFilter($building, $level, $filter)
    {
        $level->filters()->where('id', $filter->id)->delete();

        return response()->noContent();
    }
}
