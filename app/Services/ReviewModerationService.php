<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ReviewModerationService
{
      /**
       * Memeriksa teks ulasan dan foto (jika ada).
       * Mengembalikan:
       * - action: 'approve' | 'flag' | 'reject'
       * - message: pesan ke pembeli (jika reject)
       * - note: catatan internal untuk admin
       */
      public function evaluate(?string $comment, ?string $storedImagePath = null): array
      {
            $text = trim((string) $comment);

            // 1. Lapis 1A: Filter Teks Berbasis Batas Kata Utuh & Anti-Spam
            if ($text !== '') {
                  // Tolak tautan URL atau nomor HP iklan
                  if (preg_match('/(https?:\/\/|www\.|wa\.me\/|bit\.ly\/)/i', $text)) {
                        return [
                              'action' => 'reject',
                              'message' => 'Ulasan tidak boleh berisi tautan atau alamat website.',
                              'note' => 'Ditolak otomatis: mengandung tautan',
                        ];
                  }

                  // Normalisasi huruf berulang berlebihan (misal: "anjiiinggg" -> "anjing")
                  $normalizedText = preg_replace('/(.)\1{2,}/u', '$1', mb_strtolower($text));

                  $blockedWords = config('moderation.blocked_words', []);
                  foreach ($blockedWords as $badWord) {
                        $pattern = '/\b' . preg_quote(mb_strtolower($badWord), '/') . '\b/u';
                        if (preg_match($pattern, $normalizedText)) {
                              return [
                                    'action' => 'reject',
                                    'message' => 'Mohon gunakan bahasa yang sopan dalam memberikan ulasan produk.',
                                    'note' => "Ditolak otomatis: terdeteksi kata tidak pantas ({$badWord})",
                              ];
                        }
                  }

                  // Deteksi spam karakter acak berulang -> karantina halus (flagged)
                  if (preg_match('/(.)\1{7,}/u', $text) || preg_match('/08[0-9]{8,12}/', $text)) {
                        return [
                              'action' => 'flag',
                              'message' => null,
                              'note' => 'Ditahan otomatis: pola teks mencurigakan (perlu tinjauan admin)',
                        ];
                  }
            }

            // 2. Lapis 1B: Pemeriksaan Visual Foto Ulasan (Opsional jika GEMINI_API_KEY diisi)
            if ($storedImagePath && Storage::disk('public')->exists($storedImagePath)) {
                  $visionResult = $this->checkImageWithGemini($storedImagePath);
                  if ($visionResult['status'] === 'unsafe') {
                        return [
                              'action' => 'flag',
                              'message' => null,
                              'note' => 'Foto ditahan otomatis oleh filter AI: ' . ($visionResult['reason'] ?? 'Konten visual perlu dicek admin'),
                        ];
                  }
            }

            return [
                  'action' => 'approve',
                  'message' => null,
                  'note' => null,
            ];
      }

      private function checkImageWithGemini(string $storedImagePath): array
      {
            $apiKey = config('moderation.gemini_api_key');
            if (empty($apiKey)) {
                  return ['status' => 'skipped'];
            }

            try {
                  $fullPath = Storage::disk('public')->path($storedImagePath);
                  $imageBytes = @file_get_contents($fullPath);
                  if (! $imageBytes) {
                        return ['status' => 'skipped'];
                  }

                  $mimeType = @mime_content_type($fullPath) ?: 'image/jpeg';
                  $base64Image = base64_encode($imageBytes);
                  $model = config('moderation.gemini_model', 'gemini-2.5-flash');
                  $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

                  $prompt = 'Anda adalah moderator foto ulasan toko kelontong/sembako. Periksa apakah foto ini aman untuk ditampilkan ke publik (tidak mengandung ketelanjangan/NSFW, kekerasan/darah, atau konten menjijikkan/ilegal). Jawab HANYA dengan JSON murni tanpa markdown: {"safe": true, "reason": ""} atau {"safe": false, "reason": "alasan singkat bahasa Indonesia"}.';

                  $response = Http::timeout(4)->post($url, [
                        'contents' => [
                              [
                                    'parts' => [
                                          ['text' => $prompt],
                                          [
                                                'inline_data' => [
                                                      'mime_type' => $mimeType,
                                                      'data' => $base64Image,
                                                ],
                                          ],
                                    ],
                              ],
                        ],
                  ]);

                  if (! $response->successful()) {
                        return ['status' => 'skipped'];
                  }

                  $rawText = data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                  $cleanJson = trim(preg_replace('/^```json|```$/m', '', $rawText));
                  $parsed = json_decode($cleanJson, true);

                  if (is_array($parsed) && array_key_exists('safe', $parsed) && $parsed['safe'] === false) {
                        return [
                              'status' => 'unsafe',
                              'reason' => (string) ($parsed['reason'] ?? 'Konten visual tidak pantas'),
                        ];
                  }

                  return ['status' => 'safe'];
            } catch (\Throwable) {
                  // Jika jaringan lambat/error, tetap loloskan dengan aman agar pembeli tidak terhambat
                  return ['status' => 'skipped'];
            }
      }
}