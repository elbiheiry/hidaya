<?php

namespace App\Console\Commands;

use App\Jobs\UploadPlaylistAudioFile;
use App\Models\Playlist;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class TestPlaylistUpload extends Command
{
    protected $signature = 'test:playlist-upload {playlist_id} {file_path}';
    protected $description = 'Test UploadPlaylistAudioFile job';

    public function handle()
    {
        $playlist_id = $this->argument('playlist_id');
        $file_path = $this->argument('file_path');

        $this->info("Testing UploadPlaylistAudioFile job...");
        $this->info("Playlist ID: {$playlist_id}");
        $this->info("File Path: {$file_path}");

        // Validation
        if (!file_exists($file_path)) {
            $this->error("❌ File not found: {$file_path}");
            return 1;
        }

        $playlist = Playlist::find($playlist_id);
        if (!$playlist) {
            $this->error("❌ Playlist not found: {$playlist_id}");
            return 1;
        }

        $this->info("✓ File exists: " . filesize($file_path) . " bytes");
        $this->info("✓ Playlist found: {$playlist->id}");

        try {
            $this->info("\n📤 Dispatching job...");
            dispatch(new UploadPlaylistAudioFile($playlist->id, $file_path));
            $this->info("✓ Job dispatched successfully!");
            $this->info("\n📋 Check logs with: tail -f storage/logs/laravel.log");
        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return 1;
        }

        return 0;
    }
}
