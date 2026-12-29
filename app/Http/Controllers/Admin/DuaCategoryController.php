<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DuaCategory;
use App\Models\DuaSubcategory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DuaCategoryController extends Controller
{
    public $pageUrl = "dua_category";
    public $langPath = "dua_category";
    public $pageTitle = 'Admin | Manage';
    public $Models;
    public $sortable_columns = [
        0 => 'id',
        1 => 'en_title',
        3 => 'created_at'
    ];

    public function __construct()
    {
        $this->Models = new DuaCategory();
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
                $u['image'] = '<img src="' . $value->image . '" width="80">';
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

    public function create(): View
    {
        return view("admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'regions' => []
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "en_title" => "required|max:250",
            "ar_title" => "required|max:250",
            "fr_title" => "required|max:250",
            "ur_title" => "required|max:250",
            "hi_title" => "required|max:250",
            "id_title" => "required|max:250",
            "ms_title" => "required|max:250",
            "tr_title" => "required|max:250",
            'image' => 'required|mimes:jpeg,png,jpg',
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
        $data->for_kids = $request->has('for_kids');
        $data->status = true;

        if (
            $request->hasFile('image') &&
            in_array(Str::lower($request->file('image')->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])
        ) {
            $data->image = Storage::put('dua_category', $request->file('image'));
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
        ]);
    }

    public function update(Request $request, $id)
    {
        $data = $this->Models::findOrFail(decrypt($id));

        $validator = Validator::make($request->all(), [
            "en_title" => "required|max:255",
            "ar_title" => "required|max:255",
            "fr_title" => "required|max:250",
            "ur_title" => "required|max:250",
            "hi_title" => "required|max:250",
            "id_title" => "required|max:250",
            "ms_title" => "required|max:250",
            "tr_title" => "required|max:250",
            'profile_picture' => 'nullable|mimes:jpeg,png,jpg',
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
        $data->for_kids = $request->has('for_kids');

        if (
            $request->hasFile('image') &&
            in_array(Str::lower($request->file('image')->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])
        ) {
            $data->image = Storage::put('dua_category', $request->file('image'));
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
            'category' => DuaCategory::findOrFail(decrypt($id)),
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
        } catch (ModelNotFoundException) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }

    public function destroy($id)
    {
        if (DuaSubcategory::where('dua_category_id', $id)->exists()) {
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_validation_failed"), 'status' => 'failed']);
        }

        try {
            $data = $this->Models::findOrFail(decrypt($id));
            $data->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
