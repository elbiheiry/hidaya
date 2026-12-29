<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Input;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Storage,
    Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Models\User;
use App\Models\AthkarCategory;
use App\Models\AthkarSubcategory;
use App\Models\AthkarSubcategoryFavourite;


class AthkarController extends ApiController {

    public function __construct() {
        if (isset(getallheaders()['lang']))
            \App::setLocale(getallheaders()['lang']);
        elseif(isset(getallheaders()['Lang']))
            \App::setLocale(getallheaders()['Lang']);
    }

    public function getAthkarCategory(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = \App::getLocale();
                $select_fields = "id,".$locale."_title as title,image";
                $for_kids = isset($input['for_kids'])?$input['for_kids']:0;
                $athkars = AthkarCategory::selectRaw($select_fields)->where('status',1)->where('for_kids',$for_kids)->orderBy('id','asc')->withCount('favorite','subcategory')->paginate(20);
                if (isset($athkars[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.athkar.success');
                    $this->data = $athkars;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.athkar.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
    public function getAthkarSubCategory(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        //'athkar_category_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if($request->reciter_id) {
                    $reciter_id = $request->reciter_id;
                }
                else {
                    $reciter_id = 0;
                }

                $locale = \App::getLocale();
                $select_fields = "id,".$locale."_title as title,ar_description,".$locale."_description as description,type,audio,reciter_id";
                $athkars = AthkarSubcategory::selectRaw($select_fields)->where('status',1);
                if($request->athkar_category_id){
                    $athkars = $athkars->where('athkar_category_id',$request->athkar_category_id);
                }
                elseif($request->keyword){
                    $search = $request->keyword;
                    $athkars->where(function($query) use ($search) {
                        $query->where('en_title', 'LIKE', '%' . $search . '%');
                        $query->orWhere('ar_title', 'LIKE', '%' . $search . '%');
                        $query->orWhere('en_description', 'LIKE', '%' . $search . '%');
                        $query->orWhere('ar_description', 'LIKE', '%' . $search . '%');
                        //$query->orWhere(DB::raw('concat(fm.first_name," ",fm.last_name)'), 'LIKE', '%' . $search . '%');
                    });
                }
                
                $athkars = $athkars->when($reciter_id,function($q) use ($reciter_id){
                            return $q->where('reciter_id',$reciter_id);
                        },function($q){
                            return $q->where('reciter_id',0);
                        })
                        ->orderBy('id','asc')->paginate(10);
                if (isset($athkars[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.subathkar.success');
                    $this->data = $athkars;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.subathkar.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
    public function athkar_subcategory_favourite(Request $request) {
        $input = $request->all();
        $user_id = Auth::user()->id;

        $validator = Validator::make($request->all(), [
                        'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if(isset($request->athkar_id) && $request->athkar_id!=""){
                    if($request->status==1){
                        $categories = AthkarSubcategory::select('id')->where('athkar_category_id',$request->athkar_id)->get();
                        if(count($categories)>0){
                            foreach($categories as $category){
                                $athkars = AthkarSubcategoryFavourite::where(['user_id'=>$user_id,'athkar_subcategory_id'=>$category->id])->first();
                                if(empty($athkars)){
                                    $athkars = new AthkarSubcategoryFavourite;
                                    $athkars->user_id = $user_id;
                                    $athkars->athkar_category_id = $request->athkar_id;
                                    $athkars->athkar_subcategory_id = $category->id;
                                    $athkars->save();
                                }
                            }
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.subathkar.favourite');
                        $this->data = [];
                    }else{
                        AthkarSubcategoryFavourite::where(['user_id'=>$user_id,'athkar_category_id'=>$request->athkar_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.subathkar.unfavourite');
                        $this->data = [];
                    }
                }else{
                    if($request->status==1){
                        $athkars = AthkarSubcategoryFavourite::where(['user_id'=>$user_id,'athkar_subcategory_id'=>$request->sub_athkar_id])->first();
                        if(empty($athkars)){
                            $categories = AthkarSubcategory::where('id',$request->sub_athkar_id)->first();
                            $athkars = new AthkarSubcategoryFavourite;
                            $athkars->user_id = $user_id;
                            $athkars->athkar_category_id = $categories->athkar_category_id;
                            $athkars->athkar_subcategory_id = $request->sub_athkar_id;
                            $athkars->save();
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.subathkar.favourite');
                        $this->data = [];
                    }else{
                        $athkars = AthkarSubcategoryFavourite::where(['user_id'=>$user_id,'athkar_subcategory_id'=>$request->sub_athkar_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.subathkar.unfavourite');
                        $this->data = [];
                    }
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function athkar_subcategory_favourite_list(Request $request) {
        $input = $request->all();
        $user_id = Auth::user()->id;
            try {
                $locale = \App::getLocale();
                $athkar_fields = "athkar_categories.id,athkar_categories.".$locale."_title as title";
                $athkars = AthkarSubcategoryFavourite::selectRaw($athkar_fields)->leftjoin('athkar_categories','athkar_category_id','athkar_categories.id')->where('user_id',$user_id)->groupBy('athkar_category_id')->paginate(10);
                $select_fields = "athkar_subcategories.id,".$locale."_title as title,ar_description,".$locale."_description as description,audio,duration";
                if (isset($athkars[0])) {
                    foreach($athkars as $athkar){
                        $sub_athkars = AthkarSubcategoryFavourite::selectRaw($select_fields)->leftjoin('athkar_subcategories','athkar_subcategory_favourites.athkar_subcategory_id','athkar_subcategories.id')->where('user_id',$user_id)->where('athkar_subcategory_favourites.athkar_category_id',$athkar->id)->where('type','audio')->get();
                        $athkar->sub_athkar=$sub_athkars;
                    }
                    $this->status = "true";
                    $this->message = trans('api_common.subathkar.favourite_list_success');
                    $this->data = $athkars;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.subathkar.favourite_list_fail');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        
        $this->response();
    }

}
