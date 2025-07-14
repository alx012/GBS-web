<?php

namespace App\Http\Controllers;

class RoomController extends Controller
{
    public function index($building, $floor, $unit)
    {
        $rooms = $unit->rooms()->with('walls.windows')->get();

        return response()->json($rooms);
    }

    public function store($building, $floor, $unit)
    {
        request()->validate([
            'room_number' => 'nullable',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
            'coordinates' => 'nullable|array',
        ]);

        $room = $unit->rooms()->create(request()->only(['room_number', 'height', 'length', 'width', 'area', 'angle', 'coordinates']));

        $walls = [];
        $coordinates = request('coordinates', []);
        if (count($coordinates) >= 3) {
            for ($i = 0; $i < count($coordinates); $i++) {
                $start = $coordinates[$i];
                $end = $coordinates[($i + 1) % count($coordinates)];
                $walls[] = [
                    'height' => request('height', 0),
                    'length' => sqrt(pow($end['x'] - $start['x'], 2) + pow($end['y'] - $start['y'], 2)),
                    'area' => request('height', 0) * sqrt(pow($end['x'] - $start['x'], 2) + pow($end['y'] - $start['y'], 2)),
                    'coordinates' => [$start, $end],
                ];
            }
            $room->walls()->createMany($walls);
        }

        return response()->json($room->load('walls.windows'), 201);
    }

    public function show($building, $floor, $unit, $room)
    {
        $room->load('walls.windows');

        return response()->json($room);
    }

    public function update($building, $floor, $unit, $room)
    {
        request()->validate([
            'room_number' => 'nullable',
            'height' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'area' => 'nullable|numeric|min:0',
            'angle' => 'nullable|numeric|min:0|max:360',
            'coordinates' => 'nullable|array',
        ]);

        $room->update(request()->only(['room_number', 'height', 'length', 'width', 'area', 'angle', 'coordinates']));

        $coordinates = request('coordinates', []);
        if (count($coordinates) >= 3) {
            $currentWallsCount = $room->walls->count();
            $newWallsCount = count($coordinates);

            if ($newWallsCount >= $currentWallsCount) {
                $existingWalls = $room->walls()->get();
                for ($i = 0; $i < $currentWallsCount; $i++) {
                    $start = $coordinates[$i];
                    $end = $coordinates[($i + 1) % $newWallsCount];
                    $length = sqrt(pow($end['x'] - $start['x'], 2) + pow($end['y'] - $start['y'], 2));

                    $existingWalls[$i]->update([
                        'height' => request('height', $existingWalls[$i]->height),
                        'length' => $length,
                        'area' => request('height', $existingWalls[$i]->height) * $length,
                        'coordinates' => [$start, $end],
                    ]);
                }

                // 創建新的牆壁
                $newWalls = [];
                for ($i = $currentWallsCount; $i < $newWallsCount; $i++) {
                    $start = $coordinates[$i];
                    $end = $coordinates[($i + 1) % $newWallsCount];
                    $length = sqrt(pow($end['x'] - $start['x'], 2) + pow($end['y'] - $start['y'], 2));

                    $newWalls[] = [
                        'height' => request('height', 0),
                        'length' => $length,
                        'area' => request('height', 0) * $length,
                        'coordinates' => [$start, $end],
                    ];
                }
                if (! empty($newWalls)) {
                    $room->walls()->createMany($newWalls);
                }
            } else {
                $wallsToDelete = $room->walls()->skip($newWallsCount)->take($currentWallsCount - $newWallsCount)->get();
                foreach ($wallsToDelete as $wall) {
                    $wall->windows()->delete();
                    $wall->delete();
                }

                $remainingWalls = $room->walls()->take($newWallsCount)->get();
                for ($i = 0; $i < $newWallsCount; $i++) {
                    $start = $coordinates[$i];
                    $end = $coordinates[($i + 1) % $newWallsCount];
                    $length = sqrt(pow($end['x'] - $start['x'], 2) + pow($end['y'] - $start['y'], 2));

                    $remainingWalls[$i]->update([
                        'height' => request('height', $remainingWalls[$i]->height),
                        'length' => $length,
                        'area' => request('height', $remainingWalls[$i]->height) * $length,
                        'coordinates' => [$start, $end],
                    ]);
                }
            }
        }

        return response()->json($room->load('walls.windows'));
    }

    public function destroy($building, $floor, $unit, $room)
    {
        $room->delete();

        return response()->noContent();
    }
}
