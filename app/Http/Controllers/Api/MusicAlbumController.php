<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Input;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Auth;
use Storage;
use Illuminate\Database\Eloquent\ModelNotFoundException;

use App\Models\MusicAlbum;
use App\Models\Song;
use App\Models\SongFavourite;
use App\Models\AlbumBanner;

class MusicAlbumController extends ApiController
{
    public function __construct() {
        if (isset(getallheaders()['lang']))
            \App::setLocale(getallheaders()['lang']);
        elseif(isset(getallheaders()['Lang']))
            \App::setLocale(getallheaders()['Lang']);
    }

    public function getMusicAlbum(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = \App::getLocale();
                $select_fields = "id,".$locale."_title as title,image";
                $for_kids = isset($input['for_kids'])?$input['for_kids']:0;
                $anasheeds = MusicAlbum::selectRaw($select_fields)->where('status',1)->where('for_kids',$for_kids)->has('songs')->withCount('favorite','songs')->orderBy('id','asc')->paginate(20);
                if (isset($anasheeds[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.music_album.success');
                    $this->data = $anasheeds;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.music_album.not_found');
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

    public function songs(Request $request) {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = \App::getLocale();
                $select_field = "songs.id,".$locale."_title as title,image,file,type,music_album_id,reciter_id,IFNULL(song_durations.duration,0) as duration";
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
                $data = Song::selectRaw($select_field)
                        ->leftJoin('song_durations','songs.id',\DB::raw('song_durations.song_id AND song_durations.user_id= "'.$user->id.'"'))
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
                        ->with(array('singer'=>function($query) use ($select_fields_reciter) {
                        $query->selectRaw($select_fields_reciter);
                            }))
                        ->orderBy('songs.id','desc')->groupBy('songs.id')
                        ->get();
                        $similar_music_albums = $this->getSimilarMusicAlbums($request->music_album_id);
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.songs.success');
                    $this->data['data'] = $data;
                    $this->data['similar_music_albums'] = $similar_music_albums ?? [];
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.songs.not_found');
                    $this->data = [];
                    $this->similar_music_albums = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage().$ex->getLine();
            }
        }
        $this->response();
    }

    public function getSimilarMusicAlbums($music_album_id){
        $reciter_ids = Song::selectRaw('distinct(reciter_id)')->where('music_album_id',$music_album_id)->pluck('reciter_id')->toArray();
        $music_album_ids = Song::selectRaw('distinct(music_album_id)')->whereIn('reciter_id',
        $reciter_ids)->where('music_album_id','!=',$music_album_id)->pluck('music_album_id')->toArray();
        $locale = \App::getLocale();
        $select_fields = "id,".$locale."_title as title,image";
        return  $music_albums = MusicAlbum::selectRaw($select_fields)->whereIn('id',$music_album_ids)->orderBy('id','asc')->get();
    }

    public function song_favourite(Request $request) {
        $input = $request->all();
        $user_id = Auth::user()->id;

        $validator = Validator::make($request->all(), [
                        'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if(isset($request->music_album_id) && $request->music_album_id!=""){
                    if($request->status==1){
                        $songs = Song::select('id')->where('music_album_id',$request->music_album_id)->get();
                        if(count($songs)>0){
                            foreach($songs as $song){
                                $song_favourite = SongFavourite::where(['user_id'=>$user_id,'song_id'=>$song->id])->first();
                                if(empty($song_favourite)){
                                    $song_favourite = new SongFavourite;
                                    $song_favourite->user_id = $user_id;
                                    $song_favourite->music_album_id = $request->music_album_id;
                                    $song_favourite->song_id = $song->id;
                                    $song_favourite->save();
                                }
                            }
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.songs.favourite');
                        $this->data = [];
                    }else{
                        SongFavourite::where(['user_id'=>$user_id,'music_album_id'=>$request->music_album_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.songs.unfavourite');
                        $this->data = [];
                    }
                }else{
                    if($request->status==1){
                        $song_favourite = SongFavourite::where(['user_id'=>$user_id,'song_id'=>$request->song_id])->first();
                        if(empty($song_favourite)){
                            $song = Song::where('id',$request->song_id)->first();
                            $song_favourite = new SongFavourite;
                            $song_favourite->user_id = $user_id;
                            $song_favourite->music_album_id = $song->music_album_id;
                            $song_favourite->song_id = $request->song_id;
                            $song_favourite->save();
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.songs.favourite');
                        $this->data = [];
                    }else{
                        $song_favourite = SongFavourite::where(['user_id'=>$user_id,'song_id'=>$request->song_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.songs.unfavourite');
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

    public function song_favourite_list(Request $request) {
        $input = $request->all();
        $user_id = Auth::user()->id;
            try {
                $locale = \App::getLocale();
                $album_fields = "music_album.id,music_album.".$locale."_title as title,image";
                $song_fields = "songs.id,".$locale."_title as title,image,file,type,duration,songs.music_album_id,reciter_id";
                $reciter_fields = "id,".$locale."_title as title,".$locale."_description as description,image,is_favourite";
                $albums = SongFavourite::selectRaw($album_fields)->leftjoin('music_album','music_album_id','music_album.id')->where('user_id',$user_id)->groupBy('music_album_id')->paginate(10);
                if (isset($albums[0])) {
                    foreach($albums as $album){
                        $songs = SongFavourite::selectRaw($song_fields)->leftjoin('songs','song_favourites.song_id','songs.id')->where('user_id',$user_id)->where('type','audio')->where('song_favourites.music_album_id',$album->id)->get();
                        $album->songs = $songs;
                    }
                    $this->status = "true";
                    $this->message = trans('api_common.songs.favourite_list_success');
                    $this->data = $albums;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.songs.favourite_list_fail');
                    $this->data = [];
                }
                /*$locale = \App::getLocale();
                $select_field = "id,".$locale."_title as title,image,file,type,duration,music_album_id,reciter_id";
                $select_fields = "id,".$locale."_title as title";
                $select_fields_reciter = "id,".$locale."_title as title,".$locale."_description as description,image,is_favourite";
                $songs = SongFavourite::where(['user_id'=>$user->id])
                        ->with(array('song'=>function($query1) use ($select_field) {
                            $query1->selectRaw($select_field);
                        },'song.music_album'=>function($query) use ($select_fields) {
                            $query->selectRaw($select_fields);
                        },'song.singer'=>function($query) use ($select_fields_reciter) {
                    $query->selectRaw($select_fields_reciter);
                        }))
                    ->orderBy('id','desc')
                    ->get();
                if ($songs) {
                    $this->status = "true";
                    $this->message = trans('api_common.songs.favourite_list_success');
                    $this->data = $songs;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.songs.favourite_list_fail');
                    $this->data = [];
                }*/
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        $this->response();
    }

    public function album_banners(Request $request) {
        $input = $request->all();
        try {
            $locale = \App::getLocale();
            $select_fields = "id,".$locale."_title as title";
            $data = AlbumBanner::with(array('music_album'=>function($query) use ($select_fields) {
                    $query->selectRaw($select_fields);
                }))->get();
            if (isset($data[0])) {
                $this->status = "true";
                $this->message = trans('api_common.album_banner.success');
                $this->data = $data;
            } else {
                $this->status = "false";
                $this->message = trans('api_common.album_banner.not_found');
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
