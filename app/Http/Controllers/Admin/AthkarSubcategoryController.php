<?php

namespace App\Http\Controllers\Admin;

use App\Models\Reciter;
use App\Lib\VIDEOSTREAM;
use Illuminate\Http\Request;
use App\Models\AthkarCategory;
use App\Models\AthkarSubcategory;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AthkarSubcategoryController extends Controller
{
    public $pageUrl = "athkar_subcategory";
    public $langPath = "athkar_subcategory";
    public $pageTitle = 'Admin | Manage';
    public $Models;
    public $sortable_columns = [
        0 => 'id',
        1 => 'en_title',
        3 => 'created_at'
    ];

    public function __construct()
    {
        $this->Models = new AthkarSubcategory();
    }

    public function index(Request $request)
    {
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
                $u['DT_RowId'] = $start + $i;
                $u['title'] = $value->en_title;
                $u['category'] = $value->category['en_title'];
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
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

    public function create()
    {
        return view("admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'reciters' => Reciter::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
            'categories' => AthkarCategory::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
        ]);
    }

    public function store(Request $request)
    {
        $for_kids = AthkarCategory::find($request->athkar_category_id)?->for_kids;

        $validator = Validator::make($request->all(), [
            "en_title" => "required|max:250",
            "ar_title" => "required|max:250",
            "fr_title" => "required|max:250",
            "ur_title" => "required|max:250",
            "hi_title" => "required|max:250",
            "id_title" => "required|max:250",
            "ms_title" => "required|max:250",
            "tr_title" => "required|max:250",
            'athkar_category_id' => 'required',
            'en_description' => 'required',
            'ar_description' => 'required',
            'fr_description' => 'required',
            'ur_description' => 'required',
            'hi_description' => 'required',
            'id_description' => 'required',
            'ms_description' => 'required',
            'tr_description' => 'required',
            'audio' => $for_kids ? 'sometimes|nullable|mimes:mp3,wav,mov,mp4' : 'sometimes|nullable|mimes:mp3,wav',
        ]);

        if (!$this->validate_admin($validator)) {
            return back()->withErrors($validator->errors())->withInput();
        }

        $data = new $this->Models;
        $data->en_title = $request->en_title;
        $data->ar_title = $request->ar_title;
        $data->fr_title = $request->fr_title;
        $data->ur_title = $request->ur_title;
        $data->hi_title = $request->hi_title;
        $data->id_title = $request->id_title;
        $data->ms_title = $request->ms_title;
        $data->tr_title = $request->tr_title;
        $data->athkar_category_id = $request->athkar_category_id;
        $data->en_description = $request->en_description;
        $data->ar_description = $request->ar_description;
        $data->fr_description = $request->fr_description;
        $data->ur_description = $request->ur_description;
        $data->hi_description = $request->hi_description;
        $data->id_description = $request->id_description;
        $data->ms_description = $request->ms_description;
        $data->tr_description = $request->tr_description;
        $data->reciter_id = $request->reciter_id ?? 0;
        $data->status = true;

        if ($request->hasFile('audio')) {
            $extension = $request->file('audio')->getClientOriginalExtension();
            if (in_array($extension, ['mp3', 'wav'])) {
                $data->audio = Storage::put('athkar_subcategory', $request->file('audio'));
                $data->type = 'audio';
            } else if (in_array($extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                $data->audio = Storage::put('athkar_subcategory', $request->file('audio'));
                $data->type = 'video';
            }
            $audio = new VIDEOSTREAM;
            $audio->load($request->file('audio'));
            $data->duration = $audio->getDuration();
        } else {
            $data->type = 'text';
            $data->duration = 0;
        }

        $data->save();
        $request->session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id): View
    {
        return view("admin.{$this->pageUrl}.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $this->Models::findOrFail(decrypt($id)),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'categories' => AthkarCategory::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
            'reciters' => Reciter::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
        ]);
    }

    public function update(Request $request, $id)
    {
        try {
            $data = $this->Models::find(decrypt($id));
        } catch (ModelNotFoundException) {
            $request->session()->flash('alert-danger', []);
            return redirect()->back();
        }

        $for_kids = AthkarCategory::find($request->athkar_category_id)?->for_kids;

        $validator = Validator::make($request->all(), [
            "en_title" => "required|max:255",
            "ar_title" => "required|max:255",
            "fr_title" => "required|max:255",
            "ur_title" => "required|max:255",
            "hi_title" => "required|max:255",
            "id_title" => "required|max:255",
            "ms_title" => "required|max:255",
            "tr_title" => "required|max:255",
            "athkar_category_id" => "required",
            "en_description" => "required",
            "ar_description" => "required",
            'fr_description' => 'required',
            'ur_description' => 'required',
            'hi_description' => 'required',
            'id_description' => 'required',
            'ms_description' => 'required',
            'tr_description' => 'required',
            'audio' => $for_kids ? 'nullable|mimes:mp3,wav,mov,mp4' : 'nullable|mimes:mp3,wav',
        ]);

        if (!$this->validate_admin($validator)) {
            return back()->withErrors($validator->errors())->withInput();
        }

        $data->en_title = $request->en_title;
        $data->ar_title = $request->ar_title;
        $data->fr_title = $request->fr_title;
        $data->ur_title = $request->ur_title;
        $data->hi_title = $request->hi_title;
        $data->id_title = $request->id_title;
        $data->ms_title = $request->ms_title;
        $data->tr_title = $request->tr_title;
        $data->athkar_category_id = $request->athkar_category_id;
        $data->en_description = $request->en_description;
        $data->ar_description = $request->ar_description;
        $data->fr_description = $request->fr_description;
        $data->ur_description = $request->ur_description;
        $data->hi_description = $request->hi_description;
        $data->id_description = $request->id_description;
        $data->ms_description = $request->ms_description;
        $data->tr_description = $request->tr_description;
        $data->reciter_id = $request->reciter_id ?? 0;

        if ($request->hasFile('audio')) {
            $extension = $request->file('audio')->getClientOriginalExtension();
            if (in_array($extension, ['mp3', 'wav'])) {
                $data->audio = Storage::put('athkar_subcategory', $request->file('audio'));
                $data->type = 'audio';
            } else if (in_array($extension, ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'])) {
                $data->audio = Storage::put('athkar_subcategory', $request->file('audio'));
                $data->type = 'video';
            }

            $audio = new VIDEOSTREAM;
            $audio->load($request->file('audio'));
            $data->duration = $audio->getDuration();
        }

        $data->save();
        $request->session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id): View
    {
        return view("admin.{$this->pageUrl}.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $this->Models::with('category')->findOrFail(decrypt($id)),
            'id' => encrypt($id),
        ]);
    }

    public function updateStatus(Request $request)
    {
        try {
            $data = $this->Models::findOrFail($request->id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy($id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
            $data->delete();
            return response([
                'label' => trans('admin_lang.record_delete'),
                'msg' => trans("admin_lang.record_delete_success"),
                'status' => 'success'
            ]);
        } catch (ModelNotFoundException) {
            return response([
                'label' => trans('admin_lang.error'),
                'msg' => trans('admin_lang.something_went_wrong'),
                'status' => 'failed'
            ]);
        }
    }
}
