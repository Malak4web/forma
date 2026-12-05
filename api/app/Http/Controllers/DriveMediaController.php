<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DriveMediaController extends Controller
{
    /**
     * Stream a public Google Drive MP4 through same-origin with full HTTP Range (206) support.
     * Videos stay hosted on Google Drive; each file is cached in private storage on first play
     * so browsers (including iOS Safari) can loop seamlessly without CORS/CORP blocks.
     */
    public function __invoke(string $id): BinaryFileResponse
    {
        $dir = storage_path('app/private/drive-cache');
        $path = $dir.'/'.$id.'.mp4';

        if (! is_file($path) || filesize($path) < 1024) {
            File::ensureDirectoryExists($dir);
            $tmp = $path.'.'.bin2hex(random_bytes(6)).'.tmp';

            try {
                $response = Http::timeout(25)
                    ->connectTimeout(10)
                    ->withHeaders(['User-Agent' => 'FORMA-Media/1.0'])
                    ->withOptions(['sink' => $tmp])
                    ->get("https://drive.usercontent.google.com/download?id={$id}&export=download");

                if (! $response->successful() || ! is_file($tmp) || filesize($tmp) < 1024) {
                    @unlink($tmp);
                    abort($response->status() === 404 ? 404 : 502);
                }

                $contentType = strtolower((string) $response->header('Content-Type'));
                $head = (string) file_get_contents($tmp, false, null, 0, 16);
                $isVideo = str_starts_with($contentType, 'video/') || str_contains($head, 'ftyp');

                if (! $isVideo) {
                    @unlink($tmp);
                    abort(502);
                }

                @rename($tmp, $path);
            } catch (\Throwable $e) {
                @unlink($tmp);
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                    throw $e;
                }
                abort(502);
            }
        }

        return response()->file($path, [
            'Content-Type' => 'video/mp4',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
