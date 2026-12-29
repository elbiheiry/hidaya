<?php

namespace App\Jobs;

use App\Lib\AzuraRadio;
use App\Models\Playlist;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UploadPlaylistAudioFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    public $timeout = 7200; // 2 hours for very large files
    public $tries = 3;
    public $backoff = [60, 300, 900];

    public function __construct(
        public Playlist $playlist,
        public $file
    ) {
        //
    }

    public function handle(): void
    {
        // Disable Telescope for this job to avoid DB timeout issues
        if (class_exists('Laravel\Telescope\Telescope')) {
            \Laravel\Telescope\Telescope::stopRecording();
        }

        try {
            // Reconnect to database at the start
            DB::reconnect();

            $station_id = $this->playlist->station_id;
            $tempFile = null;
            $isRemoteUrl = filter_var($this->file, FILTER_VALIDATE_URL);

            if ($isRemoteUrl) {
                $tempFile = $this->downloadRemoteFile($this->file);
                if (!$tempFile || !file_exists($tempFile)) {
                    return;
                }
            } else {
                if (!file_exists($this->file)) {
                    return;
                }
                $tempFile = $this->file;
            }

            if (!file_exists($tempFile)) {
                return;
            }

            // Reconnect before uploading (in case download took too long)
            DB::reconnect();

            $this->uploadToAzuraRadio($station_id, $tempFile);

            // Clean up temp file
            if ($isRemoteUrl && $tempFile && file_exists($tempFile)) {
                @unlink($tempFile);
            }
        } catch (\Exception $e) {
            Log::error('UploadPlaylistAudioFile error: ' . $e->getMessage());
            throw $e;
        }
    }

    private function downloadRemoteFile(string $url): ?string
    {
        $tempFile = storage_path('app/temp/' . uniqid() . '.mp3');
        $tempDir = dirname($tempFile);

        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 300,
                'user_agent' => 'Laravel AudioUpload',
            ],
            'https' => [
                'timeout' => 300,
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);

        $sourceHandle = @fopen($url, 'rb', false, $context);
        if (!$sourceHandle) {
            return null;
        }

        $destHandle = @fopen($tempFile, 'wb');
        if (!$destHandle) {
            fclose($sourceHandle);
            return null;
        }

        $chunkSize = 1024 * 1024; // 1MB chunks
        while (!feof($sourceHandle)) {
            $chunk = fread($sourceHandle, $chunkSize);
            if ($chunk === false) {
                break;
            }
            fwrite($destHandle, $chunk);
        }

        fclose($sourceHandle);
        fclose($destHandle);

        return file_exists($tempFile) && filesize($tempFile) > 0 ? $tempFile : null;
    }

    private function uploadToAzuraRadio(int $station_id, string $filePath): void
    {
        // Reconnect before reading file
        DB::reconnect();

        $fileHandle = fopen($filePath, 'rb');
        $base64Content = '';
        $chunkSize = 3 * 1024 * 1024; // Keep non-final chunks aligned to base64's three-byte groups.

        while (!feof($fileHandle)) {
            $chunk = fread($fileHandle, $chunkSize);
            if ($chunk !== false) {
                $base64Content .= base64_encode($chunk);
            }

            // Reconnect periodically during large file processing
            DB::reconnect();
        }

        fclose($fileHandle);

        $radio_song = AzuraRadio::saveSong($station_id, [
            'file' => $base64Content,
            'path' => time() . '.mp3',
        ]);

        if (isset($radio_song->id)) {
            AzuraRadio::attachSong($this->playlist->station_id, $radio_song->id, ['playlist' => [$this->playlist->playlist_id]]);
        }
    }
}
