<?php

namespace App\Http\Middleware;

use App\Models\Building;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBuildingOwnership
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $building = $request->route('building');

        if (! $building instanceof Building) {
            return response()->json(['message' => 'Building not found'], 404);
        }

        if ($building->user_id != auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return $next($request);
    }
}
