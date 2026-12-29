<?php

namespace App\Http\Controllers\Admin;

use App\Models\Banner;
use Illuminate\View\View;
use Illuminate\Support\Str;
use App\Models\MobileScreen;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Response;

class BannerController extends Controller
{
    public $pageUrl = "banner";
    public $langPath = "banner";
    public $pageTitle = 'Admin | Manage';
    public Banner $Models;
    public array $sortable_columns = [];

    public function __construct()
    {
        $this->Models = new Banner();

        $this->sortable_columns = [
            0 => 'banners.id',
            2 => 'banners.created_at'
        ];
    }

    /**
     * Display a listing of the resource.
     */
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
            // echo "<pre>";
            // print_r($data);exit;
            foreach ($data as $value) {
                $u['DT_RowId'] = $start + $i;
                $u['image'] = '<img src="' . $value->image . '" width="80">';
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
                        '" data-base_url="' . routeUser($this->pageUrl . '.index', null) . '"><i class="fas fa-trash"></i></a>';
                }
                $u['actions'] .= '</div>';
                $datas[] = $u;
                $i++;
                unset($u);
            }
            return [
                "draw" => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal" => intval($totaldata),
                "data" => $datas
            ];
        }

        return view("admin.{$this->pageUrl}.index", [
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view("admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'screens' => MobileScreen::pluck('title', 'id'),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'image' => 'required|mimes:jpeg,png,jpg',
            'mobile_screen_id' => ['sometimes', 'nullable', Rule::exists(MobileScreen::class, 'id')],
        ]);

        $banner = new $this->Models;
        $banner->status = true;
        $banner->mobile_screen_id = $request->mobile_screen_id;

        if ($request->hasFile('image')) {
            if (in_array(Str::lower($request->file('image')->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])) {
                $banner->image = Storage::put('banner', $request->file('image'));
            }
        }

        $banner->save();

        return redirect()->route("admin.{$this->pageUrl}.index")
            ->withAlertSuccess(__('admin_lang.record_add_success'));
    }

    /**
     * Display the specified resource.
     */
    public function show($id): View
    {
        return view("admin.{$this->pageUrl}.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'category' => $this->Models::findOrFail(decrypt($id)),
            'id' => encrypt($id),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id): View
    {
        return view("admin.{$this->pageUrl}.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata' => $this->Models::findOrFail(decrypt($id)),
            "langPath" => $this->langPath,
            'pagePath' => $this->pageUrl,
            'screens' => MobileScreen::pluck('title', 'id'),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function updateStatus(Request $request): Response
    {
        try {
            $data = $this->Models::findOrFail($request->id);
            $data->status = $request->status;
            $data->save();
            return response(['label' => trans('admin_lang.status_change'), 'msg' => trans('admin_lang.status_change_successfully'), 'status' => 'success']);
        } catch (ModelNotFoundException $e) {
            return response(['label' => trans('admin_lang.error'), 'msg' => $e->getMessage() . $e->getLine(), 'status' => 'failed']);
        }
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $banner = $this->Models->findOrFail(decrypt($id));

        $request->validate([
            'image' => ['nullable', 'mimes:jpeg,png,jpg'],
            'mobile_screen_id' => ['sometimes', 'nullable', Rule::exists(MobileScreen::class, 'id')],
        ]);

        $banner->mobile_screen_id = $request->mobile_screen_id;

        if ($request->hasFile('image')) {
            if (in_array(Str::lower($request->file('image')->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])) {
                $banner->image = Storage::put('banner', ($request->file('image')));
            }
        }

        $banner->save();

        return redirect()->route("admin.{$this->pageUrl}.index")->withAlertSuccess(__('admin_lang.record_update_success'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
            $data->delete();
            return response(['label' => trans('admin_lang.record_delete'), 'msg' => trans("admin_lang.record_delete_success"), 'status' => 'success']);
        } catch (ModelNotFoundException) {
            return response(['label' => trans('admin_lang.error'), 'msg' => trans('admin_lang.something_went_wrong'), 'status' => 'failed']);
        }
    }
}
