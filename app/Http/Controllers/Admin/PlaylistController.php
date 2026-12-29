<?php

namespace App\Http\Controllers\Admin;

use App\Models\Song;
use App\Lib\AzuraRadio;
use App\Models\Reciter;
use App\Models\Playlist;
use App\Models\TimeSlot;
use App\Models\ReciterVerse;
use Illuminate\Http\Request;
use App\Enums\PlaylistModule;
use App\Models\DuaSubcategory;
use App\Models\ReciterChapter;
use App\Models\AthkarSubcategory;
use App\Http\Controllers\Controller;
use App\Jobs\UploadPlaylistAudio;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PlaylistController extends Controller
{
    public $pageUrl = "playlist";
    public $langPath = "playlist";
    public $pageTitle = 'Admin | Manage';
    public $Models;
    public $week_days = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday'
    ];
    public $sortable_columns = [
        0 => 'id',
        1 => 'en_title',
    ];

    public function __construct() {
        $this->Models = new Playlist();
    }

    public function index(Request $request) {
        $time_slots = TimeSlot::pluck('en_title','id')->toArray();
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
                $u['time_slot'] = @$time_slots[$value->time_slot_id];
                $u['day'] = @$this->week_days[$value->day];
                $u['created_at'] = $value->created_at->format('M d, Y');
                //$u['status'] = createStatus($value->status, $value->id, ['1' => 'Active', '0' => 'Inactive'], 'changeStatus', $this->pageUrl . '.status')->toHtml();
                $u['actions'] = '<div class="btn-group" role="group" aria-label="User Actions">';
                if (Auth::user()->role_id != 2) {
                    $u['actions'] .= createEditAction($this->pageUrl . '.edit', [encrypt($value->id)]);
                    $u['actions'] .= createViewAction($this->pageUrl . '.show', [encrypt($value->id)]);
                    $u['actions'] .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger delete-cat" title="' . __('admin_lang.delete') . '" data-msg="' . __('admin_lang.delete_msg') . '" data-route="' . routeUser($this->pageUrl . '.delete', [encrypt($value->id)]) . '" data-base_url="' . routeUser($this->pageUrl . '.index',null) . '"><i class="fas fa-trash"></i></a>';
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
        return view("admin.{$this->pageUrl}.index", $data);
    }

    public function create(): View
    {
        return view("admin.{$this->pageUrl}.create", [
            "page_title" => "Admin | Manage " . ucwords('playlist'),
            "langPath" => 'playlist',
            'pagePath' => 'playlist',
            'station_id' => env('ADMIN_STATION_ID'),
            'time_slots' => TimeSlot::pluck('en_title','id'),
            'week_days' => $this->week_days,
            'songs' => [], //Song::where('type','audio')->pluck('en_title','id')->toArray();
            'reciters' => Reciter::whereStatus(true)->orderBy('en_title')->pluck('en_title','id'),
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
            "time_slot_id" => "required",
            "data" => ['required', 'array', 'min:1'],
            "data.*.module" => "required",
            "data.*.reciter_id" => "required",
            "data.*.item_id" => "required",
        ]);

        if (!$this->validate_admin($validator)) {
            return back()->withErrors($validator->errors())->withInput();
        }

        if (Playlist::where('day', $request->day)->where('time_slot_id', $request->time_slot_id)->exists()) {
            session()->flash(
                'alert-danger',
                'You already added for that day, please add for another day or update the existing one.'
            );
            return redirect()->back()->withInput();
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
        $data->time_slot_id = $request->time_slot_id;
        $data->day = isset($request->day) ? $request->day : '';
        $data->modules = $request->collect('data')->pluck('module')->unique()->toArray();
        $data->reciters = $request->collect('data')->pluck('reciter_id')->unique()->toArray();
        $data->save();

        foreach ($request->input('data', []) as $object) {
            match (Arr::get($object, 'module')) {
                PlaylistModule::QuranStreaming->value => $data->reciterChapters()->attach(ReciterChapter::find(Arr::get($object, 'item_id'))),
                PlaylistModule::Quran->value => $data->reciterVerses()->attach(ReciterVerse::find(Arr::get($object, 'item_id'))),
                PlaylistModule::Dua->value => $data->duaSubcategories()->attach(DuaSubcategory::find(Arr::get($object, 'item_id'))),
                PlaylistModule::Athkar->value => $data->athkarSubcategories()->attach(AthkarSubcategory::find(Arr::get($object, 'item_id'))),
                PlaylistModule::Anasheed->value => $data->songs()->attach(Song::find(Arr::get($object, 'item_id'))),
            };
        }

        UploadPlaylistAudio::dispatch($data);

        session()->flash('alert-success', 'Playlist added successfully and will be visible in few minutes.');

        return redirectRoute('playlist.index');
    }

    public function show($id): View
    {
        return view("admin.{$this->pageUrl}.view", [
            'page_title' => 'Admin | Manage  ' . ucwords($this->pageUrl),
            'langPath' => $this->langPath,
            'pagePath' => $this->pageUrl,
            'playlist' => $this->Models::findOrFail(decrypt($id)),
            'time_slots' => TimeSlot::pluck('en_title', 'id'),
            'week_days' => $this->week_days,
            'id' => encrypt($id),
        ]);
    }

    public function edit($id): View
    {
        $playlist = $this->Models::with('audio.audio')->findOrFail(decrypt($id));

        return view("admin.{$this->pageUrl}.edit", [
            'page_title' => 'Admin | Edit  ' . ucwords('playlist'),
            'langPath' => 'playlist',
            'pagePath' => 'playlist',
            'sdata' => $playlist,
            'time_slots' => TimeSlot::pluck('en_title', 'id'),
            'week_days' => $this->week_days,
            'reciters' => Reciter::whereStatus(true)->orderBy('en_title')->pluck('en_title', 'id'),
            'playlist_data' => $this->songsData($playlist->reciters, $playlist->modules),
        ]);
    }

    public function update(Request $request, $id)
    {
        $data = $this->Models::findOrFail(decrypt($id));

        $validator = Validator::make($request->all(), [
            "en_title" => "required|max:250",
            "ar_title" => "required|max:250",
            "fr_title" => "required|max:250",
            "ur_title" => "required|max:250",
            "hi_title" => "required|max:250",
            "id_title" => "required|max:250",
            "ms_title" => "required|max:250",
            "tr_title" => "required|max:250",
            "time_slot_id" => "required",
            "data" => ['required', 'array', 'min:1'],
            "data.*.module" => "required",
            "data.*.reciter_id" => "required",
            "data.*.item_id" => "required",
        ]);

        if (!$this->validate_admin($validator)) {
            return back()->withErrors($validator->errors())->withInput();
        }

        if (Playlist::where('day', $request->day)->where('time_slot_id', $request->time_slot_id)->where('id', '!=', decrypt($id))->exists()) {
            session()->flash(
                'alert-danger',
                'You already added for that day, please add for another day or update the existing one.'
            );
            return redirect()->back()->withInput();
        }

        $data->en_title = $request->en_title;
        $data->ar_title = $request->ar_title;
        $data->fr_title = $request->fr_title;
        $data->ur_title = $request->ur_title;
        $data->hi_title = $request->hi_title;
        $data->id_title = $request->id_title;
        $data->ms_title = $request->ms_title;
        $data->tr_title = $request->tr_title;
        $data->time_slot_id = $request->time_slot_id;
        $data->day = $request->day ?? '';
        $data->modules = $request->collect('data')->pluck('module')->unique()->toArray();
        $data->reciters = $request->collect('data')->pluck('reciter_id')->unique()->toArray();
        $data->save();

        $data->audio()->delete();

        foreach ($request->data as $item) {
            match (Arr::get($item, 'module')) {
                PlaylistModule::QuranStreaming->value => $data->reciterChapters()->attach(ReciterChapter::find(Arr::get($item, 'item_id'))),
                PlaylistModule::Quran->value => $data->reciterVerses()->attach(ReciterVerse::find(Arr::get($item, 'item_id'))),
                PlaylistModule::Dua->value => $data->duaSubcategories()->attach(DuaSubcategory::find(Arr::get($item, 'item_id'))),
                PlaylistModule::Athkar->value => $data->athkarSubcategories()->attach(AthkarSubcategory::find(Arr::get($item, 'item_id'))),
                PlaylistModule::Anasheed->value => $data->songs()->attach(Song::find(Arr::get($item, 'item_id'))),
            };
        }

        AzuraRadio::emptyPlaylist(config('app.admin_station_id'), $data->playlist_id);

        UploadPlaylistAudio::dispatch($data);

        $request->session()->flash('alert-success', 'Playlist updated successfully and will be visible in few minutes.');
        return redirectRoute('playlist.index');
    }

    public function destroy($id)
    {
        $playlist = Playlist::findOrFail(decrypt($id));

        if ($playlist->playlist_id) {
            AzuraRadio::deletePlaylist(env('ADMIN_STATION_ID'), $playlist->playlist_id);
        }

        $playlist->delete();

        return response([
            'label' => trans('admin_lang.record_delete'),
            'msg' => trans("admin_lang.record_delete_success"),
            'status' => 'success',
        ]);
    }

    public function getSongByReciterId(Request $request): string
    {
        return Blade::render('components.songs', ['data' => $this->songsData($request->reciter_id, $request->input('module', []))]);
    }

    protected function songsData($reciter_id, ?array $modules): array
    {
        $data = [];
        $modules ??= [];

        foreach (PlaylistModule::cases() as $case) {
            if(in_array($case->value, $modules)) {
                if ($case == PlaylistModule::QuranStreaming) {
                    $data[$case->value] = ReciterChapter::query()
                        ->select('id', 'chapter_id', 'reciter_id')
                        ->with('chapter:en_title,id', 'reciter:en_title,id')
                        ->whereHas('chapter')
                        ->whereHas('reciter')
                        ->whereType('audio')
                        ->whereIn('reciter_id', $reciter_id)
                        ->orderBy('reciter_id')
                        ->orderBy('chapter_id')
                        ->get()
                        ->mapWithKeys(fn ($item) => [$item->id => "{$item->chapter->en_title} ({$item->reciter->en_title})"]);
                }

                if ($case == PlaylistModule::Quran) {
                    $data[$case->value] = ReciterVerse::query()
                        ->select(['id', 'verse_id', 'reciter_id'])
                        ->whereHas('verse')
                        ->whereHas('reciter')
                        ->with('verse:en_title,id', 'reciter:en_title,id')
                        ->whereType('audio')
                        ->whereIn('reciter_id', $reciter_id)
                        ->get()
                        ->mapWithKeys(fn ($item) => [$item->id => "{$item->verse->en_title} ({$item->reciter->en_title})"]);
                }

                if ($case == PlaylistModule::Dua) {
                    $data[$case->value] = DuaSubcategory::query()
                        ->select('id', 'reciter_id', 'en_title')
                        ->with('singer:en_title,id')
                        ->whereType('audio')
                        ->whereHas('singer')
                        ->whereIn('reciter_id', $reciter_id)
                        ->orderBy('reciter_id')
                        ->orderBy('en_title')
                        ->get()
                        ->mapWithKeys(fn ($item) => [$item->id => "{$item->en_title} ({$item->singer->en_title})"]);
                }

                if ($case == PlaylistModule::Athkar) {
                    $data[$case->value] = AthkarSubcategory::query()
                        ->whereType('audio')
                        ->whereNotNull('audio')
                        ->orderBy('en_title')
                        ->pluck('en_title', 'id');
                }

                if ($case == PlaylistModule::Anasheed) {
                    $data[$case->value] = Song::query()
                        ->whereType('audio')
                        ->whereIn('reciter_id', $reciter_id)
                        ->orderBy('en_title')
                        ->pluck('en_title', 'id');
                }
            }
        }

        return $data;
    }
}
?>