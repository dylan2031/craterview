<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class BlimbyController extends Controller
{
    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:500',
        ]);

        $fallback = "Oops! There was a glitch in the Mars Extranet Matrix! Try again later.";

        $systemPrompt = file_get_contents(
            storage_path('app/blimby-content-v1.txt')
        );

        try {
            $response = Http::withToken(config('services.openai.key'))
                ->timeout(20)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => config('services.openai.model'),
                    'instructions' => $systemPrompt,
                    'input' => $request->input('message'),
                    'reasoning' => [
                        'effort' => 'none',
                    ],
                    'max_output_tokens' => 150,
                    'store' => false,
                ]);

            if ($response->failed()) {
                return response()->json(['reply' => $fallback]);
            }

            $reply = collect($response->json('output', []))
                ->where('type', 'message')
                ->pluck('content')
                ->collapse()
                ->where('type', 'output_text')
                ->pluck('text')
                ->implode('');

            return response()->json([
                'reply' => $reply ?: $fallback,
            ]);

        } catch (ConnectionException $e) {
            return response()->json(['reply' => $fallback]);
        }
    }
}