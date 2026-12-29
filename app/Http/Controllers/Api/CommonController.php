<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\DuaSubcategory;
use App\Models\AthkarSubcategory;
use App\Models\Cms;
use App\Models\Bookmark;
use App\Models\MusicAlbum;
use App\Models\Reciter;
use App\Models\ReciterFollower;
use App\Models\Song;
use App\Models\Verse;
use App\Models\ReciterVerse;
use App\Models\ReciterChapter;
use App\Models\Chapter;
use App\Models\Video;
use App\Models\Contact;
use App\Models\ReciterVerseFavourite;
use Illuminate\Support\Facades\Validator;
use Auth;
use Mail;
use Storage;

class CommonController extends ApiController {

    public function __construct() {
        if (isset(getallheaders()['lang']))
            \App::setLocale(getallheaders()['lang']);
        elseif(isset(getallheaders()['Lang']))
            \App::setLocale(getallheaders()['Lang']);
    }

    /*
     * @Param Null
     * @Function used for get static pages
     * @return json
     */

    public function getPages(Request $request, $slug) {
        try{
            $data = Cms::where('slug', $slug)->first();
            if ($data) {
                $this->status = "true";
                $this->message = trans('api_common.page_get_success');
                $this->data = $data;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.page_not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /*
     * @Param Null
     * @Function used for get Faq
     * @return json
     */

    public function getFaq(Request $request) {
        try{
            $data = \App\Models\Faq::where('status', 1)->get();
            if ($data[0]) {
                $this->status = "true";
                $this->message = trans('api_common.faq_get_success');
                $this->data = $data;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.faq_not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /*
     * @author Rakesh Yadav
     * @Param Null
     * @Function used for get categories
     * @return json
     */
    public function getCategories(Request $request) {
        $input = $request->all();
        try {
            $data = Category::select('id','title','image')->where('status', 1)->orderBy('title', 'asc')->get();
            if (isset($data[0])) {
                $this->status = "true";
                $this->message = trans('api_common.category.success');
                $this->data = $data;
            } else {
                $this->status = "false";
                $this->message = trans('api_common.category.not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /*
     * @author Rakesh Yadav
     * @Param Null
     * @Function used for add category
     * @return json
     */
    public function addCategory(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'category_name' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $data = new Category;
                $data->title = $input['category_name'];
                $data->status = 0;
                $data->save();

                $this->status = "true";
                $this->message = trans('api_common.category.add');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /*
     * @author Rakesh Yadav
     * @Param Null
     * @Function used for add bookmarks
     * @return json
     */
    public function addBookmark(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'type_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $bookmark = Bookmark::where('user_id',Auth::user()->id)->where('type_id',$input['type_id'])->where('type',$input['type'])->first();
                if(!empty($bookmark)){
                        $data =$bookmark->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.bookmarks.delete');
                        $this->data = [];
                    }
                else{
                        $data = new Bookmark;
                        $data->user_id = Auth::user()->id;
                        $data->type = $input['type'];
                        $data->type_id = $input['type_id'];
                        $data->save();
                        $this->status = "true";
                        $this->message = trans('api_common.bookmarks.add');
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

    public function myBookmark(Request $request) {
        try {
            $data['catalog'] = Bookmark::where('user_id',Auth::user()->id)->where('type','CATALOG')->with('catalog','catalog.user','catalog.categoryInfo','catalog.images')->get();
            $data['promotion'] = Bookmark::where('user_id',Auth::user()->id)->where('type','PROMOTION')->with('promotion','promotion.user','promotion.categoryInfo','promotion.images')->get();
            $data['contractor'] = Bookmark::where('user_id',Auth::user()->id)->where('type','CONTRACTOR')->with('user')->get();
            $this->status = "true";
            $this->message = trans('api_common.bookmarks.success');
            $this->data = $data;
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    public function contactUs(Request $request){
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email',
            'subject' => 'required',
            'message' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $data = new Contact;
                $data->name = $request->name?$request->name:'';
                $data->email = $request->email?$request->email:'';
                $data->subject = $request->subject?$request->subject:'';
                $data->message = $request->message?$request->message:'';
                $data->save();
                $data = ['name'=>$data->name,'email'=>$data->email,'subject'=>$data->subject,'description'=>$data->message];
                $email_subject = 'Contact Us query';
                $admin_email = config('app.admin_email');
                if($admin_email!=""){
                    Mail::send('emails.contact', $data, function($message) use ($email_subject,$admin_email) {
                        $message->to($admin_email, env('APP_NAME', ''))->subject($email_subject);
                    });
                }
                $this->status = "true";
                $this->message = trans('api_common.contact.add');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /*
     * @author Rakesh Yadav
     * @Param Null
     * @Function used for get settings
     * @return json
     */
    public function getSetting() {
        try {
            $data['verse_in_group'] = \Config::get('constants.verse_in_group');
            $data['repeate_every_verse'] = \Config::get('constants.repeate_every_verse');
            $this->status = "true";
            $this->message = trans('api_common.settings');
            $this->data = $data;
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.resturant.somewrong');
            $this->data = [];
        }

        $this->response();
    }

    public function videos(Request $request) {
        
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
        try {
            $locale = \App::getLocale();
            $select_field = "videos.id,".$locale."_title as title,image,file,type,music_album_id,reciter_id,IFNULL(video_durations.duration,0) as duration";
            $select_fields = "id,".$locale."_title as title";
            $select_fields_reciter = "id,".$locale."_title as title,".$locale."_description as description,image,is_favourite";

            if($request->music_album_id) {
                $music_album_id = $request->music_album_id;
            }
            else {
                $music_album_id = 0;
            }
            if($request->reciter_id) {
                $reciter_id = $request->reciter_id;
            }
            else {
                $reciter_id = 0;
            }
            $data = Video::selectRaw($select_field)
                    ->leftJoin('video_durations','videos.id',\DB::raw('video_durations.video_id AND video_durations.user_id= "'.$user->id.'"'))
                    ->where(['status'=>1])
                    ->when($music_album_id,function($q) use ($music_album_id){
                        return $q->where('music_album_id',$music_album_id);
                    })
                    ->when($reciter_id,function($q) use ($reciter_id){
                        return $q->where('reciter_id',$reciter_id);
                    })
                    ->with(array('music_album'=>function($query) use ($select_fields) {
                            $query->selectRaw($select_fields);
                        }))
                    ->with(array('reciter'=>function($query) use ($select_fields_reciter) {
                    $query->selectRaw($select_fields_reciter);
                        }))
                ->where(['status'=>1])->orderBy('videos.id','desc')->paginate(10);
                    // $similar_music_albums = $this->getSimilarMusicAlbums($request->music_album_id);
            if (isset($data[0])) {
                $this->status = "true";
                $this->message = trans('api_common.videos.success');
                $this->data['data'] = $data;
                // $this->data['similar_music_albums'] = $similar_music_albums ?? [];
            } else {
                $this->status = "false";
                $this->message = trans('api_common.videos.not_found');
                $this->data = [];
                // $this->similar_music_albums = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = $ex->getMessage().$ex->getLine();
        }
    }
        $this->response();
    }
    public function reciterIds($chapter_id) {
        return $verses = ReciterVerse::select('reciter_id')->where(['chapter_id'=>$chapter_id])->pluck('reciter_id')->toArray() ?? 0;
    }
    public function chapterReciterIds($chapter_id) {
        return $verses = ReciterChapter::select('reciter_id')->where(['chapter_id'=>$chapter_id])->pluck('reciter_id')->toArray() ?? 0;
    }
    public function reciters(Request $request) {
        
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
        try {
            if($request->chapter_id) {
                $chapter_id = $request->chapter_id;
                $reciterIds = $this->reciterIds($chapter_id);
                // echo "<pre>";
                // print_r($reciterIds);exit;
            }
            else {
                $chapter_id = 0;
                $reciterIds = 0;
            }
            $locale = \App::getLocale();
            $select_field = "id,".$locale."_title as title,".$locale."_description as description,image,is_favourite";
         
            $data = Reciter::selectRaw($select_field)
                    ->where(['status'=>1]);
            if($request->chapter_id) {
                $data->whereIn('id',$reciterIds);
            }
            $data = $data->orderBy('id','desc')
                    ->paginate(10);
            if (isset($data[0])) {
                if($request->chapter_id){
                    foreach($data as $reciter){
                        $reciter->verse_count=ReciterVerse::where('reciter_id',$reciter->id)->where('chapter_id',$request->chapter_id)->count()??0;
                        $reciter->favourite_verse_count=ReciterVerseFavourite::where('user_id',$user->id)->where('reciter_id',$reciter->id)->where('chapter_id',$request->chapter_id)->count()??0;
                    }
                }
                $this->status = "true";
                $this->message = trans('api_common.reciters.success');
                $this->data['data'] = $data;
            } else {
                $this->status = "false";
                $this->message = trans('api_common.reciters.not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = $ex->getMessage().$ex->getLine();
        }
    }
        $this->response();
    }

    public function chapterReciters(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if($request->chapter_id) {
                    $chapter_id = $request->chapter_id;
                    $reciterIds = $this->chapterReciterIds($chapter_id);
                }else {
                    $chapter_id = 0;
                    $reciterIds = 0;
                }
                $locale = \App::getLocale();
                $select_field = "id,".$locale."_title as title,".$locale."_description as description,image,is_favourite";
                $data = Reciter::selectRaw($select_field)
                        ->whereStatus(true)
                        ->whereIsFavourite(true);
                if($request->chapter_id) {
                    $data->whereIn('id',$reciterIds);
                }
                $data = $data->orderBy('id','desc')
                        ->paginate(10);
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.success');
                    $this->data['data'] = $data;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.reciters.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage().$ex->getLine();
            }
        }
        $this->response();
    }

    public function reciter_follower(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'reciter_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                
                $songs = ReciterFollower::where(['user_id'=>$user->id,'reciter_id'=>$request->reciter_id])->first();
                if ($songs) {
                    $songs->delete();
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.unfollower');
                    $this->data = $songs;
                } else {
                    $songs = new ReciterFollower;
                    $songs->user_id = $user->id;
                    $songs->reciter_id = $request->reciter_id;
                    $songs->save();
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.follower');
                    $this->data = $songs;
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
    public function reciter_follower_list(Request $request) {
        $input = $request->all();
        $user = Auth::user();
            try {

                $locale = \App::getLocale();
                $select_fields_reciter = "id,".$locale."_title as title,".$locale."_description as description,image,is_favourite";
                
                $reciters = ReciterFollower::where(['user_id'=>$user->id])
                        ->with(array('reciter'=>function($query) use ($select_fields_reciter) {
                            $query->selectRaw($select_fields_reciter);
                        }))
                    ->orderBy('id','desc')
                    ->get();
                if ($reciters) {
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.follower_list_success');
                    $this->data = $reciters;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.follower_list_fail');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        
        $this->response();
    }

    public function search(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'keyword' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $type = $input['type'];
                $locale = \App::getLocale();
                if($type=="QURAN"){
                    $sub_type = isset($input['sub_type'])?$input['sub_type']:'';
                    $select_fields = "chapters.id,chapters.".$locale."_title as title,chapters.image";
                    $data = Chapter::selectRaw($select_fields)->leftJoin('verses','chapters.id','=','verses.chapter_id')->where('chapters.status',1);
                    if($request->keyword){
                        $search = $request->keyword;
                        $data->where(function($query) use ($search,$sub_type) {
                            if($sub_type=='' || $sub_type=='CHAPTER' || $sub_type=='VERSE'){
                            $query->WhereRaw("MATCH(chapters.en_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(chapters.ar_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(chapters.fr_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(chapters.ur_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(chapters.hi_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(chapters.id_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(chapters.ms_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(chapters.tr_title) AGAINST('\"".$search."\"')");
                            }
                            if($sub_type=='' || $sub_type=='VERSE'){
                            $query->orWhereRaw("MATCH(verses.en_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(verses.ar_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(verses.fr_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(verses.ur_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(verses.hi_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(verses.id_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(verses.ms_title) AGAINST('\"".$search."\"')");
                            $query->orWhereRaw("MATCH(verses.tr_title) AGAINST('\"".$search."\"')");
                            }
                            // $query->orWhereRaw("MATCH(verses.keyword) AGAINST('\"".$search."\"')");
                            if($sub_type=='' || $sub_type=='TOPIC'){
                            $query->orWhere('verses.keyword', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.description', 'LIKE', '%' . $search . '%');
                            }
                            /*$query->where('chapters.en_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('chapters.ar_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('chapters.fr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('chapters.ur_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('chapters.hi_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('chapters.id_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('chapters.ms_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('chapters.tr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.en_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.ar_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.fr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.ur_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.hi_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.id_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.ms_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.tr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('verses.description', 'LIKE', '%' . $search . '%');*/
                        });
                    }
                    $data = $data->withCount('verses')->groupBy('chapters.id')->orderBy('chapters.id','desc')->paginate(10);
                }elseif($type=="DUA"){
                    $select_fields = "id,".$locale."_title as title,ar_description,".$locale."_description as description,audio,reciter_id";
                    $data = DuaSubcategory::selectRaw($select_fields)->where('status',1);
                    if($request->keyword){
                        $search = $request->keyword;
                        $data->where(function($query) use ($search) {
                            $query->where('en_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ar_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('fr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ur_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('hi_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('id_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ms_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('tr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('en_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ar_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('fr_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ur_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('hi_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('id_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ms_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('tr_description', 'LIKE', '%' . $search . '%');
                        });
                    }
                    $data = $data->orderBy('id','desc')->paginate(10);
                    //pr($data);
                }elseif($type=="ATHKAR"){
                    $select_fields = "id,".$locale."_title as title,ar_description,".$locale."_description as description,audio,reciter_id";
                    $data = AthkarSubcategory::selectRaw($select_fields)->where('status',1);
                    if($request->keyword){
                        $search = $request->keyword;
                        $data->where(function($query) use ($search) {
                            $query->where('en_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ar_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('fr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ur_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('hi_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('id_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ms_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('tr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('en_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ar_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('fr_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ur_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('hi_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('id_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ms_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('tr_description', 'LIKE', '%' . $search . '%');
                        });
                    }
                    $data = $data->orderBy('id','desc')->paginate(10);
                }elseif($type=="RECITER"){
                    $select_fields = "id,".$locale."_title as title,".$locale."_description as description,image";
                    $data = Reciter::selectRaw($select_fields)->where('status',1);
                    if($request->keyword){
                        $search = $request->keyword;
                        $data->where(function($query) use ($search) {
                            $query->where('en_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ar_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('fr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ur_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('hi_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('id_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ms_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('tr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('en_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ar_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('fr_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ur_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('hi_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('id_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('ms_description', 'LIKE', '%' . $search . '%');
                            $query->orWhere('tr_description', 'LIKE', '%' . $search . '%');
                        });
                    }
                    $data = $data->orderBy('id','desc')->paginate(10);
                }elseif($type=="ANASHEED"){
                    $select_fields = "music_album.id,music_album.".$locale."_title as title,music_album.image";
                    $data = MusicAlbum::selectRaw($select_fields)->leftJoin('songs','music_album.id','=','songs.music_album_id')->where('music_album.status',1)->has('songs');
                    if($request->keyword){
                        $search = $request->keyword;
                        $data->where(function($query) use ($search) {
                            $query->where('music_album.en_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('music_album.ar_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('music_album.fr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('music_album.ur_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('music_album.hi_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('music_album.id_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('music_album.ms_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('music_album.tr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('songs.en_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('songs.ar_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('songs.fr_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('songs.ur_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('songs.hi_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('songs.id_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('songs.ms_title', 'LIKE', '%' . $search . '%');
                            $query->orWhere('songs.tr_title', 'LIKE', '%' . $search . '%');
                        });
                    }
                    $data = $data->groupBy('music_album.id')->orderBy('music_album.id','desc')->paginate(10);
                }
                if(isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.search.success');
                    $this->data = $data;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.search.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage().$ex->getLine();
            }
        }
        $this->response();
    }


}
