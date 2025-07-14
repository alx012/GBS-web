<?php

namespace App\Http\Middleware;

use App\Models\Building;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnership
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $building = $request->route('building');
        $level = $request->route('levels');

        if ($building) {
            if (! $building instanceof Building) {
                return response()->json(['message' => 'Building not found'], 404);
            }

            if ($building->user_id != auth()->id()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        if ($level) {
            if (! $level instanceof Level) {
                return response()->json(['message' => 'Project level not found'], 404);
            }

            if ($level->user_id != auth()->id()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        return $next($request);
    }
}
