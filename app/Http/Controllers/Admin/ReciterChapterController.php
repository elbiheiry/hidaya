<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;

use App\Models\Chapter;
use App\Models\Verse;
use App\Models\Reciter;
use App\Models\ReciterChapter;
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Auth;
use App\Lib\VIDEOSTREAM;
use Storage;

class ReciterChapterController extends Controller
{
    public $pageUrl = "reciter_chapter";
    public $langPath = "reciter_chapter";
    public $pageTitle = 'Admin | Manage';

    public function __construct() {
        $this->Models = new ReciterChapter();

        $this->sortable_columns = [
            0 => 'reciter_chapters.id',
            1 => 'verses.en_title',
            3 => 'reciter_chapters.created_at'
        ];
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request) {
        if ($request->ajax()) {
            $input = $request->all();
            $limit = $request->input('length');
            $start = $request->input('start');
            $search = $request['search']['value'];
            $orderby = $request['order']['0']['column'];
            $order = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order,$input)->count();
            $response = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order,$input)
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
                $u['chapter'] = ($value->chapter ? $value->chapter->en_title : '-');
                $u['reciter'] = ($value->reciter ? $value->reciter->en_title : '-');
                $fileExt = \File::extension($value->file);
                $u['file'] = '<audio controls><source src="'.$value->file.'" type="audio/'.$fileExt.'">Your browser does not support the audio element.</audio>';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" 
                    class="btn btn-xs btn-danger delete-cat" 
                    title="' . __('admin_lang.delete') . 
                    '" data-msg="' . __('admin_lang.delete_msg') . 
                    '" data-route="' . routeUser($this->pageUrl . '.delete', ['id'=>encrypt($value->id)]) . 
                    '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
        }else{
            $chapters = Chapter::orderBy('en_title','asc')->pluck('en_title','id')->toArray();
            $reciters = Reciter::orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
            'reciters' => $reciters,
            'chapters' => $chapters,
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request) {
        $chapters = Chapter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        $reciters = Reciter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();

        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'chapters' => $chapters,
            'reciters' => $reciters,
            'verses' =>[]
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }

    public function store(Request $request) {
        $input = $request->all();
        $message = [
            //'title.required' => trans('validate.title_required'),
            //'image.required' => trans('validate.image_required'),
        ];
        $for_kids=0;
        if(isset($request->chapter_id)  && $request->chapter_id!=""){
            $for_kids = Chapter::where('id',$request->chapter_id)->where('for_kids',1)->count();
        }
        $file_validation = $for_kids==0?'required|mimes:mp3,wav':'required|mimes:mp3,wav,mov,mp4';
        $validator = Validator::make($input, [
                    //"en_title" => "required|max:250",
                    //"ar_title" => "required|max:250",
                    //"description" => "required",
                    "chapter_id" => "required|numeric",
                    "reciter_id" => "required|numeric",
                    'file' => $file_validation,
                    'en_lyrics' => 'required',
                    'ar_lyrics' => 'required',
                    'fr_lyrics' => 'required',
                    'ur_lyrics' => 'required',
                    'hi_lyrics' => 'required',
                    'id_lyrics' => 'required',
                    'ms_lyrics' => 'required',
                    'tr_lyrics' => 'required',
                        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $data = new $this->Models;
                //$data->en_title = $input['en_title'];
                //$data->ar_title = $input['ar_title'];
                //$data->description = $input['description'];
                $data->chapter_id = $input['chapter_id'];
                $data->reciter_id = $input['reciter_id'];
                $data->status = 1;
                
                if (!empty($request->file('file'))) {
                    $file_extension = $request->file('file')->getClientOriginalExtension();
                    $file_size = getimagesize($request->file('file'));
                    if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3','WAV','wav','WMA','wma','AAC','aac','MPEG','mpeg'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'verses';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $imagePath = $s;
                        $data->file = $imagePath;
                        $data->type = 'audio';

                        $audio = new VIDEOSTREAM;
                        $audio->load($request->file('file'));
                        $data->file_duration = $audio->getDuration();
                        if (in_array($file_extension, ['MP3','mp3'])) {
                            $wavFile = str_replace(".mp3",".wav",$imagePath);
                            $audio->convertMp3ToWav($wavFile);
                            //$m4aFile = str_replace(".mp3",".m4a",$imagePath);
                            //$audio->convertMp3ToM4a($m4aFile);
                        }elseif (in_array($file_extension, ['WAV','wav'])) {
                            //$m4aFile = str_replace(".wav",".m4a",$imagePath);
                            //$audio->convertMp3ToM4a($m4aFile);
                        }
                    }else if (in_array($file_extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI','mkv','MKV','flv','FLV','MPEG-2','mpeg-2'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'verses';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $imagePath = $s;
                        $data->file = $imagePath;
                        $data->type = 'video';
                        $audio = new VIDEOSTREAM;
                        $audio->load($request->file('file'));
                        $data->file_duration = $audio->getDuration();
                    }
                    else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                         return redirect()->back()->withInput();
                    }
                }
                if (!empty($request->file('en_lyrics'))) {
                    $file_extension = $request->file('en_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('en_lyrics'));
                        $imagePath = $s;
                        $data->en_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->en_lyrics_time = getTimeByLyrics($content);
                    }
                    else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('name',' The en lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                    
                }
                else {
                    $request->session()->flash('alert-danger', 'Invalid File');
                     return redirect()->back()->withInput();
                }
                if (!empty($request->file('ar_lyrics'))) {
                    $file_extension = $request->file('ar_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('ar_lyrics'));
                        $imagePath = $s;
                        $data->ar_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->ar_lyrics_time = getTimeByLyrics($content);
                    }
                    else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('name',' The ar lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                    
                }
                else {
                    $request->session()->flash('alert-danger', 'Invalid File');
                     return redirect()->back()->withInput();
                }
                if (!empty($request->file('fr_lyrics'))) {
                    $file_extension = $request->file('fr_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('fr_lyrics'));
                        $imagePath = $s;
                        $data->fr_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->fr_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('name',' The fr lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }else {
                    $request->session()->flash('alert-danger', 'Invalid File');
                     return redirect()->back()->withInput();
                }
                if (!empty($request->file('ur_lyrics'))) {
                    $file_extension = $request->file('ur_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('ur_lyrics'));
                        $imagePath = $s;
                        $data->ur_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->ur_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('name',' The ur lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }else {
                    $request->session()->flash('alert-danger', 'Invalid File');
                     return redirect()->back()->withInput();
                }
                if (!empty($request->file('hi_lyrics'))) {
                    $file_extension = $request->file('hi_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('hi_lyrics'));
                        $imagePath = $s;
                        $data->hi_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->hi_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('name',' The hi lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }else {
                    $request->session()->flash('alert-danger', 'Invalid File');
                     return redirect()->back()->withInput();
                }
                if (!empty($request->file('id_lyrics'))) {
                    $file_extension = $request->file('id_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('id_lyrics'));
                        $imagePath = $s;
                        $data->id_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->id_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('name',' The id lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }else {
                    $request->session()->flash('alert-danger', 'Invalid File');
                     return redirect()->back()->withInput();
                }
                if (!empty($request->file('ms_lyrics'))) {
                    $file_extension = $request->file('ms_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('ms_lyrics'));
                        $imagePath = $s;
                        $data->ms_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->ms_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('name',' The ms lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }else {
                    $request->session()->flash('alert-danger', 'Invalid File');
                     return redirect()->back()->withInput();
                }
                if (!empty($request->file('tr_lyrics'))) {
                    $file_extension = $request->file('tr_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('tr_lyrics'));
                        $imagePath = $s;
                        $data->tr_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->tr_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('name',' The tr lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }else {
                    $request->session()->flash('alert-danger', 'Invalid File');
                     return redirect()->back()->withInput();
                }
                $data->save();
                $request->session()->flash('alert-success', trans("admin_lang.record_add_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }


    public function edit($id) {
        $id = decrypt($id);

        $datas = $this->Models::where('id', $id)->first();
        $chapters = Chapter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        $reciters = Reciter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        $verses = Verse::where('status',1)->where('chapter_id',$datas->chapter_id)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'chapters' => $chapters,
            'reciters' => $reciters,
            'verses' => $verses,
        ];
        return view('admin.' . $this->pageUrl . '.edit', $data);
    }
    
    public function update(Request $request, $id) {
        $id = decrypt($id);
        $input = $request->all();
        $message = [
            //'title.required' => trans('validate.title_required'),
        ];
        $for_kids=0;
        if(isset($request->chapter_id)  && $request->chapter_id!=""){
            $for_kids = Chapter::where('id',$request->chapter_id)->where('for_kids',1)->count();
        }
        $file_validation = $for_kids==0?'nullable|mimes:mp3,wav':'required|mimes:mp3,wav,mov,mp4';
        $validator = Validator::make($input, [
            //"en_title" => "required|max:255",
            //"ar_title" => "required|max:255",
            //"description" => "required",
            "reciter_id" => "required|numeric",
            "chapter_id" => "required|numeric",
            'file' => $file_validation,
            'en_lyrics' => 'nullable',
            'ar_lyrics' => 'nullable',
            'fr_lyrics' => 'nullable',
            'ur_lyrics' => 'nullable',
            'hi_lyrics' => 'nullable',
            'id_lyrics' => 'nullable',
            'ms_lyrics' => 'nullable',
            'tr_lyrics' => 'nullable',
                ], $message);
        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $data = $this->Models::where(['id' => $id])->first();
                if (!isset($data)) {
                    $data = new $this->Models;
                }
                //$data->en_title = $input['en_title'];
                //$data->ar_title = $input['ar_title'];
                //$data->description = $input['description'];
                $data->chapter_id = $input['chapter_id'];
                $data->reciter_id = $input['reciter_id'];
                
                if (!empty($request->file('file'))) {
                    $file_extension = $request->file('file')->getClientOriginalExtension();
                    $size = getimagesize($request->file('file'));
                    if (in_array($file_extension,['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3','WAV','wav','WMA','wma','AAC','aac','MPEG','mpeg'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'verses';
                        $s = Storage::put($imagePath, ($request->file('file')));
                        $imagePath = $s;
                        $data->file = $imagePath;
                        $data->type = 'audio';

                        $audio = new VIDEOSTREAM;
                        $audio->load($request->file('file'));
                        $data->file_duration = ($audio->getDuration());
                        if (in_array($file_extension, ['MP3','mp3'])) {
                            $wavFile = str_replace(".mp3",".wav",$imagePath);
                            $audio->convertMp3ToWav($wavFile);
                            //$m4aFile = str_replace(".mp3",".m4a",$imagePath);
                            //$audio->convertMp3ToM4a($m4aFile);
                        }elseif (in_array($file_extension, ['WAV','wav'])) {
                            //$m4aFile = str_replace(".wav",".m4a",$imagePath);
                            //$audio->convertMp3ToM4a($m4aFile);
                        }
                    }else if (in_array($file_extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI','mkv','MKV','flv','FLV','MPEG-2','mpeg-2'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'verses';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $imagePath = $s;
                        $data->file = $imagePath;
                        $data->type = 'video';
                        $audio = new VIDEOSTREAM;
                        $audio->load($request->file('file'));
                        $data->file_duration = ($audio->getDuration());
                    }
                    
                }
                if (!empty($request->file('en_lyrics'))) {
                    $file_extension = $request->file('en_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('en_lyrics'));
                        $imagePath = $s;
                        $data->en_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->en_lyrics_time = getTimeByLyrics($content);
                    }
                    else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('en_lyrics',' The en lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }

                    
                }
                if (!empty($request->file('ar_lyrics'))) {
                    $file_extension = $request->file('ar_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('ar_lyrics'));
                        $imagePath = $s;
                        $data->ar_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->ar_lyrics_time = getTimeByLyrics($content);
                    }
                    else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('ar_lyrics',' The ar lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                    
                }
                if (!empty($request->file('fr_lyrics'))) {
                    $file_extension = $request->file('fr_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('fr_lyrics'));
                        $imagePath = $s;
                        $data->fr_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->fr_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('fr_lyrics',' The fr lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }
                if (!empty($request->file('ur_lyrics'))) {
                    $file_extension = $request->file('ur_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('ur_lyrics'));
                        $imagePath = $s;
                        $data->ur_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->ur_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('ur_lyrics',' The ur lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }
                if (!empty($request->file('hi_lyrics'))) {
                    $file_extension = $request->file('hi_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('hi_lyrics'));
                        $imagePath = $s;
                        $data->hi_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->hi_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('hi_lyrics',' The hi lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }
                if (!empty($request->file('id_lyrics'))) {
                    $file_extension = $request->file('id_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('id_lyrics'));
                        $imagePath = $s;
                        $data->id_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->id_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('id_lyrics',' The id lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }
                if (!empty($request->file('ms_lyrics'))) {
                    $file_extension = $request->file('ms_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('ms_lyrics'));
                        $imagePath = $s;
                        $data->ms_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->ms_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('ms_lyrics',' The ms lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }
                if (!empty($request->file('tr_lyrics'))) {
                    $file_extension = $request->file('tr_lyrics')->getClientOriginalExtension();
                    if (in_array($file_extension,['lrc', 'LRC'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'lyrics';
                        $s = Storage::put($imagePath, $request->file('tr_lyrics'));
                        $imagePath = $s;
                        $data->tr_lyrics = $imagePath;
                        $content = file_get_contents(config('app.cdn_url').$imagePath);
                        $data->tr_lyrics_time = getTimeByLyrics($content);
                    }else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('tr_lyrics',' The tr lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                }
                $data->save();
                $request->session()->flash('alert-success', trans("admin_lang.record_update_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function show(Request $request,$id) {
        $id = decrypt($id);
        $category = $this->Models::findOrFail($id);
        $sdata = [
            'page_title' => 'Admin | Manage  '.ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'id'=> encrypt($id),
        ];
        return view('admin.' . $this->pageUrl . '.view', $sdata);
    }

    public function updateStatus(Request $request) {
        $id = $request->id;
        try {
            $data = $this->Models::findOrFail($id);
            $data->status = $request->status;
            $data->save();
            return response(['label'=>trans('admin_lang.status_change'),'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
   
        } catch (ModelNotFoundException $e) {
            return response(['label'=>trans('admin_lang.error'),'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy(Request $request) {
        $id = decrypt($request->id);
        try {
            $data = $this->Models::findOrFail($id);
            $data->delete();
            return response(['label'=>trans('admin_lang.record_delete'),'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label'=>trans('admin_lang.error'),'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
