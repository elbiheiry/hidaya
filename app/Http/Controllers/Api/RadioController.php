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
use App\Models\Stream;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\DuaSubcategory;
use App\Models\ReciterVerse;
use App\Models\ReciterChapter;
use App\Lib\AzuraRadio;


class RadioController extends ApiController {

    public function __construct() {
        if (isset(getallheaders()['lang']))
            \App::setLocale(getallheaders()['lang']);
        elseif(isset(getallheaders()['Lang']))
            \App::setLocale(getallheaders()['Lang']);
    }

    public function addStream(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        'title' => 'required',
                        'sub_title' => 'required',
                        'song_id' => 'required',
                        'start_time' => 'required',
                        'end_time' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $is_stream = Stream::where('user_id',Auth::user()->id)->where('date',date('Y-m-d'))->count();
                if($is_stream==0){
                    if(Auth::user()->station_id==""){
                        $param = ['title' => Auth::user()->name."-".Auth::user()->id."-".time()];
                        $station = AzuraRadio::createStation($param);
                        if(!empty($station) && isset($station->id)){
                            $station_detail = AzuraRadio::getStationDetail($station->id);
                            $user = User::where('id',Auth::user()->id)->update(['station_id'=>$station->id,'station_url'=>$station_detail->listen_url]);
                        }
                    }
                    $user = User::find(Auth::user()->id);
                    if($user->station_id!=""){
                        $stream = new Stream;
                        $stream->title = $request->title;
                        $stream->sub_title = $request->sub_title;
                        $stream->date = date('Y-m-d');
                        $stream->start_time = $request->start_time;
                        $stream->end_time = $request->end_time;
                        $stream->user_id = $user->id;
                        $stream->station_id = $user->station_id;
                        $stream->song_id = $request->song_id;
                        $stream->save();

                        $this->status = "true";
                        $this->message = trans('api_common.radio.add_success');
                        $this->data = [];
                    }else{
                        $this->status = "false";
                        $this->message = trans('api_common.radio.add_failed');
                        $this->data = [];
                    }
                }else{
                    $this->status = "false";
                    $this->message = trans('api_common.radio.already_added');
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

    public function getStream(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        // 'quiz_id' => 'required',
                        // 'time_spent' => 'required',
                        // 'answers' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $streams = Stream::where('date',date('Y-m-d'))->where('start_time','<=',date('H:i'))->where('end_time','>',date('H:i'))->with('user')->orderBY('id','desc')->paginate(20);
                if (isset($streams[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.radio.get_stream');
                    $this->data = $streams;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.radio.stream_notfound');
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

    public function getStationDetail(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        'station_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $station_detail = AzuraRadio::getStationDetail($request->station_id);
                if (!empty($station_detail)) {
                    $this->status = "true";
                    $this->message = trans('api_common.radio.get_station');
                    $this->data = $station_detail;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.radio.station_notfound');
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

    public function getPlaylistSong(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        'timeslot' => 'required',
                        // 'time_spent' => 'required',
                        // 'answers' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $songs=[];
                $timeslot = $request->timeslot=="MORNING"?1:2;
                $playlist = Playlist::whereIn('day',[0,date('N')])->where('time_slot_id',$timeslot)->first();
                if(!empty($playlist)){
                    $song_ids = explode(',',$playlist->song_id);
                    $locale = \App::getLocale();
                    $select_fields_reciter = "id,".$locale."_title as title";
                    if($playlist->module=="DUA"){
                    	$select_field = "id,".$locale."_title as title,audio as file,type,reciter_id";
                    	$songs = DuaSubcategory::selectRaw($select_field)->with(array('singer'=>function($query) use ($select_fields_reciter) {
                                $query->selectRaw($select_fields_reciter);
                        }))->whereIn('id',$song_ids)->get();
                    }elseif($playlist->module=="ANASHEED"){
                    	$select_field = "id,".$locale."_title as title,image,file,type,duration,music_album_id,reciter_id";
                    	$songs = Song::selectRaw($select_field)->with(array('singer'=>function($query) use ($select_fields_reciter) {
                                $query->selectRaw($select_fields_reciter);
                        }))->whereIn('id',$song_ids)->get();
                    }elseif($playlist->module=="QURAN"){
                    	$select_field = "reciter_verses.id,verses.".$locale."_title as title,reciter_verses.file,reciter_verses.type,reciter_id";
                    	$songs = ReciterVerse::selectRaw($select_field)->leftJoin('verses','reciter_verses.verse_id','verses.id')->with(array('singer'=>function($query) use ($select_fields_reciter) {
                                $query->selectRaw($select_fields_reciter);
                        }))->whereIn('reciter_verses.id',$song_ids)->get();
                    }elseif($playlist->module=="QURAN_STREAMING"){
                        $select_field = "reciter_chapters.id,chapters.".$locale."_title as title,reciter_chapters.file,reciter_chapters.type,reciter_id";
                        $songs = ReciterChapter::selectRaw($select_field)->leftJoin('chapters','reciter_chapters.chapter_id','chapters.id')->with(array('singer'=>function($query) use ($select_fields_reciter) {
                                $query->selectRaw($select_fields_reciter);
                        }))->whereIn('reciter_chapters.id',$song_ids)->get();
                    }else{
                    	$songs = [];
                    }
                }
                if (isset($songs[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.radio.playlist_success');
                    $this->data = $songs;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.radio.playlist_notfound');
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
}
