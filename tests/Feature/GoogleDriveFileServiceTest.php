<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Files\GoogleDriveFileService;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class GoogleDriveFileServiceTest extends TestCase
{
    private Store $catalogSession;
    private GoogleDriveFileService $service;

    protected function setUp(): void
    {
        parent::setUp();

        self::assertSame('testing', app()->environment());
        Storage::fake('google');
        $this->catalogSession = new Store('file-catalog-test', new ArraySessionHandler(120));
        $this->service = app(GoogleDriveFileService::class);
    }

    public function test_category_filters_files_case_insensitively(): void
    {
        $disk = Storage::disk('google');
        $disk->put('nested/Photo.JPG', 'image');
        $disk->put('report.csv', 'report');
        $disk->put('movie.mp4', 'video');
        $disk->put('music.wav', 'audio');
        $disk->put('archive.7z', 'archive');

        foreach ([
            'images' => 'Photo.JPG',
            'documents' => 'report.csv',
            'videos' => 'movie.mp4',
            'audio' => 'music.wav',
            'zip_files' => 'archive.7z',
        ] as $category => $name) {
            $files = $this->service->listing($category, $this->catalogSession, 1);
            self::assertCount(1, $files);
            self::assertSame($name, $files[0]->name);
        }
    }

    public function test_download_identifier_is_not_changed_by_new_files(): void
    {
        $disk = Storage::disk('google');
        $disk->put('z.csv', 'expected file');
        $file = $this->service->listing('documents', $this->catalogSession, 1)[0];

        $disk->put('a.csv', 'different file');
        $response = $this->service->download($file->file_no, $this->catalogSession, 1);

        ob_start();
        try {
            $response->sendContent();
            self::assertSame('expected file', ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }

    public function test_download_is_rejected_for_another_user_or_session(): void
    {
        Storage::disk('google')->put('report.csv', 'private');
        $file = $this->service->listing('documents', $this->catalogSession, 1)[0];
        $otherSession = new Store('other-session', new ArraySessionHandler(120));

        foreach ([[$this->catalogSession, 2], [$otherSession, 1]] as [$session, $userId]) {
            try {
                $this->service->download($file->file_no, $session, $userId);
                self::fail('Expected an unavailable download.');
            } catch (HttpException $exception) {
                self::assertSame(404, $exception->getStatusCode());
            }
        }
    }

    public function test_deleted_file_is_rejected(): void
    {
        Storage::disk('google')->put('report.csv', 'report');
        $file = $this->service->listing('documents', $this->catalogSession, 1)[0];
        Storage::disk('google')->delete('report.csv');

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(0);
        $this->service->download($file->file_no, $this->catalogSession, 1);
    }

    public function test_legacy_numeric_index_is_rejected(): void
    {
        $this->expectException(HttpException::class);
        $this->service->download('0', $this->catalogSession, 1);
    }
}
