<?php

namespace App\Providers;

use App\Models\UrbanClimate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Route::model('building', \App\Models\Building::class);
        Route::model('floor', \App\Models\Floor::class);
        Route::model('room', \App\Models\Room::class);
        Route::model('unit', \App\Models\Unit::class);
        Route::model('wall', \App\Models\Wall::class);
        Route::model('window', \App\Models\Window::class);
        Route::model('level', \App\Models\Level::class);
        Route::model('filter', \App\Models\Filter::class);
        Route::model('climate', UrbanClimate::class);
        Route::model('shape', \App\Models\UrbanClimateShape::class);
    }
}
