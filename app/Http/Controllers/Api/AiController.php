<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class AiController extends Controller
{
    public function __construct(private readonly GeminiService $gemini)
    {
    }

    public function assistNote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'raw_note' => ['required', 'string', 'min:10', 'max:5000'],
            'source' => ['nullable', 'string', 'max:100'],
        ], [
            'raw_note.required' => 'Tulis dulu catatan mentah atau isi ilmu yang ingin dirapikan.',
            'raw_note.min' => 'Catatan minimal 10 karakter agar AI dapat merapikannya.',
            'raw_note.max' => 'Catatan maksimal 5000 karakter.',
        ]);

        try {
            $result = $this->gemini->assistNote(
                $validated['raw_note'],
                $validated['source'] ?? null,
            );

            return response()->json([
                'message' => 'Catatan berhasil dirapikan oleh AI.',
                'data' => $result,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function practiceTips(Request $request, Insight $insight): JsonResponse
    {
        if ($insight->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke insight ini.');
        }

        try {
            $result = $this->gemini->practiceTips($insight);

            return response()->json([
                'message' => 'Saran pengamalan berhasil dibuat oleh AI.',
                'data' => $result,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }
    }
}

