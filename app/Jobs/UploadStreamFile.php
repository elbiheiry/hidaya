<?php

namespace App\Jobs;

use App\Lib\AzuraRadio;
use App\Models\AthkarSubcategory;
use App\Models\DuaSubcategory;
use App\Models\ReciterChapter;
use App\Models\ReciterVerse;
use App\Models\Song;
use App\Models\Stream;
use App\Models\User;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;

class UploadStreamFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Batchable;

    /**
     * Create a new job instance.
     */
    public function __construct(public $station_id, public $songIdArray, public Stream $stream)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {

        foreach ($this->songIdArray as $index => $object) {
            if ($index == 'quran_streaming_id' && ($object != "" && $object != null)) {
                // Handle QuranStreaming module
                $quranStreamingIdsArray = explode(',', $object);
                foreach ($quranStreamingIdsArray as $quranStreamingId) {
                    $reciterChapter = ReciterChapter::find($quranStreamingId);

                    $audio = file_get_contents($reciterChapter->file);
                    $mp3_encoded = base64_encode($audio);

                    $param = ['file' => $mp3_encoded, 'path' => str_replace('verses/', '', $reciterChapter->audio)];
                    $file = AzuraRadio::saveSong($this->station_id, $param);

                    if ($file != null) {
                        AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => []]);
                    }
                }
            }

            if ($index == 'quran_id' && ($object != "" && $object != null)) {
                // Handle Quran module
                $quranIdsArray = explode(',', $object);
                foreach ($quranIdsArray as $quranId) {
                    $reciterVerse = ReciterVerse::find($quranId);

                    $audio = file_get_contents($reciterVerse->file);
                    $mp3_encoded = base64_encode($audio);

                    $param = ['file' => $mp3_encoded, 'path' => str_replace('verses/', '', $reciterVerse->audio)];

                    $file = AzuraRadio::saveSong($this->station_id, $param);

                    if ($file != null) {
                        AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => []]);
                    }
                }
            }

            if ($index == 'dua_id' && ($object != "" && $object != null)) {
                // Handle Dua module
                $duaIdsArray = explode(',', $object);
                foreach ($duaIdsArray as $duaId) {
                    $duaSubcategory = DuaSubcategory::find($duaId);

                    $audio = file_get_contents($duaSubcategory->audio);
                    $mp3_encoded = base64_encode($audio);

                    $param = ['file' => $mp3_encoded, 'path' => str_replace('dua_subcategory/', '', $duaSubcategory->audio)];
                    $file = AzuraRadio::saveSong($this->station_id, $param);

                    if ($file != null) {
                        AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => []]);
                    }
                }
            }

            if ($index == 'athkar_id' && ($object != "" && $object != null)) {
                // Handle Athkar module
                $athkarIdsArray = explode(',', $object);
                foreach ($athkarIdsArray as $athkarId) {

                    $athkarSubcategory = AthkarSubcategory::find($athkarId);

                    $audio = file_get_contents($athkarSubcategory->audio);
                    $mp3_encoded = base64_encode($audio);

                    $param = ['file' => $mp3_encoded, 'path' => str_replace('athkar_subcategory/', '', $athkarSubcategory->audio)];
                    $file = AzuraRadio::saveSong($this->station_id, $param);

                    if ($file != null) {
                        AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => []]);
                    }
                }
            }

            if ($index == 'anasheed_id' && ($object != "" && $object != null)) {
                // Handle Anasheed module
                $anasheedIdsArray = explode(',', $object);
                foreach ($anasheedIdsArray as $anasheedId) {

                    $anasheed = Song::find($anasheedId);

                    $audio = file_get_contents($anasheed->file);
                    $mp3_encoded = base64_encode($audio);

                    $param = ['file' => $mp3_encoded, 'path' => str_replace('songs/', '', $anasheed->file)];

                    $file = AzuraRadio::saveSong($this->station_id, $param);

                    if ($file != null) {
                        AzuraRadio::attachSong($this->station_id, $file->id, ['playlist' => []]);
                    }
                }
            }
        }

        $this->stream->song_uploaded = true;
        $this->stream->save();
    }
}
