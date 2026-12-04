<?php

namespace App\Support;

class SignatureValidator
{
    /**
     * Memvalidasi bahwa data tanda tangan adalah Data URL gambar Base64 (PNG atau SVG seeder) yang aman dan tidak kosong.
     */
    public static function isValid(?string $dataUrl): bool
    {
        if (!is_string($dataUrl)) {
            return false;
        }

        $trimmed = trim($dataUrl);
        if ($trimmed === '') {
            return false;
        }

        if (preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=]{30,})$/', $trimmed, $matches) === 1) {
            $decoded = base64_decode($matches[1], true);
            if ($decoded === false || strlen($decoded) < 20 || strlen($decoded) > 65536) {
                return false;
            }
            // Cek magic bytes PNG (\x89PNG)
            return str_starts_with($decoded, "\x89PNG");
        }

        if (preg_match('/^data:image\/svg\+xml;base64,([A-Za-z0-9+\/=]{30,})$/', $trimmed, $matches) === 1) {
            $decoded = base64_decode($matches[1], true);
            if ($decoded === false || strlen($decoded) < 20 || strlen($decoded) > 65536) {
                return false;
            }
            // Tolak SVG yang mengandung tag script atau event handler inline
            if (preg_match('/<\s*script|on[a-z]+\s*=/i', $decoded) === 1) {
                return false;
            }

            return str_contains($decoded, '<svg');
        }

        return false;
    }
}
