<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Plan;
use App\Models\PlanPurchase;
use App\Models\Stream;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\DuaSubcategory;
use App\Models\AthkarSubcategory;
use App\Models\ReciterVerse;
use App\Models\ReciterChapter;
use App\Models\TimeSlot;
use App\Lib\AzuraRadio;

class CronController extends Controller {

    /**
     * this cron will update the end date of a plan
     * @param  none
     * @return none
     */
    public function renewPlan(Request $request) {
        try{
            $date = date('Y-m-d');
            
            $plans = PlanPurchase::where('end_date',$date)->where('is_stop',0)->get();
             foreach ($plans as $plan) {
                $plan_info = Plan::find($plan->plan_id);
                $plan->end_date = date('Y-m-d',strtotime('+'.$plan_info->validity.' months'));
                $plan->save();
            }
        } catch (\Exception $ex) {
            echo "error";
        }
    }

    public function uploadStreamSong(){
    	$streams = Stream::where('date','>=',date('Y-m-d'))->where('song_uploaded',0)->orderBy('date','asc')->orderBy('start_time','asc')->limit('5')->get();
    	foreach($streams as $stream){
    		$station_id = $stream->station_id;
    		if($stream->playlist_id==""){
		    	$param = ['title' => $station_id."-".time()];
		    	$playlist = AzuraRadio::createPlaylist($station_id, $param);
		    	if(!empty($playlist) && isset($playlist->id)){
                    Stream::where('id',$stream->id)->update(['playlist_id'=>$playlist->id]);
                }
    		}
    		$streaming = Stream::find($stream->id);
            if($streaming->playlist_id!=""){
            	$modules = json_decode($stream->song_id);
                if(isset($modules->dua_id) && $modules->dua_id!=""){
                    $duas = explode(',',$modules->dua_id);
                    $songs = DuaSubcategory::whereIn('id',$duas)->get();
                    foreach($songs as $song){
                        $full_path = $song->audio;
                        $audio = file_get_contents($full_path);
                        $mp3_encoded = base64_encode($audio);
                        $param = ['file' => $mp3_encoded,'path' => "dua_".$song->id.time().'.mp3'];
                        $radio_song = AzuraRadio::saveSong($station_id, $param);
                        $pl_param = ['playlist'=>[$streaming->playlist_id]];
                        $attach = AzuraRadio::attachSong($station_id,$radio_song->id,$pl_param);
                    }
                }
                if(isset($modules->athkar_id) && $modules->athkar_id!=""){
                    $athkars = explode(',',$modules->athkar_id);
                    $songs = AthkarSubcategory::whereIn('id',$athkars)->get();
                    foreach($songs as $song){
                        $full_path = $song->audio;
                        $audio = file_get_contents($full_path);
                        $mp3_encoded = base64_encode($audio);
                        $param = ['file' => $mp3_encoded,'path' => "athkar_".$song->id.time().'.mp3'];
                        $radio_song = AzuraRadio::saveSong($station_id, $param);
                        $pl_param = ['playlist'=>[$streaming->playlist_id]];
                        $attach = AzuraRadio::attachSong($station_id,$radio_song->id,$pl_param);
                    }
                }
                if(isset($modules->anasheed_id) && $modules->anasheed_id!=""){
                    $anasheeds = explode(',',$modules->anasheed_id);
                    $songs = Song::whereIn('id',$anasheeds)->get();
                    foreach($songs as $song){
                        $full_path = $song->file;
                        $audio = file_get_contents($full_path);
                        $mp3_encoded = base64_encode($audio);
                        $param = ['file' => $mp3_encoded,'path' => "anasheed_".$song->id.time().'.mp3'];
                        $radio_song = AzuraRadio::saveSong($station_id, $param);
                        $pl_param = ['playlist'=>[$streaming->playlist_id]];
                        $attach = AzuraRadio::attachSong($station_id,$radio_song->id,$pl_param);
                    }
                }
                if(isset($modules->quran_id) && $modules->quran_id!=""){
                    $qurans = explode(',',$modules->quran_id);
                    $chapters = ReciterVerse::whereIn('id',$qurans)->groupBy('chapter_id')->orderBy('chapter_id','asc')->pluck('chapter_id')->toArray();
                    foreach ($chapters as $chapter_id) {
                        $songs = ReciterVerse::where('chapter_id',$chapter_id)->whereIn('id',$qurans)->orderBy('verse_id','asc')->get();
                        foreach($songs as $song){
                            $full_path = $song->file;
                            $audio = file_get_contents($full_path);
                            $mp3_encoded = base64_encode($audio);
                            $param = ['file' => $mp3_encoded,'path' => "quran_".$song->id.time().'.mp3'];
                            $radio_song = AzuraRadio::saveSong($station_id, $param);
                            $pl_param = ['playlist'=>[$streaming->playlist_id]];
                            $attach = AzuraRadio::attachSong($station_id,$radio_song->id,$pl_param);
                        }
                    }
                }
                /*$songs = explode(',',$stream->song_id);
            	$songs = Song::whereIn('id',$songs)->get();
            	foreach($songs as $song){//echo pr($song,1);die;
            		$full_path = config('app.cdn_url').$song->file;
            		$img = file_get_contents($full_path);
                	$mp3_encoded = base64_encode($img);
                	$param = ['file' => $mp3_encoded,'path' => time().'.mp3'];
            		$radio_song = AzuraRadio::saveSong($station_id, $param);
            		$pl_param = ['playlist'=>[$streaming->playlist_id]];
            		$attach = AzuraRadio::attachSong($station_id,$radio_song->id,$pl_param);
            	}*/
            	Stream::where('id',$stream->id)->update(['song_uploaded'=>1]);
            	AzuraRadio::schedule($station_id,$streaming->playlist_id,$stream->date,$stream->start_time,$stream->end_time);
            	AzuraRadio::startStation($station_id);
            }
    	}
    }

