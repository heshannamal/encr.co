<?php

declare(strict_types=1);

namespace App\Services\Files;

use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\Session\Session;
use League\Flysystem\FileAttributes;

final class GoogleDriveFileService
{
    private const EXTENSIONS = [
        'documents' => ['doc', 'docx', 'ttf', 'xls', 'xlsx', 'xlsm', 'csv'],
        'images' => ['jpg', 'jpeg', 'png'],
        'videos' => ['mp4', 'mkv', 'avi'],
        'audio' => ['mp3', 'wav'],
        'zip_files' => ['zip', '7zip', '7z', 'rar'],
    ];

    public function listing(string $category, Session $session, int $userId): array
    {
        abort_unless(isset(self::EXTENSIONS[$category]), 404);
        $disk = Storage::disk('google');
        $files = [];
        $mapping = [];

        foreach ($disk->getDriver()->listContents('', true) as $item) {
            if (! $item instanceof FileAttributes) {
                continue;
            }

            $metadata = $item->extraMetadata();
            $name = (string) ($metadata['name'] ?? basename($item->path()));
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if (! in_array($extension, self::EXTENSIONS[$category], true)) {
                continue;
            }

            $token = hash('sha256', $item->path());
            $mapping[$token] = ['path' => $item->path(), 'name' => $name];
            $files[] = (object) [
                'file_no' => $token,
                'name' => $name,
                'extension' => $extension,
                'timestamp' => $item->lastModified(),
                'mimetype' => $item->mimeType(),
                'size' => $item->fileSize(),
                'url' => url('file_management/images/download/'.$token),
            ];
        }

        $session->put('file_catalog.'.$userId.'.'.$category, $mapping);

        return $files;
    }

    public function download(string $token, Session $session, int $userId)
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/D', $token) === 1, 404);

        foreach (array_keys(self::EXTENSIONS) as $category) {
            $file = $session->get('file_catalog.'.$userId.'.'.$category.'.'.$token);
            if (is_array($file)) {
                $disk = Storage::disk('google');
                abort_unless($disk->fileExists($file['path']), 404);

                return $disk->download($file['path'], $file['name']);
            }
        }

        abort(404);
    }
}
