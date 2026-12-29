<?php

namespace App\Models;

use App\Interfaces\HasAudio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class Song extends Model implements HasAudio
{
    protected $guarded = [];
    protected $appends = ['is_favourite'];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null)
    {
        $q = self::where('id', '>', 0);

        $orderby ??= 'songs.created_at';
        $order ??= 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('songs.en_title', 'LIKE', "%{$search}%")
                    ->orWhere('songs.ar_title', 'LIKE', "%{$search}%");
            });
        }

        return $q->orderBy($orderby, $order);
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function getFileAttribute($value)
    {
        return file_checker($value, 'audio');
    }

    public function music_album(): BelongsTo
    {
        return $this->belongsTo(MusicAlbum::class);
    }

    public function singer():BelongsTo
    {
        return $this->belongsTo(Reciter::class, 'reciter_id');
    }

    public function getIsFavouriteAttribute()
    {
        $user  = Auth::user();
        $count = SongFavourite::where(['user_id' => $user->id, 'song_id' => $this->id])->count() ?? 0;
        return $count;
    }

    public function scopeForKids($query, $for_kids = true)
    {
        return $query->whereHas('music_album', fn($q) => $q->whereForKids($for_kids));
    }

    public function audioFile(): ?string
    {
        return $this->file;
    }
}
