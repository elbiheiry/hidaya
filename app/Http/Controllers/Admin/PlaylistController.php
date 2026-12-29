<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Auth;
use Storage;
use App\Models\TimeSlot;
use App\Models\Song;
use App\Models\Playlist;
use App\Models\Reciter;
use App\Models\ReciterVerse;
use App\Models\ReciterChapter;
use App\Models\DuaSubcategory;
use App\Lib\AzuraRadio;

class PlaylistController extends Controller
{
	public $pageUrl = "playlist";
    public $langPath = "playlist";
    public $pageTitle = 'Admin | Manage';

    public function __construct() {
        $this->Models = new Playlist();
        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
            // 3 => 'created_at'
        ];
        $this->week_days = [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            7 => 'Sunday'
        ];
    }

    public function index(Request $request) {
        $time_slots = TimeSlot::pluck('en_title','id')->toArray();
        if ($request->ajax()) {
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
                    ->offset($start)
                    ->limit($limit)
                    ->get();
            if (!$response) {
                $data = [];
                $paging = [];
            } else {
                $data = $response;
                $paging = $response;
            }

            $datas = array();
            $i = 1;
            foreach ($data as $value) {
                $u['DT_RowId'] = $start+$i;
                $u['title'] = $value->en_title;
                $u['time_slot'] = @$time_slots[$value->time_slot_id];
                $u['day'] = @$this->week_days[$value->day];
                $u['created_at'] = $value->created_at->format('M d, Y');
                //$u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.delete', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
                }
                $u['actions'] .= '</div>';
                $datas[] = $u;
                $i++;
                unset($u);
            }
            $return = [
                "draw" => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal" => intval($totaldata),
                "data" => $datas
            ];
            return $return;
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request) {
        $station_id = env('ADMIN_STATION_ID');
        $time_slots = TimeSlot::pluck('en_title','id')->toArray();
        $songs = [];//Song::where('type','audio')->pluck('en_title','id')->toArray();
        $reciters = Reciter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords('playlist'),
            "langPath" => 'playlist',
            'pagePath' => 'playlist',
            'station_id' => $station_id,
            'time_slots' => $time_slots,
            'week_days' => $this->week_days,
            'songs' => $songs,
            'reciters' => $reciters
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }

    public function store(Request $request) {
        $station_id = env('ADMIN_STATION_ID');
        $input = $request->all();
        $message = [];
        $validator = Validator::make($input, [
                        "en_title" => "required|max:250",
                        "ar_title" => "required|max:250",
                        "fr_title" => "required|max:250",
                        "ur_title" => "required|max:250",
                        "hi_title" => "required|max:250",
                        "id_title" => "required|max:250",
                        "ms_title" => "required|max:250",
                        "tr_title" => "required|max:250",
                        "time_slot_id" => "required",
                        //"day" => "required",
                        "module" => "required",
                        "reciter_id" => "required",
                        "song_id" => "required",
                        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $request->day = $request->day?$request->day:0;
                $is_exist = Playlist::where('day',$request->day)->where('time_slot_id',$request->time_slot_id)->count();
                if($is_exist>0){
                    $message = 'You already added for that day, please add for another day or update the existing one.';
                    $request->session()->flash('alert-danger', $message);
                    return redirect()->back()->withInput();
                }else{  
                    //AzuraRadio::createPlaylist($station_id,$input);
                    $data = new $this->Models;
                    $data->en_title = $input['en_title'];
                    $data->ar_title = $input['ar_title'];
                    $data->fr_title = $input['fr_title'];
                    $data->ur_title = $input['ur_title'];
                    $data->hi_title = $input['hi_title'];
                    $data->id_title = $input['id_title'];
                    $data->ms_title = $input['ms_title'];
                    $data->tr_title = $input['tr_title'];
                    $data->time_slot_id = $input['time_slot_id'];
                    $data->day = isset($input['day'])?$input['day']:'';
                    $data->module = isset($input['module'])?$input['module']:'';
                    $data->reciter_id = isset($input['reciter_id'])?$input['reciter_id']:'';
                    $data->song_id = implode(',',$input['song_id']);
                    $data->save();
                }
                //$request->session()->flash('alert-success', trans("admin_lang.record_add_success"));
                $request->session()->flash('alert-success', 'Playlist added successfully and will be visible in few minutes.');
                return redirectRoute('playlist.index');
            } catch (ModelNotFoundException $e) {
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function show(Request $request,$id) {
        $id = decrypt($id);
        $playlist = $this->Models::where('id', $id)->first();
        $time_slots = TimeSlot::pluck('en_title','id')->toArray();
        if($playlist->module=="DUA"){
            $songs = DuaSubcategory::where('type','audio')->whereIn('id', explode(',',$playlist->song_id))->orderBy('en_title')->pluck('en_title','id')->toArray();
        }elseif($playlist->module=="ANASHEED"){
            $songs = Song::where('type','audio')->whereIn('id', explode(',',$playlist->song_id))->orderBy('en_title')->pluck('en_title','id')->toArray();
        }elseif($playlist->module=="QURAN"){
            $songs = ReciterVerse::selectRaw('reciter_verses.id,verses.en_title')->leftJoin('verses','reciter_verses.verse_id','verses.id')->where('reciter_verses.type','audio')->whereIn('reciter_verses.id', explode(',',$playlist->song_id))->orderBy('id')->pluck('verses.en_title','reciter_verses.id')->toArray();
        }else{
            $songs = [];
        }
        //$songs = Song::where('type','audio')->pluck('en_title','id')->toArray();
        $sdata = [
            'page_title' => 'Admin | Manage  '.ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'playlist' => $playlist,
            'time_slots' => $time_slots,
            'songs' => $songs,
            'week_days' => $this->week_days,
            'id'=> encrypt($id),
        ];
        return view('admin.' . $this->pageUrl . '.view', $sdata);
    }

    public function edit($id){
        $station_id = env('ADMIN_STATION_ID');
        $id = decrypt($id);
        $datas = $this->Models::where('id', $id)->first();
        if($datas['song_id']!=""){
            $datas['song_id'] = explode(',', $datas['song_id']);
        }
        $time_slots = TimeSlot::pluck('en_title','id')->toArray();
        //$songs = Song::where('type','audio')->pluck('en_title','id')->toArray();
        $reciters = Reciter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        if($datas->module=="DUA"){
            $songs = DuaSubcategory::where('type','audio')->where('reciter_id', $datas->reciter_id)->orderBy('en_title')->pluck('en_title','id')->toArray();
        }elseif($datas->module=="ANASHEED"){
            $songs = Song::where('type','audio')->where('reciter_id', $datas->reciter_id)->orderBy('en_title')->pluck('en_title','id')->toArray();
        }elseif($datas->module=="QURAN"){
            $songs = ReciterVerse::selectRaw('reciter_verses.id,verses.en_title')->leftJoin('verses','reciter_verses.verse_id','verses.id')->where('reciter_verses.type','audio')->where('reciter_id', $datas->reciter_id)->orderBy('id')->pluck('verses.en_title','reciter_verses.id')->toArray();
        }else{
            $songs = [];
        }
        $data = [
            'page_title' => 'Admin | Edit  '.ucwords('playlist'),
            'langPath' => 'playlist',
            'pagePath' => 'playlist',
            'sdata' => $datas,
            'songs' => $songs,
            'time_slots' => $time_slots,
            'week_days' => $this->week_days,
            'reciters' => $reciters
        ];
        return view('admin.' . $this->pageUrl . '.edit', $data);
    }

     public function update(Request $request, $id) {
        $id = decrypt($id);
        $input = $request->all();
        $message = [];
        $validator = Validator::make($input, [
            "en_title" => "required|max:250",
            "ar_title" => "required|max:250",
            "fr_title" => "required|max:250",
            "ur_title" => "required|max:250",
            "hi_title" => "required|max:250",
            "id_title" => "required|max:250",
            "ms_title" => "required|max:250",
            "tr_title" => "required|max:250",
            "time_slot_id" => "required",
            //"day" => "required",
            "module" => "required",
            "reciter_id" => "required",
            "song_id" => "required",
            ], $message);
        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $request->day = $request->day?$request->day:0;
                $is_exist = Playlist::where('day',$request->day)->where('time_slot_id',$request->time_slot_id)->where('id','!=',$id)->count();
                if($is_exist>0){
                    $message = 'You already added for that day, please add for another day or update the existing one.';
                    $request->session()->flash('alert-danger', $message);
                    return redirect()->back()->withInput();
                }else{  
                    //AzuraRadio::createPlaylist($station_id,$input);
                    $data = $this->Models::where(['id' => $id])->first();
                    $data->en_title = $input['en_title'];
                    $data->ar_title = $input['ar_title'];
                    $data->fr_title = $input['fr_title'];
                    $data->ur_title = $input['ur_title'];
                    $data->hi_title = $input['hi_title'];
                    $data->id_title = $input['id_title'];
                    $data->ms_title = $input['ms_title'];
                    $data->tr_title = $input['tr_title'];
                    $data->time_slot_id = $input['time_slot_id'];
                    $data->day = isset($input['day'])?$input['day']:'';
                    $data->module = isset($input['module'])?$input['module']:'';
                    $data->reciter_id = isset($input['reciter_id'])?$input['reciter_id']:'';
                    $song_ids = implode(',',$input['song_id']);
                    if($song_ids!=$data->song_id){
                        $data->song_id = $song_ids;
                        $data->song_uploaded = 0;
                    }
                    $data->save();
                }
                //$request->session()->flash('alert-success', trans("admin_lang.record_update_success"));
                $request->session()->flash('alert-success', 'Playlist updated successfully and will be visible in few minutes.');
                return redirectRoute('playlist.index');
            } catch (ModelNotFoundException $e) {
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }


    public function destroy(Request $request) {
        $id = decrypt($request->id);
        try {
            $data = $this->Models::findOrFail($id);
            if($data->playlist_id != '' && $data->playlist_id > 0){
                $station_id = config('app.admin_station_id');
                $playlist_id = $data->playlist_id;
                AzuraRadio::deletePlaylist($station_id,$playlist_id);
            }
            $data->delete();
            return response(['label'=>trans('admin_lang.record_delete'),'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label'=>trans('admin_lang.error'),'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function getSongByReciterId(Request $request) {
        if($request->module=="DUA"){
            $songs = DuaSubcategory::where('type','audio')->where('reciter_id', $request->reciter_id)->orderBy('en_title')->get();
        }elseif($request->module=="ANASHEED"){
            $songs = Song::where('type','audio')->where('reciter_id', $request->reciter_id)->orderBy('en_title')->get();
        }elseif($request->module=="QURAN"){
            $songs = ReciterVerse::selectRaw('reciter_verses.id,verses.en_title')->leftJoin('verses','reciter_verses.verse_id','verses.id')->where('reciter_verses.type','audio')->where('reciter_id', $request->reciter_id)->orderBy('id')->get();
        }elseif($request->module=="QURAN_STREAMING"){
            $songs = ReciterChapter::selectRaw('reciter_chapters.id,chapters.en_title')->leftJoin('chapters','reciter_chapters.chapter_id','chapters.id')->where('reciter_chapters.type','audio')->where('reciter_id', $request->reciter_id)->orderBy('id')->get();
        }
        $html = '';//"<option>".trans('admin_lang.select_song')."</option>";
        
        if(!empty($songs)){
            foreach($songs as $song){
                $html.= "<option value=".$song->id.">".$song->en_title."</option>";
            }
        }
        return $html;
    }

}
?>