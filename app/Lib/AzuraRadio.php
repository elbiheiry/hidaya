<?php
namespace App\Lib;
use Auth;
class AzuraRadio {
    public $live = false;
    //for demo
    //const AUTH_TOKEN = 'YOUR_AZURA_AUTH_TOKEN';
    //for live machine
    const RADIO_URL = "http://18.219.85.181";
    #const AUTH_TOKEN = 'YOUR_AZURA_AUTH_TOKEN';
    const AUTH_TOKEN = 'YOUR_AZURA_AUTH_TOKEN';
    #const AUTH_TOKEN = 'YOUR_AZURA_AUTH_TOKEN';
    //for test machine
    // const AUTH_TOKEN = 'YOUR_AZURA_AUTH_TOKEN';
    // const RADIO_URL = "http://18.116.64.42";

    public static function createStation($input){
        $url = self::RADIO_URL.'/api/admin/stations';
        $fields = array(
                    'name'=>$input['title'],
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;
    }

    public static function getStations(){
        $url = self::RADIO_URL.'/api/stations';
        $fields = array();
        $data = AzuraRadio::sendCurlRequest($url,$fields);
        return $data;
    }

    public static function getStationDetail($id){
        $url = self::RADIO_URL.'/api/station/'.$id;
        $fields = array();
        $data = AzuraRadio::sendCurlRequest($url,$fields);
        return $data;
    }

    public static function getPlaylists($id){
        $url = self::RADIO_URL.'/api/station/'.$id.'/playlists';
        
        $fields = array();
        $data = AzuraRadio::sendCurlRequest($url,$fields);
        return $data;
    }

    public static function createPlaylist($station_id, $input){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/playlists';
        $fields = array(
                    'name'=>isset($input['title'])?$input['title']:$input['en_title'],
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;
    }

    public static function getPlaylistDetail($station_id, $id){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/playlist/'.$id;
        
        $fields = array();
        $data = AzuraRadio::sendCurlRequest($url,$fields);
        return $data;
    }

    public static function updatePlaylist($station_id, $id,$input){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/playlist/'.$id;
        
        $fields = array(
                    'name'=> $input['title'],
                    'method'=>'PUT'
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;

    }

    public static function deletePlaylist($station_id,$id){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/playlist/'.$id;
        $fields = array(
                    'station_id'=>$station_id,
                    'id'=>$id,
                    'method'=>'DELETE'
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;

    }

    public static function setSchedule($station_id,$id,$input){
        $playlist = self::getPlaylistDetail($station_id,$id);
        $previous_schedules = array();
        if(isset($input['schedule_id']) && !empty($input['schedule_id'])){
            $schedule_id = $input['schedule_id'];
        }
        else{
            $schedule_id = 0;
        }

        if(count($playlist->schedule_items)){
            foreach ($playlist->schedule_items as $item) {
                if($schedule_id){
                    if($schedule_id == $item->id){
                        $start_time = str_replace(":","",date("H:i",strtotime($input['start_time'])));
                        $end_time = str_replace(":","",date("H:i",strtotime($input['end_time'])));

                        $single = [];
                        $single['id'] = $schedule_id;
                        $single['start_time'] = $start_time;
                        $single['end_time'] = $end_time;
                        $single['start_date'] = $item->start_date;
                        $single['end_date'] = $item->end_date;
                        $single['days'] = $item->days;
                    }
                    else{
                        $single = [];
                        $single['id'] = $item->id;
                        $single['start_time'] = $item->start_time;
                        $single['end_time'] = $item->end_time;
                        $single['start_date'] = $item->start_date;
                        $single['end_date'] = $item->end_date;
                        $single['days'] = $item->days;
                    }

                }
                else{
                    $single = [];
                    $single['id'] = $item->id;
                    $single['start_time'] = $item->start_time;
                    $single['end_time'] = $item->end_time;
                    $single['start_date'] = $item->start_date;
                    $single['end_date'] = $item->end_date;
                    $single['days'] = $item->days; 
                }
                
                
                $previous_schedules[] = $single;
            }

        }

        if($schedule_id < 1){
            $start_time = str_replace(":","",date("H:i",strtotime($input['start_time'])));
            $end_time = str_replace(":","",date("H:i",strtotime($input['end_time'])));

            $single = [];
            $single['id'] = 0;
            $single['start_time'] = $start_time;
            $single['end_time'] = $end_time;
        
            $previous_schedules[] = $single;
        }



        $url = self::RADIO_URL.'/api/station/'.$station_id.'/playlist/'.$id;
        
        $fields = array(
                    'schedule_items'=> $previous_schedules,
                    'method'=>'PUT'
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;
    }

    public static function schedule($station_id,$id,$date,$start_time,$end_time){
        $previous_schedules = array();

        $start_time = str_replace(":","",$start_time);
        $end_time = str_replace(":","",$end_time);

        $single = [];
        $single['id'] = 0;
        $single['start_time'] = $start_time;
        $single['end_time'] = $end_time;
        $single['start_date'] = $date;
        $single['end_date'] = $date;
    
        $previous_schedules[] = $single;
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/playlist/'.$id;
        
        $fields = array(
                    'schedule_items'=> $previous_schedules,
                    'method'=>'PUT'
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;
    }

    public static function scheduleDay($station_id,$id,$day='',$start_time,$end_time){
        $previous_schedules = array();

        $start_time = str_replace(":","",$start_time);
        $end_time = str_replace(":","",$end_time);

        $single = [];
        $single['id'] = 0;
        $single['start_time'] = $start_time;
        $single['end_time'] = $end_time;
        if($day!=''){
            $single['days'] = [$day];
        }
    
        $previous_schedules[] = $single;
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/playlist/'.$id;
        
        $fields = array(
                    'schedule_items'=> $previous_schedules,
                    'method'=>'PUT'
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;
    }

    public static function getSongs($id){
        $url = self::RADIO_URL.'/api/station/'.$id.'/files';
        
        $fields = array();
        $data = AzuraRadio::sendCurlRequest($url,$fields);
        return $data;
    }

    public static function getSongId($station_id,$path){
        $songs = AzuraRadio::getSongs($station_id);
        $id = 0;
        if(!empty($songs)){
            foreach($songs as $song){
                /*echo "song=>";
                pr($song);
                echo "song->id=>";
                pr($song->id);
                echo "path=>";
                pr($path);*/
                if($song->path==$path){
                    $id = $song->id;
                    break;
                }
            }
        }
        return $id;
    }

    public static function getSongDetail($station_id,$song_id){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/file/'.$song_id;
        
        $fields = array();
        $data = AzuraRadio::sendCurlRequest($url,$fields);
        return $data;
    }

    public static function saveSong($station_id, $input){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/files';
        $fields = array(
                    'path'=>$input['path'],
                    'file'=>$input['file'],
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;   
    }

    public static function deleteMusic($station_id,$id){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/file/'.$id;
        // dd($url);
        $fields = array(
                    'station_id'=>$station_id,
                    'id'=>$id,
                    'method'=>'DELETE'
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;

    }

    public static function attachSong($station_id,$song_id, $input){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/file/'.$song_id;
        $fields = array(
                    'playlists'=>$input['playlist'],
                    'method'=>'PUT'
                );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;   
    }

    public static function updateSong($station_id,$song_id, $input){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/file/'.$song_id;
        if(isset($input['path']) && !empty($input['path'])){
            $fields = array(
                        'title'=>$input['title'],
                        'genre'=>$input['genre'],
                        'path'=>$input['path'],
                        'file'=>$input['file'],
                        'playlists'=>$input['playlist'],
                        'method'=>'PUT'
                    );
        }
        else{
            $fields = array(
                    'title'=>$input['title'],
                    'genre'=>$input['genre'],
                    'playlists'=>$input['playlist'],
                    'method'=>'PUT'
                );
        }

        
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        // dd($data);
        return $data;
    }

    public static function startStation($station_id){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/restart';
        $fields = array();
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;
    }

    public static function stopStation($station_id){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/stop';
        $fields = array();
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;
    }

    public static function deleteStation($station_id){
        $url = self::RADIO_URL.'/api/admin/station/'.$station_id;
        $fields = array(
                    'id'=>$station_id,
                    'method'=>'DELETE'
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;

    }

    public static function addSFTPUser($station_id,$username,$password){
        $url = self::RADIO_URL.'/api/station/'.$station_id.'/sftp-users';
        $fields = array(
                    'username'=>$username,
                    'password'=>$password
                    );
        $data = AzuraRadio::sendCurlPostRequest($url,$fields);
        return $data;
    }
    

    public static function sendCurlRequest($url,$fields)   {
        $headers = array(
            'Authorization: Bearer '.self::AUTH_TOKEN,
            'Content-Type: application/json'
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        // curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        // curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

        $result = curl_exec($ch);
        if ($result === FALSE) {
//            die('Problem occurred: ' . curl_error($ch));
        }
        // print_r($result);
        // die('end');
        curl_close($ch);
        return json_decode($result);
    }

    public static function sendCurlPostRequest($url,$fields)   {
        $headers = array(
            'Authorization: Bearer '.self::AUTH_TOKEN,
            'Content-Type: application/json'
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        if(isset($fields) && !empty($fields['method']) && $fields['method'] == 'PUT'){
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        }
        elseif(isset($fields) && !empty($fields['method']) && $fields['method'] == 'DELETE'){
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
        }
        else{
            curl_setopt($ch, CURLOPT_POST, true);    
        }
        unset($fields['method']);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

        //pr(json_encode($url));
        ///pr(json_encode($fields));
        $result = curl_exec($ch);
        if ($result === FALSE) {
//            die('Problem occurred: ' . curl_error($ch));
        }
        curl_close($ch);
        //pr($result);
        return json_decode($result);
    }

}

?>
