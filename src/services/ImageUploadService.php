<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Translator;
use App\Exception\ValidationException;
use finfo;

final class ImageUploadService implements ServiceInterface
{
    public const MAX_FILE_SIZE = 2_097_152; // 2 MB
    public const TARGET_DIMENSION = 256;

    /** @var array<string, list<string>> */
    private const ALLOWED_MIME_MAP = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    private string $uploadDir;
    private string $publicUrlPrefix;
    private int $maxBytes;
    private ?Translator $translator;

    public function __construct(
        ?string $uploadDir = null,
        string $publicUrlPrefix = '/uploads/avatars',
        int $maxBytes = self::MAX_FILE_SIZE,
        ?Translator $translator = null
    ) {
        $this->uploadDir = rtrim($uploadDir ?? (dirname(__DIR__, 2) . '/public/uploads/avatars'), '/\\');
        $this->publicUrlPrefix = '/' . trim($publicUrlPrefix, '/');
        $this->maxBytes = $maxBytes;
        $this->translator = $translator;
    }

    /**
     * Waliduje przesłany plik obrazu, przeskalowuje do 256x256 (GD) i zapisuje pod losową nazwą.
     *
     * @param array<string, mixed> $file Element tablicy $_FILES['avatar']
     * @return string Publiczna ścieżka względna (np. /uploads/avatars/a1b2...png)
     * @throws ValidationException
     */
    public function uploadAvatar(array $file): string
    {
        $errorCode = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            throw $this->validationError($this->tr('profile.avatar_too_large', 'Plik przekracza maksymalny rozmiar 2 MB.'));
        }

        if ($errorCode !== UPLOAD_ERR_OK) {
            throw $this->validationError($this->tr('profile.avatar_upload_error', 'Nie udało się przesłać pliku obrazu.'));
        }

        $tmpName = isset($file['tmp_name']) ? (string) $file['tmp_name'] : '';
        $originalName = isset($file['name']) ? (string) $file['name'] : '';

        if ($tmpName === '' || !is_file($tmpName) || !is_readable($tmpName)) {
            throw $this->validationError($this->tr('profile.avatar_upload_error', 'Przesłany plik tymczasowy jest niedostępny.'));
        }

        $actualSize = filesize($tmpName);
        $reportedSize = isset($file['size']) ? (int) $file['size'] : 0;
        if ($actualSize === false || $actualSize <= 0 || $actualSize > $this->maxBytes || $reportedSize > $this->maxBytes) {
            throw $this->validationError($this->tr('profile.avatar_too_large', 'Rozmiar zdjęcia nie może przekraczać 2 MB.'));
        }

        // 1. Whitelist rozszerzeń nazwy pliku
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if ($ext === '' || !in_array($ext, $allowedExtensions, true)) {
            throw $this->validationError($this->tr('profile.avatar_invalid_type', 'Dozwolone formaty zdjęć to JPG, PNG oraz WEBP.'));
        }

        // 2. Weryfikacja rzeczywistego MIME przez finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpName);
        if (!isset(self::ALLOWED_MIME_MAP[$detectedMime])) {
            throw $this->validationError($this->tr('profile.avatar_invalid_type', 'Nieprawidłowy typ MIME pliku obrazu.'));
        }

        if (!in_array($ext, self::ALLOWED_MIME_MAP[$detectedMime], true)) {
            throw $this->validationError($this->tr('profile.avatar_invalid_type', 'Rozszerzenie pliku nie zgadza się z jego zawartością MIME.'));
        }

