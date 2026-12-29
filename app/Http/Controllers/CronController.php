<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Reel;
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
use Storage;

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
            $user = User::where('id',$stream->user_id)->first();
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
                if(isset($modules->quran_streaming_id) && $modules->quran_streaming_id!=""){
                    $quran_streams = explode(',',$modules->quran_streaming_id);
                    $songs = ReciterChapter::whereIn('id',$quran_streams)->orderBy('chapter_id','asc')->get();
                    foreach ($songs as $song) {
                        $full_path = $song->file;
                        //upload by SFTP as we have large files
                        $target_name = time().rand().".mp3";
                        //set dynamic storage
                        if($user->sftp_created==0){
                            $username = 'user_radio_'.$station_id;
                            $password = config('app.radio_sftp_password');
                            AzuraRadio::addSFTPUser($station_id,$username,$password);
                            $user->sftp_created=1;
                            $user->save();
                        }
                        config([
                            'filesystems.disks.tenant_ftp' => [
                                'driver' => 'sftp',
                                'host' => '18.219.85.181',
                                'username' => 'user_radio_'.$station_id,
                                'password' => config('app.radio_sftp_password'),
                                'port'     => 2022,
                            ],
                        ]);
                        $res = Storage::disk('tenant_ftp')->put($target_name, file_get_contents($full_path));
                        sleep(5);
                        $song_id = AzuraRadio::getSongId($station_id, $target_name);
                        $pl_param = ['playlist'=>[$streaming->playlist_id]];
                        $attach = AzuraRadio::attachSong($station_id,$song_id,$pl_param);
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

    public function uploadPlaylistSong(){
    	$lists = Playlist::whereIn('day',[0,date('N')])->where('song_uploaded',0)->get();
    	foreach($lists as $list){
    		$station_id = config('app.admin_station_id');
    		if($list->playlist_id==""){
		    	$param = ['title' => $station_id."-".time()];
		    	$playlist = AzuraRadio::createPlaylist($station_id, $param);
		    	if(!empty($playlist) && isset($playlist->id)){
                    Playlist::where('id',$list->id)->update(['playlist_id'=>$playlist->id]);
                }
    		}
    		$listing = Playlist::find($list->id);
            if($listing->playlist_id!=""){
            	$songs = explode(',',$list->song_id);
                if($list->module=="DUA"){
                    $songs = DuaSubcategory::whereIn('id',$songs)->get();
                }elseif($list->module=="ANASHEED"){
                    $songs = Song::whereIn('id',$songs)->get();
                }elseif($list->module=="QURAN"){
                    $songs = ReciterVerse::whereIn('id',$songs)->get();
                }elseif($list->module=="QURAN_STREAMING"){
                    $songs = ReciterChapter::whereIn('id',$songs)->get();
                }
            	//$songs = Song::whereIn('id',$songs)->get();
            	foreach($songs as $song){
            		if($list->module=="DUA"){
                        $full_path = $song->audio;
                    }elseif($list->module=="ANASHEED"){
                        $full_path = $song->file;
                    }elseif($list->module=="QURAN"){
                        $full_path = $song->file;
                    }elseif($list->module=="QURAN_STREAMING"){
                        $full_path = $song->file;
                    }
                    //$full_path = config('app.cdn_url').$song->file;
                    //upload by SFTP as we have large files
                    $target_name = time().rand().".mp3";
                    $res = Storage::disk('admin_radio')->put($target_name, file_get_contents($full_path));
                    sleep(5);
                    $song_id = AzuraRadio::getSongId($station_id, $target_name);
                    //echo "song id=>".$song_id;
            		/*$img = file_get_contents($full_path);
                	$mp3_encoded = base64_encode($img);
                	$param = ['file' => $mp3_encoded,'path' => time().'.mp3'];
            		$radio_song = AzuraRadio::saveSong($station_id, $param);
                    $song_id = $radio_song->id;*/
            		$pl_param = ['playlist'=>[$listing->playlist_id]];
            		$attach = AzuraRadio::attachSong($station_id,$song_id,$pl_param);
                    //echo "attach=>";pr($attach);
                    //echo "-------------";die;
            	}
            	Playlist::where('id',$list->id)->update(['song_uploaded'=>1]);
                $timeslot = TimeSlot::find($list->time_slot_id);
                AzuraRadio::scheduleDay($station_id,$listing->playlist_id,$list->day,$timeslot->start_time,$timeslot->end_time);
            	//AzuraRadio::scheduleDay($station_id,$listing->playlist_id,$list->day,$list->start_time,$list->end_time);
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

    public function addWaterMarkInReel(){
        $reels = Reel::where('watermark_added',0)->orderBy('id','asc')->limit(10)->get();
        $destination_path='reels/';
        if(isset($reels[0]) && !empty($reels[0])){
            foreach ($reels as $reel) {
                $source = $reel->video;
                $video = addWaterMarkToVideo($source, $destination_path);
                if(isset($video['video']) && $video['video']!=""){
                    $reel->original_video = $source;
                    $reel->video = $video['video'];
                    $reel->watermark_added = 1;
                    $reel->save();
                }
            }
        }
    }

}
