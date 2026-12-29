<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;

use App\Models\Chapter;
use App\Models\Verse;
use App\Models\Reciter;
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Auth;
use App\Lib\VIDEOSTREAM;
use Storage;

class VerseController extends Controller
{
    public $pageUrl = "verse";
    public $langPath = "verse";
    public $pageTitle = 'Admin | Manage';

    public function __construct() {
        $this->Models = new Verse();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
            3 => 'created_at'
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
                $u['title'] = $value->en_title;
                $u['chapter'] = @$value->chapter->en_title;
                //$fileExt = \File::extension($value->file);
                //$u['file'] = '<audio controls><source src="'.$value->file.'" type="audio/'.$fileExt.'">Your browser does not support the audio element.</audio>';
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
                    '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) . 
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
            $chapters = Chapter::orderBy('en_title')->pluck('en_title', 'id')->toArray();
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
            'chapters' => $chapters,
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request) {
        $categories = Chapter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        $reciters = Reciter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();

        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $categories,
            'reciters' => $reciters,
            'regions' =>[]
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }

    public function store(Request $request) {
        $input = $request->all();
        $message = [
            //'title.required' => trans('validate.title_required'),
            //'image.required' => trans('validate.image_required'),
        ];
        $validator = Validator::make($input, [
                    "en_title" => "required",
                    "ar_title" => "required",
                    "fr_title" => "required",
                    "ur_title" => "required",
                    "hi_title" => "required",
                    "id_title" => "required",
                    "ms_title" => "required",
                    "tr_title" => "required",
                    // "description" => "required",
                    "chapter_id" => "required|numeric",
                    //"reciter_id" => "required|numeric",
                    //'file' => 'required|mimes:M4A,m4a,FLAC,flac,MP3,mp3,WAV,wav,WMA,wma,AAC,aac,MPEG,mpeg',
                    //'en_lyrics' => 'required',
                    //'ar_lyrics' => 'required',
                        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $data = new $this->Models;
                $data->en_title = $input['en_title'];
                $data->ar_title = $input['ar_title'];
                $data->fr_title = $input['fr_title'];
                $data->ur_title = $input['ur_title'];
                $data->hi_title = $input['hi_title'];
                $data->id_title = $input['id_title'];
                $data->ms_title = $input['ms_title'];
                $data->tr_title = $input['tr_title'];
                $data->keyword = $input['keyword']??'';
                // $data->description = $input['description'];
                $data->chapter_id = $input['chapter_id'];
                //$data->reciter_id = $input['reciter_id'];
                $data->status = 1;
                
                /*if (!empty($request->file('file'))) {
                    $file_extension = $request->file('file')->getClientOriginalExtension();
                    $file_size = getimagesize($request->file('file'));
                    if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4','WAV','wav','WMA','wma','AAC','aac','MPEG','mpeg'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'verses';
                        $s = Storage::put($imagePath, ($request->file('file')));
                        $imagePath = 'storage/app/public/' . $s;
                        $data->file = $imagePath;
                        $data->type = 'audio';

                        $audio = new VIDEOSTREAM;
                        $audio->load($request->file('file'));
                        $data->file_duration = ($audio->getDuration());
                    }
                    else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                         return redirect()->back()->withInput();
                    }
                    if (!empty($request->file('en_lyrics'))) {
                        $file_extension = $request->file('en_lyrics')->getClientOriginalExtension();
                        if (in_array($file_extension,['lrc', 'LRC'])) {
                            $fileNameExtFile = time();
                            $fileName = $fileNameExtFile . '.' . $file_extension;
                            $imagePath = 'lyrics';
                            $s = Storage::put($imagePath, ($request->file('en_lyrics')));
                            $imagePath = 'storage/app/public/' . $s;
                            $data->en_lyrics = $imagePath;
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
                            $s = Storage::put($imagePath, ($request->file('ar_lyrics')));
                            $imagePath = 'storage/app/public/' . $s;
                            $data->ar_lyrics = $imagePath;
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
                }*/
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
        $categories = Chapter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        $reciters = Reciter::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => $categories,
            'reciters' => $reciters,
        ];
        return view('admin.' . $this->pageUrl . '.edit', $data);
    }
    
    public function update(Request $request, $id) {
        $id = decrypt($id);
        $input = $request->all();
        $message = [
            //'title.required' => trans('validate.title_required'),
        ];
        $validator = Validator::make($input, [
            "en_title" => "required",
            "ar_title" => "required",
            "fr_title" => "required",
            "ur_title" => "required",
            "hi_title" => "required",
            "id_title" => "required",
            "ms_title" => "required",
            "tr_title" => "required",
            // "description" => "required",
            //"reciter_id" => "required|numeric",
            "chapter_id" => "required|numeric",
            //'file' => 'nullable|mimes:M4A,m4a,FLAC,flac,MP3,mp3,WAV,wav,WMA,wma,AAC,aac,MPEG,mpeg',
            //'en_lyrics' => 'nullable',
            //'ar_lyrics' => 'nullable',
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
                $data->en_title = $input['en_title'];
                $data->ar_title = $input['ar_title'];
                $data->fr_title = $input['fr_title'];
                $data->ur_title = $input['ur_title'];
                $data->hi_title = $input['hi_title'];
                $data->id_title = $input['id_title'];
                $data->ms_title = $input['ms_title'];
                $data->tr_title = $input['tr_title'];
                $data->keyword = $input['keyword']??'';
                // $data->description = $input['description'];
                $data->chapter_id = $input['chapter_id'];
                //$data->reciter_id = $input['reciter_id'];
                
                /*if (!empty($request->file('file'))) {
                    $file_extension = $request->file('file')->getClientOriginalExtension();
                    $size = getimagesize($request->file('file'));
                    if (in_array($file_extension,['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3','WAV','wav','WMA','wma','AAC','aac','MPEG','mpeg'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'verses';
                        $s = Storage::put($imagePath, ($request->file('file')));
                        $imagePath = 'storage/app/public/' . $s;
                        $data->file = $imagePath;
                        $data->type = 'audio';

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
                        $s = Storage::put($imagePath, ($request->file('en_lyrics')));
                        $imagePath = 'storage/app/public/' . $s;
                        $data->en_lyrics = $imagePath;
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
                        $s = Storage::put($imagePath, ($request->file('ar_lyrics')));
                        $imagePath = 'storage/app/public/' . $s;
                        $data->ar_lyrics = $imagePath;
                    }
                    else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                        $validator = $validator->errors()->add('ar_lyrics',' The ar lyrics must be a file of type: lrc, LRC.');
                        return back()->withInput()->withErrors($validator);
                         return redirect()->back()->withInput();
                    }
                    
                }*/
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

    public function destroy($id) {
        $id = decrypt($id);
        try {
            $data = $this->Models::findOrFail($id);
            $data->delete();
            return response(['label'=>trans('admin_lang.record_delete'),'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label'=>trans('admin_lang.error'),'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
