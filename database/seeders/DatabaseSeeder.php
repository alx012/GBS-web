<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use App\Models\Wall;
use App\Models\Window;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 建立使用者（如果還沒有的話）
        if (User::count() == 0) {
            User::create([
                'name' => 'Admin User',
                'email' => 'admin@user.com',
                'email_verified_at' => now(),
                'password' => bcrypt('password1234'),
            ]);
            User::factory(10)->create();

            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        // 取得所有使用者
        $users = User::all();

        // 建立建築物、樓層、單位和房間的測試資料
        Building::factory(3)->create([
            'user_id' => $users->first()->id,
        ])->each(function ($building) {
            // 每個建築物建立2-5層樓
            $building->floors()->createMany(
                Floor::factory(rand(2, 5))->make()->makeHidden(['orientation'])->toArray()
            )->each(function ($floor) {
                // 每層樓建立3-8個單位
                $floor->units()->createMany(
                    Unit::factory(rand(3, 8))->make()->makeHidden(['orientation'])->toArray()
                )->each(function ($unit) {
                    // 每個單位建立2-5個房間
                    $unit->rooms()->createMany(
                        Room::factory(rand(2, 5))->make()->makeHidden(['orientation'])->toArray()
                    )->each(function ($room) {
                        // 每個房間建立3-4面牆
                        $room->walls()->createMany(
                            Wall::factory(rand(3, 4))->make()->makeHidden(['orientation'])->toArray()
                        )->each(function ($wall) {
                            // 每面牆可能有0-2個窗戶
                            $windowCount = rand(0, 2);
                            if ($windowCount > 0) {
                                $wall->windows()->createMany(
                                    Window::factory($windowCount)->make()->makeHidden(['orientation'])->toArray()
                                );
                            }
                        });
                    });
                });
            });
        });
    }
}
