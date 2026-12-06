<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SiteChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SiteChatController extends Controller
{
    public function __invoke(Request $request, SiteChatService $chat): JsonResponse
    {
        $validated = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:12'],
            'messages.*.role' => ['required', 'string', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:2000'],
            'page' => ['required', 'string', 'max:2048'],
        ]);

        $messages = array_slice($validated['messages'], -12);
        if (end($messages)['role'] !== 'user') {
            throw ValidationException::withMessages([
                'messages' => ['The most recent message must be from the user.'],
            ]);
        }

        try {
            return response()->json([
                'reply' => $chat->reply($messages, $validated['page']),
            ]);
        } catch (RuntimeException $exception) {
            Log::error('Site chat request failed.', [
                'provider' => config('services.chat.provider'),
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => __('chat.error'),
            ], 503);
        }
    }
}
