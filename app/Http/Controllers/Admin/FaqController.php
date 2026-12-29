<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Faq;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class FaqController extends Controller {

    public $pageUrl = "faq";
    public $pageTitle = 'Admin | Manage';
    public $langPath = "faq";

    public function __construct() {
        $this->Models = new Faq();

        $this->sortable_columns = [
            0 => 'id',
            1 => 'en_title',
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
            $role_id = $request->input('role_id');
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
                $u['title'] = isset($value->en_title) ? Str::limit($value->en_title, 50) : '-';
                $u['description'] = Str::words($value->en_description,50);
                $u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                //$u['actions'] .= createDeleteAction($this->pageUrl . '.destroy', ['id' => encrypt($value->id)], $this->pageUrl . '.index');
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
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(Request $request) {
        $data = [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view('admin.' . $this->pageUrl . '.create', $data);
    }

    public function store(Request $request) {
        $input = $request->all();
        $message = [
            'en_title' => 'The title field required.',
            'ar_title' => 'The title field required.',
            'en_description' => 'The description field required.',
            'ar_description' => 'The description field required.',
        ];
        $validator = Validator::make($input, [
                    'en_title' => 'required|max:255',
                    'ar_title' => 'required|max:255',
                    "fr_title" => "required|max:255",
                    "ur_title" => "required|max:255",
                    "hi_title" => "required|max:255",
                    "id_title" => "required|max:255",
                    "ms_title" => "required|max:255",
                    "tr_title" => "required|max:255",
                    'en_description' => 'required',
                    'ar_description' => 'required',
                    'fr_description' => 'required',
                    'ur_description' => 'required',
                    'hi_description' => 'required',
                    'id_description' => 'required',
                    'ms_description' => 'required',
                    'tr_description' => 'required',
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
                $data->en_description = $input['en_description'];
                $data->ar_description = $input['ar_description'];
                $data->fr_description = $input['fr_description'];
                $data->ur_description = $input['ur_description'];
                $data->hi_description = $input['hi_description'];
                $data->id_description = $input['id_description'];
                $data->ms_description = $input['ms_description'];
                $data->tr_description = $input['tr_description'];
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

        $datas = Faq::where('id', $id)->first();
        $data = [
            'page_title' => 'Admin | Update  ' . ucwords($this->pageUrl),
            'sdata' => $datas,
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
        ];
        return view('admin.' . $this->pageUrl . '.edit', $data);
    }

    public function update(Request $request, $id) {
        $id = decrypt($id);
        $data = $this->Models::where('id', $id)->first();
        $input = $request->all();
        $message = [
            'en_title' => 'The title field id required.',
            'ar_title' => 'The title field id required.',
            'en_description' => 'The description field required.',
            'ar_description' => 'The description field required.',
        ];
        $validator = Validator::make($input, [
                    "en_title" => "required|max:255",
                    "ar_title" => "required|max:255",
                    "fr_title" => "required|max:255",
                    "ur_title" => "required|max:255",
                    "hi_title" => "required|max:255",
                    "id_title" => "required|max:255",
                    "ms_title" => "required|max:255",
                    "tr_title" => "required|max:255",
                    "en_description" => "required",
                    "ar_description" => "required",
                    'fr_description' => 'required',
                    'ur_description' => 'required',
                    'hi_description' => 'required',
                    'id_description' => 'required',
                    'ms_description' => 'required',
                    'tr_description' => 'required',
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
                $data->en_description = $input['en_description'];
                $data->ar_description = $input['ar_description'];
                $data->fr_description = $input['fr_description'];
                $data->ur_description = $input['ur_description'];
                $data->hi_description = $input['hi_description'];
                $data->id_description = $input['id_description'];
                $data->ms_description = $input['ms_description'];
                $data->tr_description = $input['tr_description'];
                $data->save();

                $request->session()->flash('alert-success', trans("admin_lang.record_update_success"));
                return redirectRoute($this->pageUrl . '.index');
            } catch (ModelNotFoundException $e) {
                $request->session()->flash('alert-danger', $message);
                return redirect()->back();
            }
        }
    }

    public function updateStatus(Request $request) {
        $id = $request->id;
        try {
            $data = $this->Models::findOrFail($id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => 'Status Change', 'msg' => trans("admin_lang.status_update_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.status_update_failed"), 'status' => 'failed']);
        }
    }

    public function destroy($id) {
        $id = decrypt($id);
        try {
            $data = Faq::findOrFail($id);
            $data->delete();
            return response(['label' => 'Record Delete', 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => 'Error', 'msg' => trans("admin_lang.something_went_wrong"), 'status' => 'failed']);
        }
    }

}
