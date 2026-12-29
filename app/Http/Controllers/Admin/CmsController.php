<?php

namespace App\Http\Controllers\Admin;

use App\Models\Cms;
use App\Models\Permission;
use App\Models\PermissionRole;
use Auth;
use Valid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Config;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Storage;
use Illuminate\Support\Str;

class CmsController extends Controller {

    public $pageUrl = "cms";
    public $langPath = "cms";

    public function __construct() {
        $this->Models = new Cms();
        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
            2 => 'en_description',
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

            $totaldata = $this->Models->getModel($limit, $start, $search, $this->sortable_columns[$orderby], $order)->count();
            $response = $this->Models->getModel($limit, $start, $search, $this->sortable_columns[$orderby], $order)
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
                $u['title'] = Str::words(ucfirst($value->en_title));
                $u['description'] = Str::words($value->en_content, 40);
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                //$u['actions'] .= createDeleteAction($this->pageUrl . '.delete', ['id' => encrypt($value->id)], $this->pageUrl . '.index');
                $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.destroy', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
            'pagePath' => $this->pageUrl,
            'langPath' => $this->langPath,
            'page_title' => 'Admin | Manage ' . ucwords(trans('admin_lang.' . $this->langPath)),
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request) {
        $data = [
            "page_title" => "Admin | Manage " . ucwords(trans('admin_lang.' . $this->langPath)),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }

    public function store(Request $request) {
        $input = $request->all();
        $validator = Validator::make($input, [
                    'en_title' => 'required|max:255',
                    'ar_title' => 'required|max:255',
                    "fr_title" => "required|max:255",
                    "ur_title" => "required|max:255",
                    "hi_title" => "required|max:255",
                    "id_title" => "required|max:255",
                    "ms_title" => "required|max:255",
                    "tr_title" => "required|max:255",
                    'en_content' => 'required',
                    'ar_content' => 'required',
                    'fr_content' => 'required',
                    'ur_content' => 'required',
                    'hi_content' => 'required',
                    'id_content' => 'required',
                    'ms_content' => 'required',
                    'tr_content' => 'required',
        ]);

        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {

            $data = new $this->Models;
            $data->en_title = $input['en_title'];
            $data->ar_title = $input['ar_title'];
            $data->fr_title = $input['fr_title'];
            $data->ur_title = $input['ur_title'];
            $data->hi_title = $input['hi_title'];
            $data->id_title = $input['id_title'];
            $data->ms_title = $input['ms_title'];
            $data->tr_title = $input['tr_title'];
            $data->en_content = !empty($input['en_content']) ? $input['en_content'] : '';
            $data->ar_content = !empty($input['ar_content']) ? $input['ar_content'] : '';
            $data->fr_content = !empty($input['fr_content']) ? $input['fr_content'] : '';
            $data->ur_content = !empty($input['ur_content']) ? $input['ur_content'] : '';
            $data->hi_content = !empty($input['hi_content']) ? $input['hi_content'] : '';
            $data->id_content = !empty($input['id_content']) ? $input['id_content'] : '';
            $data->ms_content = !empty($input['ms_content']) ? $input['ms_content'] : '';
            $data->tr_content = !empty($input['tr_content']) ? $input['tr_content'] : '';
            $data->slug = Str::slug($input['en_title'], '-');
            $data->save();

            $request->session()->flash('alert-success', trans("admin_lang.record_add_success"));
            return redirectRoute($this->pageUrl . '.index');
        }
    }

    public function edit($id) {
        $id = decrypt($id);
        $datas = Cms::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | Update  ' . ucwords(trans('admin_lang.' . $this->langPath)),
            'sdata' => $datas,
            'pagePath' => $this->pageUrl,
            "langPath" => $this->langPath,
        ];

        return view('admin.' . $this->pageUrl . '.edit', $data);
    }

    public function update(Request $request, $id) {
        $id = decrypt($id);
        $data = Cms::where('id', $id)->first();
        $input = $request->all();
        $validator = Validator::make($input, [
                    'en_title' => 'required|max:255',
                    'ar_title' => 'required|max:255',
                    "fr_title" => "required|max:255",
                    "ur_title" => "required|max:255",
                    "hi_title" => "required|max:255",
                    "id_title" => "required|max:255",
                    "ms_title" => "required|max:255",
                    "tr_title" => "required|max:255",
                    'en_content' => 'required',
                    'ar_content' => 'required',
                    'fr_content' => 'required',
                    'ur_content' => 'required',
                    'hi_content' => 'required',
                    'id_content' => 'required',
                    'ms_content' => 'required',
                    'tr_content' => 'required',
        ]);
        if (!$this->validate_admin($validator)) {
            $errors = $validator->errors();
            return back()->withErrors($errors)->withInput();
        } else {
            try {
                $data->en_title = $input['en_title'];
                $data->ar_title = $input['ar_title'];
                $data->fr_title = $input['fr_title'];
                $data->ur_title = $input['ur_title'];
                $data->hi_title = $input['hi_title'];
                $data->id_title = $input['id_title'];
                $data->ms_title = $input['ms_title'];
                $data->tr_title = $input['tr_title'];
                $data->en_content = !empty($input['en_content']) ? $input['en_content'] : '';
                $data->ar_content = !empty($input['ar_content']) ? $input['ar_content'] : '';
                $data->fr_content = !empty($input['fr_content']) ? $input['fr_content'] : '';
                $data->ur_content = !empty($input['ur_content']) ? $input['ur_content'] : '';
                $data->hi_content = !empty($input['hi_content']) ? $input['hi_content'] : '';
                $data->id_content = !empty($input['id_content']) ? $input['id_content'] : '';
                $data->ms_content = !empty($input['ms_content']) ? $input['ms_content'] : '';
                $data->tr_content = !empty($input['tr_content']) ? $input['tr_content'] : '';
                $data->save();
                $request->session()->flash('alert-success', trans("admin_lang.record_update_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $message = trans("admin_lang.record_update_failed");
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function show(Request $request) {
        $id = decrypt($request->id);
        $datas = Cms::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | View  ' . ucwords(trans('admin_lang.' . $this->langPath)),
            'sdata' => $datas,
            'pagePath' => $this->pageUrl,
            "langPath" => $this->langPath,
        ];
        return view('admin.' . $this->pageUrl . '.view', $data);
    }

    public function updateStatus(Request $request) {
        $id = $request->id;
        try {
            $data = Cms::findOrFail($id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => 'Record Update', 'msg' => trans("admin_lang.status_update_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            $request->session()->flash('alert-danger', trans("admin_lang.status_update_failed"));
        }
    }

    public function destroy($id) {
        $id = decrypt($id);
        try {
            $data = Cms::findOrFail($id);
            $data->delete();
            return response(['label' => 'Record Delete', 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.something_went_wrong"), 'status' => 'failed']);
        }
    }

}
