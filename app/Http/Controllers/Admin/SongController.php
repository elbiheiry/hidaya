<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;

use App\Models\MusicAlbum;
use App\Models\Song;
use App\Models\Reciter;
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Auth;
use Storage;
use App\Lib\VIDEOSTREAM;

class SongController extends Controller
{
    public $pageUrl = "song";
    public $langPath = "song";
    public $pageTitle = 'Admin | Manage';

    public function __construct() {
        $this->Models = new Song();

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
                $u['image'] = '<img src="'.$value->image.'" width="80">';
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
        }
        $data = [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request) {
        $categories = MusicAlbum::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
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
        $for_kids=0;
        if(isset($request->music_album_id)  && $request->music_album_id!=""){
            $for_kids = MusicAlbum::where('id',$request->music_album_id)->where('for_kids',1)->count();
        }
        $file_validation = $for_kids==0?'required|mimes:MP3,mp3,WAV,wav':'required|mimes:MP3,mp3,WAV,wav,mov,mp4';
        $validator = Validator::make($input, [
                    "en_title" => "required|max:250",
                    "ar_title" => "required|max:250",
                    "fr_title" => "required|max:250",
                    "ur_title" => "required|max:250",
                    "hi_title" => "required|max:250",
                    "id_title" => "required|max:250",
                    "ms_title" => "required|max:250",
                    "tr_title" => "required|max:250",
                    "music_album_id" => "required|numeric",
                    "reciter_id" => "required|numeric",
                    'image' => 'required|mimes:jpeg,png,jpg',
                    'file' => $file_validation,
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
                $data->music_album_id = $input['music_album_id'];
                $data->reciter_id = $input['reciter_id'];
                $data->status = 1;
                if (!empty($request->file('image'))) {
                    $extension = $request->file('image')->getClientOriginalExtension();
                    $size = getimagesize($request->file('image'));
                    if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                        $fileNameExt = time();
                        $fileName = $fileNameExt . '.' . $extension;
                        $imagePath = 'songs';
                        $s = Storage::put($imagePath, $request->file('image'));
                        $data->image = $s;
                    }
                   
                }
                if (!empty($request->file('file'))) {
                    $file_extension = $request->file('file')->getClientOriginalExtension();
                    $file_size = getimagesize($request->file('file'));
                    if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3','WAV','wav','WMA','wma','AAC','aac','MPEG','mpeg'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'songs';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $data->file = $s;
                        $data->type = 'audio';

                        $audio = new VIDEOSTREAM;
                        $audio->load($request->file('file'));
                        $data->duration = $audio->getDuration();
                    }
                    else if (in_array($file_extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI','mkv','MKV','flv','FLV','MPEG-2','mpeg-2'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'songs';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $data->file = $s;
                        $data->type = 'video';

                        $audio = new VIDEOSTREAM;
                        $audio->load($request->file('file'));
                        $data->duration = $audio->getDuration();
                    }
                    else {
                        $request->session()->flash('alert-danger', 'Invalid File');
                         return redirect()->back()->withInput();
                    }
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
        $categories = MusicAlbum::where('status',1)->orderBy('en_title','asc')->pluck('en_title','id')->toArray();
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
        $for_kids=0;
        if(isset($request->music_album_id)  && $request->music_album_id!=""){
            $for_kids = MusicAlbum::where('id',$request->music_album_id)->where('for_kids',1)->count();
        }
        $file_validation = $for_kids==0?'nullable|mimes:MP3,mp3,WAV,wav':'nullable|mimes:MP3,mp3,WAV,wav,mov,mp4';
        $validator = Validator::make($input, [
            "en_title" => "required|max:255",
            "ar_title" => "required|max:255",
            "fr_title" => "required|max:255",
            "ur_title" => "required|max:255",
            "hi_title" => "required|max:255",
            "id_title" => "required|max:255",
            "ms_title" => "required|max:255",
            "tr_title" => "required|max:255",
            "reciter_id" => "required|numeric",
            "music_album_id" => "required|numeric",
            'image' => 'nullable|mimes:jpeg,png,jpg',
            'file' => $file_validation,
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
                $data->music_album_id = $input['music_album_id'];
                $data->reciter_id = $input['reciter_id'];
                if (!empty($request->file('image'))) {
                    $extension = $request->file('image')->getClientOriginalExtension();
                    $size = getimagesize($request->file('image'));
                    if (in_array($extension, ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
                        $fileNameExt = time();
                        $fileName = $fileNameExt . '.' . $extension;
                        $imagePath = 'songs';
                        $s = Storage::put($imagePath, $request->file('image'));
                        $data->image = $s;
                    }
                }
                if (!empty($request->file('file'))) {
                    $file_extension = $request->file('file')->getClientOriginalExtension();
                    $size = getimagesize($request->file('file'));
                    if (in_array($file_extension,['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3','WAV','wav','WMA','wma','AAC','aac','MPEG','mpeg'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'songs';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $data->file = $s;
                        $data->type = 'audio';
                    }else if (in_array($file_extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI','mkv','MKV','mpeg-2','MPEG-2','flv','FLV'])) {
                        $fileNameExtFile = time();
                        $fileName = $fileNameExtFile . '.' . $file_extension;
                        $imagePath = 'songs';
                        $s = Storage::put($imagePath, $request->file('file'));
                        $data->file = $s;
                        $data->type = 'video';
                    }
                    $audio = new VIDEOSTREAM;
                    $audio->load($request->file('file'));
                    $data->duration = $audio->getDuration();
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
