<?php

use App\Http\Controllers\BuildingController;
use App\Http\Controllers\FloorController;
use App\Http\Controllers\ProjectLevelController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UrbanClimateController;
use App\Http\Controllers\UrbanClimateShapeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WallController;
use App\Http\Controllers\WindowController;
use App\Services\OrientationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::view('', 'index')->name('home');

Route::controller(UserController::class)->group(function () {
    Route::view('login', 'login')->name('login');
    Route::post('login', 'login')->name('users.login');
    Route::view('register', 'register')->name('register');
    Route::post('register', 'store')->name('users.register');

    Route::middleware('auth')->group(function () {
        Route::post('logout', 'logout')->name('users.logout');
        Route::get('profile', 'profile')->name('users.profile');
        Route::view('user/profile', 'profile')->name('users.profile.view');
        Route::get('user', function (Request $request) {
            return $request->user();
        })->name('user.current');
    });
});

Route::group([], function () {
    Route::get('calculate-orientation/{angle}', function ($angle) {
        $orientation = OrientationService::calculateOrientation($angle);

        return response()->json($orientation);
    });
});

Route::middleware('auth')->group(function () {
    Route::controller(BuildingController::class)->prefix('buildings')->group(function () {
        Route::get('', 'index');
        Route::get('create', 'create');
        Route::post('', 'store');
        Route::get('{building}', 'show')->middleware('owner');
        Route::get('{building}/edit', 'edit')->middleware('owner');
        Route::match(['put', 'patch'], '{building}', 'update')->middleware('owner');
        Route::delete('{building}', 'destroy')->middleware('owner');

        Route::controller(FloorController::class)->middleware('owner')->prefix('{building}/floors')->group(function () {
            Route::get('', 'index');
            Route::post('', 'store');
            Route::get('{floor}', 'show');
            Route::match(['put', 'patch'], '{floor}', 'update');
            Route::delete('{floor}', 'destroy');

            Route::controller(UnitController::class)->prefix('{floor}/units')->group(function () {
                Route::get('', 'index');
                Route::post('', 'store');
                Route::get('{unit}', 'show');
                Route::match(['put', 'patch'], '{unit}', 'update');
                Route::delete('{unit}', 'destroy');

                Route::controller(RoomController::class)->prefix('{unit}/rooms')->group(function () {
                    Route::get('', 'index');
                    Route::post('', 'store');
                    Route::get('{room}', 'show');
                    Route::match(['put', 'patch'], '{room}', 'update');
                    Route::delete('{room}', 'destroy');

                    Route::controller(WallController::class)->prefix('{room}/walls')->group(function () {
                        Route::get('', 'index');
                        Route::post('', 'store');
                        Route::get('{wall}', 'show');
                        Route::match(['put', 'patch'], '{wall}', 'update');
                        Route::delete('{wall}', 'destroy');

                        Route::controller(WindowController::class)->prefix('{wall}/windows')->group(function () {
                            Route::get('', 'index');
                            Route::post('', 'store');
                            Route::get('{window}', 'show');
                            Route::match(['put', 'patch'], '{window}', 'update');
                            Route::delete('{window}', 'destroy');
                        });
                    });
                });
            });
        });

        Route::controller(ProjectLevelController::class)->middleware('owner')->prefix('{building}/project-levels')->group(function () {
            Route::get('search', 'search');
            Route::get('get-filtered-costs', 'getFilteredCosts');
            Route::get('get-field-values', 'getFieldValues');

            Route::get('', 'index');
            Route::get('create', 'create');
            Route::post('', 'store');
            Route::get('{level}/edit', 'edit');
            Route::match(['put', 'patch'], '{level}', 'update');
            Route::delete('{level}', 'destroy');

            Route::prefix('{level}/filters')->group(function () {
                Route::post('', 'modifyFilters');
                Route::delete('{filter}', 'destroyFilter');
            });
        });

        Route::controller(UrbanClimateController::class)->middleware('owner')->prefix('{building}/urban-climates')->group(function () {
            Route::get('', 'index');
            Route::get('create', 'create');
            Route::post('', 'store');
            Route::get('{climate}/edit', 'edit');
            Route::match(['put', 'patch'], '{climate}', 'update');
            Route::delete('{climate}', 'destroy');

            Route::prefix('{climate}/filters')->group(function () {
                Route::post('', 'modifyFilters');
                Route::delete('{filter}', 'destroyFilter');
            });

            Route::controller(UrbanClimateShapeController::class)->prefix('{climate}/shapes')->group(function () {
                Route::get('', 'index');
                Route::get('create', 'create');
                Route::post('', 'store');
                Route::get('{shape}/edit', 'edit');
                Route::match(['put', 'patch'], '{shape}', 'update');
                Route::delete('{shape}', 'destroy');
            });
        });
    });
});
