<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;
use App\Models\DuaCategory;

class DuaCategory extends Model {
   
    protected $primaryKey = 'id';
    public $table = "dua_categories";
    //public $timestamps = false;

    public function getModel($limit=null, $offset=null, $search=null, $orderby=null, $order=null) {
        $q = DuaCategory::where('id','>', 0);

        $orderby = $orderby ? $orderby : 'dua_categories.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function($query) use ($search) {
                $query->where('dua_categories.en_title', 'LIKE', '%' . $search . '%')
                ->orWhere('dua_categories.ar_title', 'LIKE', '%' . $search . '%');
            });
        }

        $response = $q->orderBy($orderby, $order);
        return $response;
    }
    public function getImageAttribute($value) {
        return file_checker($value, '');
    }
    public function favorite() {
        return $this->hasMany("\App\Models\DuaSubcategoryFavourite", 'dua_category_id', 'id')->where('user_id',Auth::user()->id);
    }
    public function subcategory() {
        return $this->hasMany("\App\Models\DuaSubcategory", 'dua_category_id', 'id');
    }
}