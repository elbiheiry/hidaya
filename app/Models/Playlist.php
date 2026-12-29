<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Auth;
use App\Models\Playlist;
class Playlist extends Model
{
    protected $primaryKey = 'id';
    public $table = "playlists";
    //public $timestamps = false;

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = Playlist::where('id','>', 0);

        $orderby = $orderby ? $orderby : 'playlists.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->where('playlists.en_title', 'LIKE', '%' . $search . '%')
                ->orWhere('playlists.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function reciter(){
        return $this->belongsTo(Reciter::class);
    }
}
