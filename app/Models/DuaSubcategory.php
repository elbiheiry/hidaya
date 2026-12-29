<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;
use App\Models\DuaSubcategory;

class DuaSubcategory extends Model {
   
    protected $primaryKey = 'id';
    public $table = "dua_subcategories";
    //public $timestamps = false;
    protected $appends = ['is_favourite'];

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = DuaSubcategory::where('id','>', 0);

        $orderby = $orderby ? $orderby : 'dua_subcategories.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->where('dua_subcategories.en_title', 'LIKE', '%' . $search . '%')
                ->orWhere('dua_subcategories.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->with('category')->orderBy($orderby, $order);
        return $response;
    }
    
    public function category() {
        return $this->BelongsTo("App\Models\DuaCategory", 'dua_category_id', 'id');
    }
    public function getAudioAttribute($value) {
        return file_checker($value, '');
    }
    public function getFileAttribute($value) {
        return file_checker($value, '');
    }
    public function getIsFavouriteAttribute()
    {
    	$user = Auth::user();
    	$count = DuaSubcategoryFavourite::where(['user_id'=>$user->id,'dua_subcategory_id'=>$this->id])->count() ?? 0;
        return $count;
    }
    public function singer(){
        return $this->belongsTo(Reciter::class,'reciter_id');
    }
}