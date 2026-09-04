<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AudioProxyController extends Controller
{
    public function pronounce(Request $request): Response
    {
        $validated = $request->validate([
            'word' => 'required|string|max:500',
            'accent' => 'nullable|string|in:us,uk',
        ]);

        $word = strtolower(trim($validated['word']));
        $accent = strtolower($validated['accent'] ?? 'us');

        // Sanitasi nama file cache (gunakan hash jika panjang agar aman di filesystem)
        $cleanWord = preg_replace('/[^a-z0-9_\-]/', '_', $word);
        if (strlen($cleanWord) > 40) {
            $prefix = substr($cleanWord, 0, 40);
            $hash = md5($word);
            $fileName = "audio/{$accent}_{$prefix}_{$hash}.mp3";
        } else {
            $fileName = "audio/{$accent}_{$cleanWord}.mp3";
        }

        // 1. Cek apakah file audio sudah ada di storage lokal
        if (Storage::disk('local')->exists($fileName)) {
            $path = Storage::disk('local')->path($fileName);

            return response()->file($path, [
                'Content-Type' => 'audio/mpeg',
                'Cache-Control' => 'public, max-age=31536000',
            ]);
        }

        // 2. Jika belum ada, unduh dari Google TTS API di sisi server
        $lang = $accent === 'uk' ? 'en-GB' : 'en-US';
        $url = 'https://translate.google.com/translate_tts?ie=UTF-8&tl=' . $lang . '&client=tw-ob&q=' . urlencode($word);

        try {
            $response = Http::timeout(8)
                ->withUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36')
                ->get($url);

            if ($response->successful() && strlen($response->body()) > 100) {
                // Simpan ke storage lokal
                Storage::disk('local')->put($fileName, $response->body());
                $path = Storage::disk('local')->path($fileName);

                return response()->file($path, [
                    'Content-Type' => 'audio/mpeg',
                    'Cache-Control' => 'public, max-age=31536000',
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'error' => 'Audio pronunciation unavailable for this word.',
        ], 404);
    }
}
