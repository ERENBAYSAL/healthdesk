<?php

namespace App\Http\Controllers;

use App\Support\LiveFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $state = LiveFeed::state($user);
        $after = $request->integer('after');

        return response()->json($state + ['news' => $after > 0 && $state['last'] > $after ? LiveFeed::news($user, $after) : []])
            ->header('Cache-Control', 'no-store, private');
    }
}
