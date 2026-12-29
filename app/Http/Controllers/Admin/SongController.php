<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Lib\VIDEOSTREAM;
use App\Models\MusicAlbum;
use App\Models\Reciter;
use App\Models\Song;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SongController extends Controller
{
    public $pageUrl   = "song";
    public $langPath  = "song";
    public $pageTitle = 'Admin | Manage';
    public $Models;
    public $sortable_columns = [
        0 => 'id',
        1 => 'en_title',
        3 => 'created_at',
    ];

    public function __construct()
    {
        $this->Models = new Song();
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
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
            $totaldata        = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)->count();
            $response         = $this->Models->getModel($limit, $start, $search, $sortable_columns[$orderby], $order)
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
            $return = [
                "draw"            => intval($draw),
                "recordsFiltered" => intval($totaldata),
                "recordsTotal"    => intval($totaldata),
                "data"            => $datas,
            ];
            return $return;
        }

        return view("admin.{$this->pageUrl}.index", [
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'page_title' => 'Admin | Manage ' . ucwords($this->pageUrl),
        ]);
    }

    public function create(): View
    {
        return view("admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords($this->pageUrl),
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'categories' => MusicAlbum::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
            'reciters'   => Reciter::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
            'regions'    => [],
        ]);
    }

    public function store(Request $request)
    {
        $for_kids = MusicAlbum::find($request->music_album_id)?->for_kids;

        $validator = Validator::make($request->all(), [
            "en_title"       => "required|max:250",
            "ar_title"       => "required|max:250",
            "fr_title"       => "required|max:250",
            "ur_title"       => "required|max:250",
            "hi_title"       => "required|max:250",
            "id_title"       => "required|max:250",
            "ms_title"       => "required|max:250",
            "tr_title"       => "required|max:250",
            "music_album_id" => "required|numeric",
            "reciter_id"     => "numeric|nullable",
            'image'          => 'required|mimes:jpeg,png,jpg',
            'file'           => $for_kids ? 'required|mimes:MP3,mp3,MP4,WAV,wav,mov,mp4' : 'required|mimes:MP3,mp3,MP4,mp4,WAV,wav',
        ]);

        if (!$this->validate_admin($validator)) {
            return back()->withErrors($validator->errors())->withInput();
        }

        $data                 = new $this->Models;
        $data->en_title       = $request->en_title;
        $data->ar_title       = $request->ar_title;
        $data->fr_title       = $request->fr_title;
        $data->ur_title       = $request->ur_title;
        $data->hi_title       = $request->hi_title;
        $data->id_title       = $request->id_title;
        $data->ms_title       = $request->ms_title;
        $data->tr_title       = $request->tr_title;
        $data->music_album_id = $request->music_album_id;
        $data->reciter_id     = $request->reciter_id ?? '';
        $data->status         = true;

        if (
            $request->hasFile('image') &&
            in_array($request->file('image')->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])
        ) {
            $data->image = Storage::put('songs', $request->file('image'));
        }

        if (
            $request->hasFile('file') &&
            in_array(
                $request->file('file')->getClientOriginalExtension(),
                ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg']
            )
        ) {
            $data->file = Storage::put('songs', $request->file('file'));
            $data->type = $request->file('file')->getClientOriginalExtension() == 'mp4' ? 'video' : 'audio';

            $audio = new VIDEOSTREAM;
            $audio->load($request->file('file'));
            $data->duration = $audio->getDuration();
        }

        $data->save();
        session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute("{$this->pageUrl}.index");
    }

    public function edit($id)
    {
        return view("admin.{$this->pageUrl}.edit", [
            'page_title' => 'Admin | Update ' . ucwords($this->pageUrl),
            'sdata'      => $this->Models::findOrfail(decrypt($id)),
            "langPath"   => $this->langPath,
            'pagePath'   => $this->pageUrl,
            'categories' => MusicAlbum::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
            'reciters'   => Reciter::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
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
            "en_title"       => "required|max:255",
            "ar_title"       => "required|max:255",
            "fr_title"       => "required|max:255",
            "ur_title"       => "required|max:255",
            "hi_title"       => "required|max:255",
            "id_title"       => "required|max:255",
            "ms_title"       => "required|max:255",
            "tr_title"       => "required|max:255",
            "reciter_id"     => "required|numeric",
            "music_album_id" => "required|numeric",
            'image'          => 'nullable|mimes:jpeg,png,jpg',
            'file'           => 'nullable|mimes:MP3,mp3,MP4,mp4,WAV,wav',
        ]);

        if (!$this->validate_admin($validator)) {
            return back()->withErrors($validator->errors())->withInput();
        }

        $data->en_title       = $request->en_title;
        $data->ar_title       = $request->ar_title;
        $data->fr_title       = $request->fr_title;
        $data->ur_title       = $request->ur_title;
        $data->hi_title       = $request->hi_title;
        $data->id_title       = $request->id_title;
        $data->ms_title       = $request->ms_title;
        $data->tr_title       = $request->tr_title;
        $data->music_album_id = $request->music_album_id;
        $data->reciter_id     = $request->reciter_id;

        if (
            $request->hasFile('image') &&
            in_array($request->file('image')->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])
        ) {
            $data->image = Storage::put('songs', $request->file('image'));
        }

        if (
            $request->hasFile('file') &&
            in_array(
                $request->file('file')->getClientOriginalExtension(),
                ['M4A', 'm4a', 'FLAC', 'flac', 'MP3', 'mp3', 'MP4', 'mp4', 'WAV', 'wav', 'WMA', 'wma', 'AAC', 'aac', 'MPEG', 'mpeg']
            )
        ) {
            $data->file = Storage::put('songs', $request->file('file'));
            $data->type = $request->file('file')->getClientOriginalExtension() == 'mp4' ? 'video' : 'audio';

            $audio = new VIDEOSTREAM;
            $audio->load($request->file('file'));
            $data->duration = $audio->getDuration();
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

    public function destroy($id)
    {
        try {
            $data = $this->Models::findOrFail(decrypt($id));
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
