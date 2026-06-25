<?php

declare(strict_types=1);

namespace App\Services\Communication;

final class MediaService
{
    public static function voiceDir(int $userId): string
    {
        return dirname(__DIR__, 3) . '/storage/uploads/comm/voice/' . $userId;
    }

    public static function absolutePath(string $relativePath): string
    {
        $relativePath = ltrim(str_replace(['\\', '..'], ['/', ''], $relativePath), '/');

        return dirname(__DIR__, 3) . '/storage/uploads/' . $relativePath;
    }

    public static function relativeVoicePath(int $userId, string $filename): string
    {
        return 'comm/voice/' . $userId . '/' . $filename;
    }

    /**
     * @param array<string, mixed> $file
     * @return array{success: bool, error?: string, path?: string, mime?: string}
     */
    public static function saveVoiceUpload(array $file, int $userId, int $threadId): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $mime = (string) ($file['type'] ?? 'audio/webm');
        $ext = str_contains($mime, 'ogg') ? 'ogg' : (str_contains($mime, 'mp4') ? 'm4a' : 'webm');
        $filename = 'voice_' . $threadId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dir = self::voiceDir($userId);

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $dest = $dir . '/' . $filename;
        if (!move_uploaded_file($tmp, $dest)) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        return [
            'success' => true,
            'path' => self::relativeVoicePath($userId, $filename),
            'mime' => $mime,
        ];
    }

    public static function mediaUrl(string $baseApiUrl, int $messageId): string
    {
        return rtrim($baseApiUrl, '?&') . (str_contains($baseApiUrl, '?') ? '&' : '?') . 'action=media&id=' . $messageId;
    }
}
