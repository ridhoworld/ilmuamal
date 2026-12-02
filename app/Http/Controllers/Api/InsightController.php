<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InsightController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = $user->insights();

        $countsRaw = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [
            'all' => (int) $countsRaw->sum(),
            Insight::STATUS_BELUM => (int) ($countsRaw[Insight::STATUS_BELUM] ?? 0),
            Insight::STATUS_PROSES => (int) ($countsRaw[Insight::STATUS_PROSES] ?? 0),
            Insight::STATUS_SUDAH => (int) ($countsRaw[Insight::STATUS_SUDAH] ?? 0),
        ];

        $query = $user->insights()
            ->withCount('practiceLogs')
            ->orderByDesc('is_pinned')
            ->latest('created_at')
            ->latest('id');

        if ($status && in_array($status, Insight::STATUSES, true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'data' => $query->get(),
            'counts' => $counts,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'source' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
        ], [
            'title.required' => 'Judul insight wajib diisi.',
            'title.max' => 'Judul maksimal 255 karakter.',
            'content.required' => 'Isi insight wajib diisi.',
            'source.max' => 'Sumber maksimal 100 karakter.',
            'category.max' => 'Kategori maksimal 100 karakter.',
        ]);

        $insight = $request->user()->insights()->create([
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'source' => isset($validated['source']) && trim($validated['source']) !== '' ? trim($validated['source']) : null,
            'category' => isset($validated['category']) && trim($validated['category']) !== '' ? trim($validated['category']) : null,
            'status' => Insight::STATUS_BELUM,
            'is_pinned' => false,
            'practiced_at' => null,
        ]);

        return response()->json([
            'message' => 'Insight berhasil ditambahkan.',
            'data' => $insight->fresh()->loadCount('practiceLogs'),
        ], 201);
    }

    public function show(Request $request, Insight $insight): JsonResponse
    {
        $this->ensureOwner($request, $insight);

        return response()->json([
            'data' => $insight->loadCount('practiceLogs'),
        ]);
    }

    public function update(Request $request, Insight $insight): JsonResponse
    {
        $this->ensureOwner($request, $insight);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'source' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
        ], [
            'title.required' => 'Judul insight wajib diisi.',
            'title.max' => 'Judul maksimal 255 karakter.',
            'content.required' => 'Isi insight wajib diisi.',
            'source.max' => 'Sumber maksimal 100 karakter.',
            'category.max' => 'Kategori maksimal 100 karakter.',
        ]);

        $insight->update([
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'source' => isset($validated['source']) && trim($validated['source']) !== '' ? trim($validated['source']) : null,
            'category' => isset($validated['category']) && trim($validated['category']) !== '' ? trim($validated['category']) : null,
        ]);

        return response()->json([
            'message' => 'Insight berhasil diperbarui.',
            'data' => $insight->fresh()->loadCount('practiceLogs'),
        ]);
    }

    public function updateStatus(Request $request, Insight $insight): JsonResponse
    {
        $this->ensureOwner($request, $insight);

        $validated = $request->validate([
            'status' => ['required', Rule::in(Insight::STATUSES)],
        ], [
            'status.required' => 'Status pengamalan wajib dipilih.',
            'status.in' => 'Status harus salah satu dari: belum, proses, sudah.',
        ]);

        $newStatus = $validated['status'];
        $practicedAt = $newStatus === Insight::STATUS_SUDAH ? now() : null;

        $insight->update([
            'status' => $newStatus,
            'practiced_at' => $practicedAt,
        ]);

        return response()->json([
            'message' => 'Status pengamalan berhasil diperbarui.',
            'data' => $insight->fresh()->loadCount('practiceLogs'),
        ]);
    }

    public function togglePin(Request $request, Insight $insight): JsonResponse
    {
        $this->ensureOwner($request, $insight);

        $insight->update([
            'is_pinned' => ! $insight->is_pinned,
        ]);

        return response()->json([
            'message' => $insight->is_pinned
                ? 'Insight disematkan ke atas.'
                : 'Sematkan insight dilepas.',
            'data' => $insight->fresh()->loadCount('practiceLogs'),
        ]);
    }

    public function destroy(Request $request, Insight $insight): JsonResponse
    {
        $this->ensureOwner($request, $insight);

        $insight->delete();

        return response()->json([
            'message' => 'Insight berhasil dihapus.',
        ]);
    }

    private function ensureOwner(Request $request, Insight $insight): void
    {
        if ($insight->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke insight ini.');
        }
    }
}
