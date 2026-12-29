<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;

use App\Models\Quiz;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Auth;
use Storage;
use App\Lib\PushNotification;

class QuestionController extends Controller
{
    public $pageUrl = "question";
    public $langPath = "question";
    public $pageTitle = 'Admin | Manage';

    public function __construct() {
        $this->Models = new Question();
        $this->que_type = ['FILL_BLANK'=>'Fill in the Blank','AUDIO'=>'Audio','SINGLE_CHOICE'=>'Objective/Single Choice','SET_SEQUENCE'=>'Set Sequence'];
        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
            2 => 'type',
            3 => 'duration',
            4 => 'created_at'
        ];
    }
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
                $u['question'] = $value->en_question;
                $u['type'] = $this->que_type[$value->type];
                $u['quiz'] = $value->quiz->en_title;
                // $u['image'] = '<img src="'.$value->image.'" width="80">';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    // $u['actions'] .= '<a href="javascript:void(0)" 
                    // class="btn btn-xs btn-danger delete-cat" 
                    // title="' . __('admin_lang.delete') . 
                    // '" data-msg="' . __('admin_lang.delete_msg') . 
                    // '" data-route="' . routeUser($this->pageUrl . '.delete', ['id' => encrypt($value->id)]) . 
                    // '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
        $quezzes = Quiz::orderBy('en_title')->pluck('en_title','id')->toArray();
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'que_types' =>$this->que_type,
            'quezzes' => $quezzes,
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }

    public function store(Request $request) {
        $input = $request->all();
        $message = [
            'file.required_if' => "The file field is required.",
            //'en_question.required_if' => "The en question field is required.",
            //'ar_question.required_if' => "The ar question field is required.",
        ];
        $validator = Validator::make($input, [
                    "quiz_id" => "required",
                    "type" => "required",
                    'file'  => 'required_if:type,AUDIO|mimes:MP3,mp3,WAV,wav',
                    //'en_question'  => 'required_if:type,in:FILL_BLANK,MULTIPLE_CHOICE,SET_SEQUENCE,FILL_BLANK',
                    //'ar_question'  => 'required_if:type,in:FILL_BLANK,MULTIPLE_CHOICE,SET_SEQUENCE,FILL_BLANK',
                    "en_question" => "required",
                    "ar_question" => "required",
                    "fr_question" => "required",
                    "ur_question" => "required",
                    "hi_question" => "required",
                    "id_question" => "required",
                    "ms_question" => "required",
                    "tr_question" => "required",
                    "en_option1" => "required",
                    "en_option2" => "required",
                    "en_option3" => "required",
                    "en_option4" => "required",
                    "ar_option1" => "required",
                    "ar_option2" => "required",
                    "ar_option3" => "required",
                    "ar_option4" => "required",
                    "fr_option1" => "required",
                    "fr_option2" => "required",
                    "fr_option3" => "required",
                    "fr_option4" => "required",
                    "ur_option1" => "required",
                    "ur_option2" => "required",
                    "ur_option3" => "required",
                    "ur_option4" => "required",
                    "hi_option1" => "required",
                    "hi_option2" => "required",
                    "hi_option3" => "required",
                    "hi_option4" => "required",
                    "id_option1" => "required",
                    "id_option2" => "required",
                    "id_option3" => "required",
                    "id_option4" => "required",
                    "ms_option1" => "required",
                    "ms_option2" => "required",
                    "ms_option3" => "required",
                    "ms_option4" => "required",
                    "tr_option1" => "required",
                    "tr_option2" => "required",
                    "tr_option3" => "required",
                    "tr_option4" => "required",
                    "answer" => "required",
                        ], $message);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $data = new $this->Models;
                $data->quiz_id = $input['quiz_id'];
                $data->type = $input['type'];
                $data->en_question = $input['en_question'];
                $data->ar_question = $input['ar_question'];
                $data->fr_question = $input['fr_question'];
                $data->ur_question = $input['ur_question'];
                $data->hi_question = $input['hi_question'];
                $data->id_question = $input['id_question'];
                $data->ms_question = $input['ms_question'];
                $data->tr_question = $input['tr_question'];
                $data->en_option1 = $input['en_option1'];
                $data->en_option2 = $input['en_option2'];
                $data->en_option3 = $input['en_option3'];
                $data->en_option4 = $input['en_option4'];
                $data->ar_option1 = $input['ar_option1'];
                $data->ar_option2 = $input['ar_option2'];
                $data->ar_option3 = $input['ar_option3'];
                $data->ar_option4 = $input['ar_option4'];
                $data->fr_option1 = $input['fr_option1'];
                $data->fr_option2 = $input['fr_option2'];
                $data->fr_option3 = $input['fr_option3'];
                $data->fr_option4 = $input['fr_option4'];
                $data->ur_option1 = $input['ur_option1'];
                $data->ur_option2 = $input['ur_option2'];
                $data->ur_option3 = $input['ur_option3'];
                $data->ur_option4 = $input['ur_option4'];
                $data->hi_option1 = $input['hi_option1'];
                $data->hi_option2 = $input['hi_option2'];
                $data->hi_option3 = $input['hi_option3'];
                $data->hi_option4 = $input['hi_option4'];
                $data->id_option1 = $input['id_option1'];
                $data->id_option2 = $input['id_option2'];
                $data->id_option3 = $input['id_option3'];
                $data->id_option4 = $input['id_option4'];
                $data->ms_option1 = $input['ms_option1'];
                $data->ms_option2 = $input['ms_option2'];
                $data->ms_option3 = $input['ms_option3'];
                $data->ms_option4 = $input['ms_option4'];
                $data->tr_option1 = $input['tr_option1'];
                $data->tr_option2 = $input['tr_option2'];
                $data->tr_option3 = $input['tr_option3'];
                $data->tr_option4 = $input['tr_option4'];
                $data->answer = $input['answer'];
                $data->status = 1;
                if($input['type']=="AUDIO"){
                    if (!empty($request->file('file'))) {
                        $file_extension = $request->file('file')->getClientOriginalExtension();
                        if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4','WAV','wav','WMA','wma','AAC','aac','MPEG','mpeg'])) {
                            $fileNameExtFile = time();
                            $fileName = $fileNameExtFile . '.' . $file_extension;
                            $imagePath = 'quiz';
                            $s = Storage::put($imagePath, $request->file('file'));
                            $data->file = $s;
                        }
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
        $quezzes = Quiz::orderBy('en_title')->pluck('en_title','id')->toArray();
        $datas = $this->Models::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'que_types' =>$this->que_type,
            'quezzes' =>$quezzes,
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
            "quiz_id" => "required",
            "type" => "required",
            'file'  => 'nullable|mimes:MP3,mp3,WAV,wav',
            //'en_question'  => 'required_if:type,in:FILL_BLANK,MULTIPLE_CHOICE,SET_SEQUENCE,FILL_BLANK',
            //'ar_question'  => 'required_if:type,in:FILL_BLANK,MULTIPLE_CHOICE,SET_SEQUENCE,FILL_BLANK',
            "en_question" => "required",
            "ar_question" => "required",
            "fr_question" => "required",
            "ur_question" => "required",
            "hi_question" => "required",
            "id_question" => "required",
            "ms_question" => "required",
            "tr_question" => "required",
            "en_option1" => "required",
            "en_option2" => "required",
            "en_option3" => "required",
            "en_option4" => "required",
            "ar_option1" => "required",
            "ar_option2" => "required",
            "ar_option3" => "required",
            "ar_option4" => "required",
            "fr_option1" => "required",
            "fr_option2" => "required",
            "fr_option3" => "required",
            "fr_option4" => "required",
            "ur_option1" => "required",
            "ur_option2" => "required",
            "ur_option3" => "required",
            "ur_option4" => "required",
            "hi_option1" => "required",
            "hi_option2" => "required",
            "hi_option3" => "required",
            "hi_option4" => "required",
            "id_option1" => "required",
            "id_option2" => "required",
            "id_option3" => "required",
            "id_option4" => "required",
            "ms_option1" => "required",
            "ms_option2" => "required",
            "ms_option3" => "required",
            "ms_option4" => "required",
            "tr_option1" => "required",
            "tr_option2" => "required",
            "tr_option3" => "required",
            "tr_option4" => "required",
            "answer" => "required",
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
                $data->quiz_id = $input['quiz_id'];
                $data->type = $input['type'];
                $data->en_question = $input['en_question'];
                $data->ar_question = $input['ar_question'];
                $data->fr_question = $input['fr_question'];
                $data->ur_question = $input['ur_question'];
                $data->hi_question = $input['hi_question'];
                $data->id_question = $input['id_question'];
                $data->ms_question = $input['ms_question'];
                $data->tr_question = $input['tr_question'];
                $data->en_option1 = $input['en_option1'];
                $data->en_option2 = $input['en_option2'];
                $data->en_option3 = $input['en_option3'];
                $data->en_option4 = $input['en_option4'];
                $data->ar_option1 = $input['ar_option1'];
                $data->ar_option2 = $input['ar_option2'];
                $data->ar_option3 = $input['ar_option3'];
                $data->ar_option4 = $input['ar_option4'];
                $data->fr_option1 = $input['fr_option1'];
                $data->fr_option2 = $input['fr_option2'];
                $data->fr_option3 = $input['fr_option3'];
                $data->fr_option4 = $input['fr_option4'];
                $data->ur_option1 = $input['ur_option1'];
                $data->ur_option2 = $input['ur_option2'];
                $data->ur_option3 = $input['ur_option3'];
                $data->ur_option4 = $input['ur_option4'];
                $data->hi_option1 = $input['hi_option1'];
                $data->hi_option2 = $input['hi_option2'];
                $data->hi_option3 = $input['hi_option3'];
                $data->hi_option4 = $input['hi_option4'];
                $data->id_option1 = $input['id_option1'];
                $data->id_option2 = $input['id_option2'];
                $data->id_option3 = $input['id_option3'];
                $data->id_option4 = $input['id_option4'];
                $data->ms_option1 = $input['ms_option1'];
                $data->ms_option2 = $input['ms_option2'];
                $data->ms_option3 = $input['ms_option3'];
                $data->ms_option4 = $input['ms_option4'];
                $data->tr_option1 = $input['tr_option1'];
                $data->tr_option2 = $input['tr_option2'];
                $data->tr_option3 = $input['tr_option3'];
                $data->tr_option4 = $input['tr_option4'];
                $data->answer = $input['answer'];
                $data->status = 1;
                if($input['type']=="AUDIO"){
                    if (!empty($request->file('file'))) {
                        $file_extension = $request->file('file')->getClientOriginalExtension();
                        if (in_array($file_extension, ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4','WAV','wav','WMA','wma','AAC','aac','MPEG','mpeg'])) {
                            $fileNameExtFile = time();
                            $fileName = $fileNameExtFile . '.' . $file_extension;
                            $imagePath = 'quiz';
                            $s = Storage::put($imagePath, $request->file('file'));
                            $data->file = $s;
                        }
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

    public function show($id) {
        $id = decrypt($id);
        $category = $this->Models::with('quiz')->findOrFail($id);
        $sdata = [
            'page_title' => 'Admin | Manage  '.ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $category,
            'id'=> encrypt($id),
            'que_types' =>$this->que_type,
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
        // $id = decrypt($request->id);
        // try {
        //     $data = $this->Models::findOrFail($id);
        //     $data->delete();
        //     return response(['label'=>trans('admin_lang.record_delete'),'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        // } catch (ModelNotFoundException $e) {
        //     return response(['label'=>trans('admin_lang.error'),'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        // }
    }
}
