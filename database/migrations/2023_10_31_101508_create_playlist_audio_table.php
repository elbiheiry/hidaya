<?php

use App\Models\Playlist;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePlaylistAudioTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('playlist_audio', function (Blueprint $table) {
            $table->id();
            $table->integer('playlist_id');
            $table->foreign('playlist_id')->references('id')->on('playlists')->cascadeOnDelete();
            $table->morphs('audio');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('playlist_audio');
    }
}
