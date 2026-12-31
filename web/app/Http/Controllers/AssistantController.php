<?php

namespace App\Http\Controllers;

use App\Support\Assistant\Brain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function __invoke(Request $request, Brain $brain): JsonResponse
    {
        $request->validate(['message' => ['required', 'string', 'max:300']]);

        // Yalnizca son konusulan doktorlarin numaralari tutulur; soru ve yanit hicbir yere kaydedilmez.
        $reply = $brain->answer($request->user(), $request->string('message')->toString(), (array) $request->session()->get('assistant_context', []));

        if ($reply['context'] !== []) {
            $request->session()->put('assistant_context', $reply['context']);
        }
        unset($reply['context']);

        return response()->json($reply);
    }
}
