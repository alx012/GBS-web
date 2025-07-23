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
            'height'      => 'nullable|numeric|min:0',
            'length'      => 'nullable|numeric|min:0',
            'width'       => 'nullable|numeric|min:0',
            'angle'       => 'nullable|numeric|min:0|max:360',
            'coordinates' => 'nullable|array',
            'coordinates.*.x' => 'required_with:coordinates|numeric',
            'coordinates.*.y' => 'required_with:coordinates|numeric',
        ]);

        request()->merge([
            'angle' => request('angle', $unit->angle)
        ]);

        $room = $unit->rooms()->create(
            request()->only(['room_number', 'height', 'length', 'width', 'angle', 'coordinates'])
        );

        $this->syncWalls($room);

        $room->refresh();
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
            'height'      => 'nullable|numeric|min:0',
            'length'      => 'nullable|numeric|min:0',
            'width'       => 'nullable|numeric|min:0',
            'angle'       => 'nullable|numeric|min:0|max:360',
            'coordinates' => 'nullable|array',
            'coordinates.*.x' => 'required_with:coordinates|numeric',
            'coordinates.*.y' => 'required_with:coordinates|numeric',
        ]);

        $room->update(
            request()->only(['room_number', 'height', 'length', 'width', 'angle', 'coordinates'])
        );

        $this->syncWalls($room);

        $room->refresh();
        return response()->json($room->load('walls.windows'));
    }

    public function destroy($building, $floor, $unit, $room)
    {
        $room->delete();
        return response()->noContent();
    }

    private function syncWalls($room)
    {
        $room->walls()->delete();

        $coordinates = request('coordinates', []);
        $length = (float) request('length', 0);
        $width = (float) request('width', 0);
        $height = (float) request('height', $room->height);

        $wallsData = [];
        $roomUpdateData = [];

        if (is_array($coordinates) && count($coordinates) >= 3) {
            $startPoint = $coordinates[0];
            $endPoint = $coordinates[1];
            $deltaX = $endPoint['x'] - $startPoint['x'];
            $deltaY = $endPoint['y'] - $startPoint['y'];
            $angleRad = atan2($deltaY, $deltaX);
            $angleDeg = rad2deg($angleRad);
            $roomUpdateData['angle'] = ($angleDeg + 360) % 360;

            $area = 0;
            $numPoints = count($coordinates);
            for ($i = 0; $i < $numPoints; $i++) {
                $p1 = $coordinates[$i];
                $p2 = $coordinates[($i + 1) % $numPoints];
                $area += ($p1['x'] * $p2['y'] - $p2['x'] * $p1['y']);
            }
            $roomUpdateData['area'] = abs($area / 2);

            for ($i = 0; $i < $numPoints; $i++) {
                $start = $coordinates[$i];
                $end = $coordinates[($i + 1) % $numPoints];
                $wallLength = sqrt(pow($end['x'] - $start['x'], 2) + pow($end['y'] - $start['y'], 2));
                $dx = $end['x'] - $start['x'];
                $dy = $end['y'] - $start['y'];
                $wallAngle = ($dx == 0 && $dy == 0) ? 0 : (rad2deg(atan2($dy, $dx)) + 360) % 360;
                $wallsData[] = [
                    'height' => $height,
                    'length' => $wallLength,
                    'area' => $height * $wallLength,
                    'angle' => $wallAngle,
                    'coordinates' => [$start, $end],
                ];
            }
        } elseif ($length > 0 && $width > 0) {
            $roomUpdateData['area'] = $length * $width;

            $roomAngle = (float) request('angle', $room->angle ?? 0);
            $angleRad = deg2rad($roomAngle);
            $cosA = cos($angleRad);
            $sinA = sin($angleRad);

            $p1 = ['x' => 0, 'y' => 0];
            $p2 = ['x' => $length * $cosA, 'y' => $length * $sinA];
            $p3 = ['x' => $length * $cosA - $width * $sinA, 'y' => $length * $sinA + $width * $cosA];
            $p4 = ['x' => -$width * $sinA, 'y' => $width * $cosA];

            $wallsData = [
                ['height' => $height, 'length' => $length, 'area' => $height * $length, 'angle' => ($roomAngle + 0) % 360,   'coordinates' => [$p1, $p2]],
                ['height' => $height, 'length' => $width,  'area' => $height * $width,  'angle' => ($roomAngle + 90) % 360,  'coordinates' => [$p2, $p3]],
                ['height' => $height, 'length' => $length, 'area' => $height * $length, 'angle' => ($roomAngle + 180) % 360, 'coordinates' => [$p3, $p4]],
                ['height' => $height, 'length' => $width,  'area' => $height * $width,  'angle' => ($roomAngle + 270) % 360, 'coordinates' => [$p4, $p1]],
            ];
        }

        if (!empty($roomUpdateData)) {
            $room->update($roomUpdateData);
        }

        if (!empty($wallsData)) {
            $room->walls()->createMany($wallsData);
        }
    }
}
