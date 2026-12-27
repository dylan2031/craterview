<?php

namespace App\Services;

use App\Models\Review;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

class AIReviewResponder
{
    /**
     * Generate a response to a review.
     */
    public function generateResponse(Review $review): string
    {
        $prompt = file_get_contents(
            storage_path('app/reviewresponsebot3000.txt')
        );

        $userReview = "The guest has left a {$review->star_rating} 
            review entitled {$review->title} and says 
            '{$review->body}'. Respond to it.";

        $fallback = "Unfortunately, I cannot provide a tailored response 
            at the moment due to an error with my emotion analysis systems.";

        try {
            $response = Http::withToken(config('services.openai.key'))
                ->timeout(30)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => 'gpt-6-luna',
                    'instructions' => $prompt,
                    'input' => $userReview,
                    'reasoning' => [
                        'effort' => 'none'
                    ],
                    'max_output_tokens' => 300,
                    'store' => false,
                ]);

            if ($response->failed()) {
                Log::warning('AI review response failed', [
                    'status' => $response->status(),
                ]);

                return $fallback;
            }

            foreach ($response->json('output', []) as $output) {
                if ($output['type'] === 'message') {
                    foreach ($output['content'] ?? [] as $content) {
                        if ($content['type'] === 'output_text') {
                            return $content['text'];
                        }
                    }
                }
            }

            return $fallback;

        } catch (ConnectionException $exception) {
            Log::error('Unable to connect to OpenAI.');

            return $fallback;
        }
    }
}