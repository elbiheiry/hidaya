<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Auth;
class Song extends Model
{
    protected $guarded = [];
    protected $appends = ['is_favourite'];

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = self::where('id','>', 0);

        $orderby = $orderby ? $orderby : 'songs.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->where('songs.en_title', 'LIKE', '%' . $search . '%')
                ->orWhere('songs.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    public function getImageAttribute($value) {
        return file_checker($value, 'avatar');
    }
    public function getFileAttribute($value) {
        return file_checker($value, 'audio');
    }
    public function music_album()
    {
        return $this->belongsTo(MusicAlbum::class);
    }
    public function singer()
    {
        return $this->belongsTo(Reciter::class,'reciter_id');
    }
    public function getIsFavouriteAttribute()
    {
    	$user = Auth::user();
    	$count = SongFavourite::where(['user_id'=>$user->id,'song_id'=>$this->id])->count() ?? 0;
        return $count;
    }
}
