<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Auth;
class Reciter extends Model
{
    protected $guarded = [];
    protected $appends = ['is_following','no_of_following'];

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = self::where('id','>', 0);

        $orderby = $orderby ? $orderby : 'reciters.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->where('reciters.en_title', 'LIKE', '%' . $search . '%')
                ->orWhere('reciters.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    public function getImageAttribute($value) {
        return file_checker($value, 'avatar');
    }
    public function getIsFollowingAttribute()
    {
    	$user = Auth::user();
    	$count = ReciterFollower::where(['user_id'=>$user->id,'reciter_id'=>$this->id])->count() ?? 0;
        return $count;
    }
    public function getNoOfFollowingAttribute()
    {
    	$count = ReciterFollower::where(['reciter_id'=>$this->id])->count() ?? 0;
        return $count;
    }
}
