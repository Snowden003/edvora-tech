<?php

namespace App\Http\Controllers;

use App\Services\BansosChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiChatController extends Controller
{
    protected BansosChatService $chatService;

    public function __construct(BansosChatService $chatService)
    {
        $this->chatService = $chatService;
    }

    /**
     * Show dedicated full-screen AI Chat room.
     */
    public function showPage()
    {
        return view('ai.chat', [
            'user' => auth()->user(),
        ]);
    }

    /**
     * Handle AI Chat input from frontend.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
            'topic' => 'nullable|string|max:50',
            'language' => 'nullable|string|in:en,fa,auto',
            'history' => 'nullable|array',
            'history.*.role' => 'nullable|string|in:user,model,assistant',
            'history.*.text' => 'nullable|string|max:1000',
            'history.*.content' => 'nullable|string|max:1000',
        ]);

        $message = trim($validated['message']);
        $history = $validated['history'] ?? [];
        $topic = $validated['topic'] ?? 'all';

        // Automatically detect language from user's message
        $hasPersian = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $message);
        $language = $hasPersian ? 'fa' : ($validated['language'] ?? 'en');

        try {
            $result = $this->chatService->chat($message, $history, $topic, $language);

            if (!$result['success']) {
                // Return a proper error response instead of falling through to 500
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? ($language === 'fa'
                        ? 'درخواست شما پردازش نشد. لطفاً دوباره تلاش کنید.'
                        : 'Your request could not be processed. Please try again.'),
                ], 422);
            }

            $responseMessage = trim($result['message'] ?? '');
            if ($responseMessage === '') {
                $responseMessage = $language === 'fa'
                    ? 'پاسخی از دستیار هوشمند دریافت نشد. لطفاً سوال خود را دوباره مطرح بفرمایید.'
                    : 'No response received. Please try rephrasing your question.';
            }

            return response()->json([
                'success' => true,
                'message' => $responseMessage,
                'sources' => $result['sources'] ?? [],
            ]);
        } catch (\Throwable $e) {
            // Log the actual error for debugging
            \Illuminate\Support\Facades\Log::error('AI Chat Error: ' . $e->getMessage(), [
                'exception' => get_class($e),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $language === 'fa'
                    ? 'متأسفانه در پردازش درخواست شما خطایی رخ داده است. لطفاً دوباره تلاش کنید.'
                    : 'Sorry, an error occurred while processing your request. Please try again.',
                'error_debug' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
