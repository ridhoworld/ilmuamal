<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use App\Models\PracticeLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PracticeLogController extends Controller
{
    public function index(Request $request, Insight $insight): JsonResponse
    {
        $this->ensureOwner($request, $insight);

        $logs = $insight->practiceLogs()
            ->orderByDesc('practiced_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $logs,
        ]);
    }

    public function store(Request $request, Insight $insight): JsonResponse
    {
        $this->ensureOwner($request, $insight);

        $validated = $request->validate([
            'practiced_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'practiced_date.date' => 'Format tanggal pengamalan tidak valid.',
            'note.max' => 'Catatan pengamalan maksimal 500 karakter.',
        ]);

        $log = $insight->practiceLogs()->create([
            'user_id' => $request->user()->id,
            'practiced_date' => $validated['practiced_date'] ?? now()->toDateString(),
            'note' => isset($validated['note']) && trim($validated['note']) !== ''
                ? trim($validated['note'])
                : null,
        ]);

        // Jika status masih 'belum', otomatis naikkan ke 'proses'
        if ($insight->status === Insight::STATUS_BELUM) {
            $insight->update(['status' => Insight::STATUS_PROSES]);
        }

        return response()->json([
            'message' => 'Riwayat pengamalan berhasil dicatat.',
            'data' => $log,
            'insight' => $insight->fresh()->loadCount('practiceLogs'),
        ], 201);
    }

    public function destroy(Request $request, Insight $insight, PracticeLog $practiceLog): JsonResponse
    {
        $this->ensureOwner($request, $insight);

        if ($practiceLog->insight_id !== $insight->id) {
            abort(404, 'Riwayat pengamalan tidak ditemukan.');
        }

        $practiceLog->delete();

        return response()->json([
            'message' => 'Riwayat pengamalan berhasil dihapus.',
            'insight' => $insight->fresh()->loadCount('practiceLogs'),
        ]);
    }

    private function ensureOwner(Request $request, Insight $insight): void
    {
        if ($insight->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke insight ini.');
        }
    }
}

