<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Insight;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->apiKey = (string) config('services.gemini.api_key', '');
        $this->model = (string) config('services.gemini.model', 'gemini-flash-lite-latest');
    }

    /**
     * @return array{title: string, category: string, content: string}
     */
    public function assistNote(string $rawNote, ?string $source = null): array
    {
        $sourceContext = $source ? "Sumber kajian/buku: {$source}\n" : '';
        $categoryList = Category::query()->orderBy('name')->pluck('name')->all();
        $categoryHint = ! empty($categoryList)
            ? implode(', ', $categoryList)
            : "Akhlak, Ibadah, Muamalah, Aqidah, Al-Qur'an, Sirah";

        $prompt = <<<PROMPT
Anda adalah asisten catatan keilmuan Islam untuk aplikasi "Ilmu&Amal".
Tugas Anda: rapikan catatan kajian/bacaan mentah berikut menjadi catatan yang ringkas, jelas, dan mudah diamalkan dalam Bahasa Indonesia.

{$sourceContext}Catatan mentah pengguna:
{$rawNote}

Kembalikan HANYA JSON valid dengan struktur persis seperti ini:
{
  "title": "Judul singkat dan jelas (maksimal 80 karakter)",
  "category": "Pilih salah satu yang paling cocok dari: {$categoryHint} (atau 1 kata kategori singkat jika tidak ada yang cocok)",
  "content": "Ringkasan inti ilmu yang rapi (1-2 paragraf singkat), diikuti bagian 'Langkah Pengamalan:' berisi 3 poin praktis bernomor."
}
PROMPT;

        $text = $this->generateText($prompt, expectJson: true);
        $decoded = $this->decodeJsonPayload($text);

        if (! is_array($decoded) || empty($decoded['title']) || empty($decoded['content'])) {
            throw new RuntimeException('Respons AI tidak dapat diproses. Silakan coba lagi.');
        }

        return [
            'title' => trim((string) $decoded['title']),
            'category' => trim((string) ($decoded['category'] ?? 'Akhlak')),
            'content' => trim((string) $decoded['content']),
        ];
    }

    /**
     * @return array{reflection: string, steps: list<string>}
     */
    public function practiceTips(Insight $insight): array
    {
        $sourceLine = $insight->source ? "Sumber: {$insight->source}\n" : '';
        $categoryLine = $insight->category ? "Kategori: {$insight->category}\n" : '';

        $prompt = <<<PROMPT
Anda adalah pendamping pengamalan ilmu untuk aplikasi "Ilmu&Amal".
Bantu pengguna agar ilmu berikut benar-benar bisa diamalkan secara konsisten dalam keseharian (Bahasa Indonesia yang hangat, lembut, dan praktis).

Judul: {$insight->title}
{$sourceLine}{$categoryLine}Status saat ini: {$insight->status}
Isi catatan:
{$insight->content}

Kembalikan HANYA JSON valid dengan struktur persis seperti ini:
{
  "reflection": "1-2 kalimat pengingat/motivasi singkat yang menyentuh hati agar bersemangat mengamalkan ilmu ini.",
  "steps": [
    "Langkah praktis ke-1 yang mudah dimulai hari ini",
    "Langkah praktis ke-2 untuk menjaga konsistensi",
    "Langkah praktis ke-3 sebagai evaluasi diri"
  ]
}
PROMPT;

        $text = $this->generateText($prompt, expectJson: true);
        $decoded = $this->decodeJsonPayload($text);

        if (! is_array($decoded) || empty($decoded['steps']) || ! is_array($decoded['steps'])) {
            throw new RuntimeException('Respons AI tidak dapat diproses. Silakan coba lagi.');
        }

        $steps = array_values(array_filter(
            array_map(static fn ($s) => trim((string) $s), $decoded['steps']),
            static fn ($s) => $s !== ''
        ));

        return [
            'reflection' => trim((string) ($decoded['reflection'] ?? 'Semoga Allah memudahkan kita mengamalkan ilmu ini dengan istiqamah.')),
            'steps' => $steps,
        ];
    }

    private function generateText(string $prompt, bool $expectJson = false): string
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY belum dikonfigurasi di server.');
        }

        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            urlencode($this->model)
        );

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.4,
                ...($expectJson ? ['responseMimeType' => 'application/json'] : []),
            ],
        ];

        $response = Http::timeout(25)
            ->withHeaders([
                'x-goog-api-key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post($url, $payload);

        if (! $response->successful()) {
            $errMsg = $response->json('error.message') ?? 'Layanan AI sedang sibuk.';
            throw new RuntimeException("Gagal menghubungi AI: {$errMsg}");
        }

        $text = $response->json('candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('AI tidak mengembalikan jawaban.');
        }

        return trim($text);
    }

    private function decodeJsonPayload(string $raw): ?array
    {
        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
        $decoded = json_decode((string) $cleaned, true);

        return is_array($decoded) ? $decoded : null;
    }
}

