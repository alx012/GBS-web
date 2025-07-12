<?php

namespace App\Services;

class OrientationService
{
    private const ORIENTATIONS = ['北', '東北', '東', '東南', '南', '西南', '西', '西北'];

    private const ANGLE_MAP = [
        '北' => 0, '東北' => 45, '東' => 90, '東南' => 135,
        '南' => 180, '西南' => 225, '西' => 270, '西北' => 315,
    ];

    public static function calculateOrientation(?float $angle): ?string
    {
        if ($angle === null) {
            return null;
        }

        $angle = self::normalizeAngle($angle);
        $index = (int) round($angle / 45) % 8;

        return self::ORIENTATIONS[$index];
    }

    public static function calculateAngle(string $orientation): float
    {
        return self::ANGLE_MAP[$orientation] ?? 0;
    }

    public static function getAllOrientations(): array
    {
        return self::ORIENTATIONS;
    }

    public static function isValidOrientation(string $orientation): bool
    {
        return isset(self::ANGLE_MAP[$orientation]);
    }

    public static function angleDifference(float $angle1, float $angle2): float
    {
        $diff = abs($angle1 - $angle2);

        return min($diff, 360 - $diff);
    }

    public static function normalizeAngle(float $angle): float
    {
        $angle = fmod($angle, 360);

        return $angle < 0 ? $angle + 360 : $angle;
    }
}
