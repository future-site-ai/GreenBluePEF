<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class CardPhotoUploader
{
    private const MAX_SIZE = 5 * 1024 * 1024; // 5MB
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public function __construct(
        private readonly string $cardsDirectory
    ) {
    }

    public function upload(UploadedFile $file): string
    {
        if ($file->getSize() > self::MAX_SIZE) {
            throw new \InvalidArgumentException('File size must not exceed 5MB.');
        }

        $mime = $file->getMimeType();
        if (!in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new \InvalidArgumentException('Invalid file type. Allowed: JPEG, PNG, GIF, WebP.');
        }

        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => $file->guessExtension() ?? 'jpg',
        };

        $filename = sprintf('%s_%s.%s', uniqid('card_', true), bin2hex(random_bytes(4)), $ext);

        if (!is_dir($this->cardsDirectory)) {
            mkdir($this->cardsDirectory, 0755, true);
        }

        $file->move($this->cardsDirectory, $filename);

        return $filename;
    }

    public function delete(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $path = $this->cardsDirectory . '/' . $filename;
        if (is_file($path)) {
            unlink($path);
        }
    }

    public function getPublicPath(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }

        return '/uploads/cards/' . $filename;
    }
}
