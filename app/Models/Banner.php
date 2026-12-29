<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    
    protected $guarded = [];

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = self::select('banners.*')->where('banners.id','>', 0);
        
        $orderby = $orderby ? $orderby : 'created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            
            $q->where(function($query) use ($search) {
                //$query->where('music_album.en_title', 'LIKE', '%' . $search . '%')
                //->orWhere('music_album.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    public function getImageAttribute($value) {
        return file_checker($value, 'avatar');
    }
    
}
