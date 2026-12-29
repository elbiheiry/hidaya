<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MusicAlbum;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class VideoAlbumController extends Controller
{
    public $pageUrl   = "video-albums";
    public $langPath  = "video-albums";
    public $pageTitle = 'Admin | Manage';
    public $Models;
    public $sortable_columns = [
        0 => 'id',
        1 => 'en_title',
        3 => 'created_at',
    ];

    public function __construct()
    {
        $this->Models = new MusicAlbum();
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $limit            = $request->input('length');
            $start            = $request->input('start');
            $search           = $request['search']['value'];
            $orderby          = $request['order']['0']['column'];
            $order            = $orderby != "" ? $request['order']['0']['dir'] : "";
            $draw             = $request['draw'];
            $sortable_columns = $this->sortable_columns;
            $totaldata        = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->whereForKids(true)->count();
            $response         = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
                ->whereForKids(true)
                ->offset($start)
                ->limit($limit)
                ->get();
            if (!$response) {
                $data   = [];
                $paging = [];
            } else {
                $data   = $response;
                $paging = $response;
            }

            $datas = array();
            $i     = 1;
            foreach ($data as $value) {
                $u['DT_RowId']   = $start + $i;
                $u['title']      = $value->en_title;
                $u['image']      = '<img src="' . $value->image . '" width="80">';
                $u['created_at'] = $value->created_at->format('M d, Y');
                $u['status']     = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions']    = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                }
                $u['actions'] .= '</div>';
                $datas[] = $u;
                $i++;
                unset($u);
            }
            $return = [
                "draw"            => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal"    => intval($totaldata),
                "data"            => $datas,
            ];
            return $return;
        }
        $data = [
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ];
        return view('admin.' . $this->pageUrl . '.index', $data);
    }

    public function create(): View
    {
        return view("admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'regions'    => [],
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
            'image'    => 'required|mimes:jpeg,png,jpg',
        ]);

        if (!$this->validate_admin($validator)) {
            return back()->withErrors($validator->errors())->withInput();
        }

        $data           = new $this->Models;
        $data->en_title = $request->en_title;
        $data->ar_title = $request->ar_title;
        $data->fr_title = $request->fr_title;
        $data->ur_title = $request->ur_title;
        $data->hi_title = $request->hi_title;
        $data->id_title = $request->id_title;
        $data->ms_title = $request->ms_title;
        $data->tr_title = $request->tr_title;
        $data->for_kids = true;
        $data->status   = 1;

        if (
            $request->hasFile('image') &&
            in_array(
                $request->file('image')->getClientOriginalExtension(),
                ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF']
            )
        ) {
            $data->image = Storage::put('music_album', $request->file('image'));
        }

        $data->save();
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id)
    {
        return view("admin.{$this->pageUrl}.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata'      => $this->Models::findOrFail(decrypt($id)),
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
        ]);
    }

    public function update(Request $request, $id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
        } catch (ModelNotFoundException) {
            $request->session()->flash('alert-danger', []);
            return redirect()->back();
        }

        $validator = Validator::make($request->all(), [
            "en_title"        => "required|max:255",
            "ar_title"        => "required|max:255",
            "fr_title"        => "required|max:255",
            "ur_title"        => "required|max:255",
            "hi_title"        => "required|max:255",
            "id_title"        => "required|max:255",
            "ms_title"        => "required|max:255",
            "tr_title"        => "required|max:255",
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

        if (
            $request->hasFile('image') &&
            in_array(
                $request->file('image')->getClientOriginalExtension(),
                ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF']
            )
        ) {
            $data->image = Storage::put('music_album', $request->file('image'));
        }

        $data->save();
        $request->session()->flash('alert-success', trans("admin_lang.record_update_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function show($id)
    {
        return view("admin.{$this->pageUrl}.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath'   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'category'   => $this->Models::findOrFail(decrypt($id)),
            'id'         => encrypt($id),
        ]);
    }

    public function updateStatus(Request $request)
    {
        try {
            $data         = $this->Models::findOrFail($request->id);
            $data->status = $request->status;
            $data->save();

            return response([
                'label'  => trans('admin_lang.status_change'),
                'msg'    => trans('admin_lang.status_change_successfully'),
                'status' => 'success',
            ]);
        } catch (ModelNotFoundException) {
            return response([
                'label'  => trans('admin_lang.error'),
                'msg'    => trans('admin_lang.something_went_wrong'),
                'status' => 'failed',
            ]);
        }
    }

    public function destroy(Request $request)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($request->id));
            $data->delete();
            return response([
                'label'  => trans('admin_lang.record_delete'),
                'msg'    => trans("admin_lang.record_delete_success"),
                'status' => 'success',
            ]);
        } catch (ModelNotFoundException) {
            return response([
                'label'  => trans('admin_lang.error'),
                'msg'    => trans('admin_lang.something_went_wrong'),
                'status' => 'failed',
            ]);
        }
    }
}