        // 3. Weryfikacja struktury obrazu przez getimagesize()
        $imageInfo = @getimagesize($tmpName);
        if (
            $imageInfo === false
            || !isset($imageInfo[0], $imageInfo[1], $imageInfo['mime'])
            || (int) $imageInfo[0] <= 0
            || (int) $imageInfo[1] <= 0
            || (int) $imageInfo[0] > 8192
            || (int) $imageInfo[1] > 8192
            || $imageInfo['mime'] !== $detectedMime
        ) {
            throw $this->validationError($this->tr('profile.avatar_corrupted', 'Plik nie jest prawidłowym obrazem rastrowym.'));
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0755, true) && !is_dir($this->uploadDir)) {
            throw new \RuntimeException('Nie można utworzyć katalogu uploadu avatarów.');
        }

        // 4. Unikalna nazwa z random_bytes (ignorująca nazwę użytkownika)
        $canonicalExt = match ($detectedMime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        };
        $randomFilename = bin2hex(random_bytes(16)) . '.' . $canonicalExt;
        $destinationPath = $this->uploadDir . DIRECTORY_SEPARATOR . $randomFilename;

        // 5. Przeskalowanie GD do 256x256 (center-crop) i bezpieczny zapis nowego strumienia obrazu
        $this->resizeAndSave($tmpName, $destinationPath, $detectedMime, (int) $imageInfo[0], (int) $imageInfo[1]);

        return $this->publicUrlPrefix . '/' . $randomFilename;
    }

    public function deleteOldAvatar(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        if (!str_starts_with($relativePath, $this->publicUrlPrefix . '/')) {
            return;
        }

        $basename = basename($relativePath);
        if ($basename === '' || $basename === '.' || $basename === '..') {
            return;
        }

        $candidatePath = $this->uploadDir . DIRECTORY_SEPARATOR . $basename;
        $realUploadDir = realpath($this->uploadDir);
        $realFile = realpath($candidatePath);

        if (
            $realUploadDir !== false
            && $realFile !== false
            && str_starts_with($realFile, $realUploadDir . DIRECTORY_SEPARATOR)
            && is_file($realFile)
        ) {
            @unlink($realFile);
        }
    }

    private function resizeAndSave(
        string $sourcePath,
        string $destinationPath,
        string $mime,
        int $srcWidth,
        int $srcHeight
    ): void {
        if (!extension_loaded('gd')) {
            if (!copy($sourcePath, $destinationPath)) {
                throw new \RuntimeException('Nie udało się zapisać pliku avatara.');
            }
            return;
        }

        $sourceImage = match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($sourcePath) : false,
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($sourcePath) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : null,
            default => false,
        };

        if ($sourceImage === null) {
            // Środowisko bez obsługi WebP w GD – po weryfikacji finfo + getimagesize kopiujemy bajty
            if (!copy($sourcePath, $destinationPath)) {
                throw new \RuntimeException('Nie udało się zapisać pliku avatara WEBP.');
            }
            return;
        }

        if ($sourceImage === false) {
            throw $this->validationError($this->tr('profile.avatar_corrupted', 'Nie udało się zdekodować obrazu.'));
        }

        $cropSize = min($srcWidth, $srcHeight);
        $srcX = (int) floor(($srcWidth - $cropSize) / 2);
        $srcY = (int) floor(($srcHeight - $cropSize) / 2);

        $canvas = imagecreatetruecolor(self::TARGET_DIMENSION, self::TARGET_DIMENSION);
        if ($canvas === false) {
            imagedestroy($sourceImage);
            throw new \RuntimeException('Nie udało się zainicjować bufora GD.');
        }

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            if ($transparent !== false) {
                imagefilledrectangle($canvas, 0, 0, self::TARGET_DIMENSION, self::TARGET_DIMENSION, $transparent);
            }
        }

        imagecopyresampled(
            $canvas,
            $sourceImage,
            0,
            0,
            $srcX,
            $srcY,
            self::TARGET_DIMENSION,
            self::TARGET_DIMENSION,
            $cropSize,
            $cropSize
        );

        $saved = match ($mime) {
            'image/jpeg' => imagejpeg($canvas, $destinationPath, 88),
            'image/png' => imagepng($canvas, $destinationPath, 6),
            'image/webp' => function_exists('imagewebp') ? imagewebp($canvas, $destinationPath, 88) : copy($sourcePath, $destinationPath),
            default => false,
        };

        imagedestroy($canvas);
        imagedestroy($sourceImage);

        if (!$saved) {
            throw new \RuntimeException('Nie udało się zapisać przeskalowanego avatara.');
        }
    }

    private function validationError(string $message): ValidationException
    {
        return new ValidationException(['avatar' => $message], $message);
    }

    private function tr(string $key, string $fallback): string
    {
        if ($this->translator === null) {
            return $fallback;
        }

        $translated = $this->translator->translate($key);
        return $translated === $key ? $fallback : $translated;
    }
}