    public function uploadPlaylistSong()
    {
        $lists = Playlist::query()
            ->with('audio.audio')
            ->whereHas('audio')
            ->whereIn('day', [0, date('N')])
            ->where('song_uploaded', 0)
            ->get();

        $station_id = config('app.admin_station_id');

        foreach ($lists as $list) {
            if ($list->playlist_id == "") {
                $playlist = AzuraRadio::createPlaylist($station_id, ['title' => $station_id . "-" . time()]);

                if (!empty($playlist) && isset($playlist->id)) {
                    $list->playlist_id = $playlist->id;
                    $list->save();
                }
            }

            if ($list->playlist_id != "") {
                $songs = $list->audio->map(fn ($audio) => $audio->audio->audioFile());

                foreach ($songs as $song) {
                    $radio_song = AzuraRadio::saveSong($station_id, [
                        'file' => base64_encode(file_get_contents($song)),
                        'path' => time() . '.mp3'
                    ]);

                    AzuraRadio::attachSong($station_id, $radio_song->id, ['playlist' => [$list->playlist_id]]);
                }

                $list->song_uploaded = true;
                $list->save();

                $timeslot = TimeSlot::find($list->time_slot_id);
                AzuraRadio::scheduleDay($station_id, $list->playlist_id, $list->day, $timeslot->start_time, $timeslot->end_time);
                AzuraRadio::startStation($station_id);
            }
        }
    }

    public function deleteStation(){
        $time = date("Y-m-d H:i",strtotime('- 30 minutes'));
        $streams = Stream::whereRaw("concat(date,' ',end_time) < '".$time."'")->where('song_uploaded',1)->where('is_deleted',0)->get();
        foreach($streams as $stream){
            $station_id = $stream->station_id;
            if($station_id!=""){
                $playlist = AzuraRadio::deleteStation($station_id);
                User::where('id',$stream->user_id)->update(['station_id'=>'','station_url'=>'']);
                $stream->is_deleted=1;
                $stream->save();
            }
        }
    }
}
