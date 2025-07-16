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
        ini_set('memory_limit', '4096M');

        $this->call(LevelSeeder::class);

        $this->call(FieldTranslationSeeder::class);

        User::create([
            'name' => 'Admin User',
            'email' => 'admin@user.com',
            'email_verified_at' => now(),
            'password' => bcrypt('password1234'),
        ]);

        // if (User::count() == 0) {
        //     User::factory(10)->create();

        //     User::factory()->create([
        //         'name' => 'Test User',
        //         'email' => 'test@example.com',
        //     ]);
        // }

        // $users = User::all();

        // Building::factory(3)->create([
        //     'user_id' => $users->first()->id,
        // ])->each(function ($building) {
        //     $building->floors()->createMany(
        //         Floor::factory(rand(2, 5))->make()->makeHidden(['orientation'])->toArray()
        //     )->each(function ($floor) {
        //         $floor->units()->createMany(
        //             Unit::factory(rand(3, 8))->make()->makeHidden(['orientation'])->toArray()
        //         )->each(function ($unit) {
        //             $unit->rooms()->createMany(
        //                 Room::factory(rand(2, 5))->make()->makeHidden(['orientation'])->toArray()
        //             )->each(function ($room) {
        //                 $room->walls()->createMany(
        //                     Wall::factory(rand(3, 4))->make()->makeHidden(['orientation'])->toArray()
        //                 )->each(function ($wall) {
        //                     $windowCount = rand(0, 2);
        //                     if ($windowCount > 0) {
        //                         $wall->windows()->createMany(
        //                             Window::factory($windowCount)->make()->makeHidden(['orientation'])->toArray()
        //                         );
        //                     }
        //                 });
        //             });
        //         });
        //     });
        // });
    }
}
