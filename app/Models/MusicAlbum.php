<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Auth;

class MusicAlbum extends Model
{
    public $table= "music_album";
    protected $guarded = [];

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = self::where('id','>', 0);

        $orderby = $orderby ? $orderby : 'music_album.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->where('music_album.en_title', 'LIKE', '%' . $search . '%')
                ->orWhere('music_album.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    public function getImageAttribute($value) {
        return file_checker($value, 'avatar');
    }

    public function favorite() {
        return $this->hasMany("\App\Models\SongFavourite", 'music_album_id', 'id')->where('user_id',Auth::user()->id);
    }

    public function songs(){
		return $this->hasMany(Song::class);
	}
}
