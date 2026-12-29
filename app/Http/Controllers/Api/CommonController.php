<?php

namespace App\Http\Controllers\Api;

use App\Helpers\PaginationHelper;
use App\Http\Controllers\ApiController;
use App\Http\Resources\VerseResource;
use Illuminate\Http\Request;
use App\Models\{AthkarCategory, AthkarSubcategory, Bookmark, Cms, MusicAlbum, Reciter, ReciterFollower, ReciterVerse, ReciterChapter, Chapter, Video, Contact, DuaCategory, Faq, ReciterVerseFavourite, Verse};
use Illuminate\Support\Facades\{App, Validator, Auth, Cache, DB, Mail, Config};

class CommonController extends ApiController
{

    public $locales;
    public function __construct($locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'])
    {
        $this->locales = $locales;

        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    /*
     * @Param Null
     * @Function used for get static pages
     * @return json
     */

    public function getPages(Request $request, $slug)
    {
        try {
            $data = Cms::where('slug', $slug)->first();
            if ($data) {
                $this->status = "true";
                $this->message = trans('api_common.page_get_success');
                $this->data = $data;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.page_not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /*
     * @Param Null
     * @Function used for get Faq
     * @return json
     */

    public function getFaq(Request $request)
    {
        try {
            $locale = App::getLocale();
            $select_fields = "id," . $locale . "_title as title,ar_description," . $locale . "_description as description";
            $data = Faq::selectRaw($select_fields)->where('status', 1)->get()->map(function ($query) {
                return [
                    'id' => $query->id,
                    'title' => $query->title,
                    "ar_description" => strip_tags($query->ar_description),
                    "description" => strip_tags($query->description),
                ];
            });
            if ($data[0]) {
                $this->status = "true";
                $this->message = trans('api_common.faq_get_success');
                $this->data = $data;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.faq_not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    public function contactUs(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email',
            'subject' => 'required',
            'message' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $data = new Contact;
                $data->name = $request->name ? $request->name : '';
                $data->email = $request->email ? $request->email : '';
                $data->subject = $request->subject ? $request->subject : '';
                $data->message = $request->message ? $request->message : '';
                $data->save();
                $data = ['name' => $data->name, 'email' => $data->email, 'subject' => $data->subject, 'description' => $data->message];
                $email_subject = 'Contact Us query';
                $admin_email = config('app.admin_email');
                if ($admin_email != "") {
                    Mail::send('emails.contact', $data, function ($message) use ($email_subject, $admin_email) {
                        $message->to($admin_email, env('APP_NAME', ''))->subject($email_subject);
                    });
                }
                $this->status = "true";
                $this->message = trans('api_common.contact.add');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /*
     * @author Rakesh Yadav
     * @Param Null
     * @Function used for get settings
     * @return json
     */
    public function getSetting()
    {
        try {
            $data['verse_in_group'] = Config::get('constants.verse_in_group');
            $data['repeate_every_verse'] = Config::get('constants.repeate_every_verse');
            $this->status = "true";
            $this->message = trans('api_common.settings');
            $this->data = $data;
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.resturant.somewrong');
            $this->data = [];
        }

        $this->response();
    }

    public function videos(Request $request)
    {

        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $select_field = "videos.id," . $locale . "_title as title,image,file,type,music_album_id,reciter_id,IFNULL(video_durations.duration,0) as duration";
                $select_fields = "id," . $locale . "_title as title";
                $select_fields_reciter = "id," . $locale . "_title as title," . $locale . "_description as description,image,is_favourite";

                if ($request->music_album_id) {
                    $music_album_id = $request->music_album_id;
                } else {
                    $music_album_id = 0;
                }
                if ($request->reciter_id) {
                    $reciter_id = $request->reciter_id;
                } else {
                    $reciter_id = 0;
                }
                $data = Video::selectRaw($select_field)
                    ->leftJoin('video_durations', 'videos.id', DB::raw('video_durations.video_id AND video_durations.user_id= "' . $user->id . '"'))
                    ->where(['status' => 1])
                    ->when($music_album_id, function ($q) use ($music_album_id) {
                        return $q->where('music_album_id', $music_album_id);
                    })
                    ->when($reciter_id, function ($q) use ($reciter_id) {
                        return $q->where('reciter_id', $reciter_id);
                    })
                    ->with(array('music_album' => function ($query) use ($select_fields) {
                        $query->selectRaw($select_fields);
                    }))
                    ->with(array('reciter' => function ($query) use ($select_fields_reciter) {
                        $query->selectRaw($select_fields_reciter);
                    }))
                    ->where(['status' => 1])->orderBy('videos.id', 'desc')->paginate(10);
                // $similar_music_albums = $this->getSimilarMusicAlbums($request->music_album_id);
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.videos.success');
                    $this->data['data'] = $data;
                    // $this->data['similar_music_albums'] = $similar_music_albums ?? [];
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.videos.not_found');
                    $this->data = [];
                    // $this->similar_music_albums = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }
    public function reciterIds($chapter_id)
    {
        return $verses = ReciterVerse::select('reciter_id')->where(['chapter_id' => $chapter_id])->pluck('reciter_id')->toArray() ?? 0;
    }
    public function chapterReciterIds($chapter_id)
    {
        return $verses = ReciterChapter::select('reciter_id')->where('chapter_id', $chapter_id)->where('status', 1)->pluck('reciter_id')->toArray() ?? 0;
    }
    public function reciters(Request $request)
    {

        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($request->chapter_id) {
                    $chapter_id = $request->chapter_id;
                    $reciterIds = $this->reciterIds($chapter_id);
                    // echo "<pre>";
                    // print_r($reciterIds);exit;
                } else {
                    $chapter_id = 0;
                    $reciterIds = 0;
                }
                $locale = App::getLocale();
                $select_field = "id," . $locale . "_title as title," . $locale . "_description as description,image,is_favourite";

                $data = Reciter::selectRaw($select_field)
                    ->where(['status' => 1]);
                if ($request->chapter_id) {
                    $data->whereIn('id', $reciterIds);
                }
                $data = $data->orderBy('id', 'desc')
                    ->paginate(10);
                if (isset($data[0])) {
                    if ($request->chapter_id) {
                        foreach ($data as $reciter) {
                            $reciter->verse_count = ReciterVerse::where(['reciter_id' => $reciter->id])->where('chapter_id', $request->chapter_id)->count() ?? 0;
                            $reciter->favourite_verse_count = ReciterVerseFavourite::where(['user_id' => $user->id])->where('reciter_id', $reciter->id)->where('chapter_id', $request->chapter_id)->count() ?? 0;
                        }
                    }
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.success');
                    $this->data['data'] = $data;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.reciters.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }

    public function chapterReciters(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($request->chapter_id) {
                    $chapter_id = $request->chapter_id;
                    $reciterIds = $this->chapterReciterIds($chapter_id);
                } else {
                    $chapter_id = 0;
                    $reciterIds = 0;
                }
                $locale = App::getLocale();
                $select_field = "id," . $locale . "_title as title," . $locale . "_description as description,image,is_favourite,status";
                $data = Reciter::selectRaw($select_field)
                    ->whereStatus(1)
                    ->whereIsFavourite(true);
                if ($request->chapter_id) {
                    $data->whereIn('id', $reciterIds);
                }
                $data = $data->orderBy('id', 'desc')
                    ->paginate(10);
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.success');
                    $this->data['data'] = $data;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.reciters.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }

    public function reciter_follower(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'reciter_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {

                $songs = ReciterFollower::where('user_id', $user->id)->where('reciter_id', $request->reciter_id)->first();
                if ($songs) {
                    $songs->delete();
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.unfollower');
                    $this->data = $songs;
                } else {
                    $songs = new ReciterFollower;
                    $songs->user_id = $user->id;
                    $songs->reciter_id = $request->reciter_id;
                    $songs->save();
                    $this->status = "true";
                    $this->message = trans('api_common.reciters.follower');
                    $this->data = $songs;
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
    public function reciter_follower_list(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();
        try {

            $locale = App::getLocale();
            $select_fields_reciter = "id," . $locale . "_title as title," . $locale . "_description as description,image,is_favourite";

            $reciters = ReciterFollower::where(['user_id' => $user->id])
                ->with(array('reciter' => function ($query) use ($select_fields_reciter) {
                    $query->selectRaw($select_fields_reciter);
                }))
                ->orderBy('id', 'desc')
                ->get();
            if ($reciters) {
                $this->status = "true";
                $this->message = trans('api_common.reciters.follower_list_success');
                $this->data = $reciters;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.reciters.follower_list_fail');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }

        $this->response();
    }

    public function bookmark(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'reciter_id' => 'required',
            'chapter_id' => 'required',
            'verse_number' => 'required',
        ]);

        if ($this->validate($validator)) {
            try {
                if ($request->status == 1) {
                    $bookmark = Bookmark::where('user_id', $user->id)->where('reciter_id', $request->reciter_id)->where('chapter_id', $request->chapter_id)->where('verse_number', $request->verse_number)->first();

                    if (empty($bookmark)) {
                        Bookmark::where('user_id', $user->id)->where('reciter_id', $request->reciter_id)->where('chapter_id', $request->chapter_id)->delete();

                        $rchapter = ReciterChapter::where(['chapter_id' => $request->chapter_id])->where('reciter_id', $request->reciter_id)->first();
                        $bookmark = new Bookmark;
                        $bookmark->user_id = $user->id;
                        $bookmark->chapter_id = $rchapter->chapter_id;
                        $bookmark->reciter_id = $request->reciter_id;
                        $bookmark->verse_number = $request->verse_number;
                        $bookmark->reciter_chapter_id = $rchapter->id;
                        $bookmark->save();
                    }
                    $this->status = "true";
                    $this->message = trans('api_common.bookmark.success');
                    $this->data = [];
                } else {
                    $r_delete = Bookmark::where(['user_id' => $user->id])->where('chapter_id', $request->chapter_id)->where('reciter_id', $request->reciter_id);
                    if ($request->verse_number != -1) {
                        $r_delete = $r_delete->where('verse_number', $request->verse_number);
                    }
                    $r_delete = $r_delete->delete();
                    $this->status = "true";
                    $this->message = trans('api_common.bookmark.delete');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function search(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'keyword' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $type = $input['type'];
                $locale = App::getLocale();
                switch ($type) {
                    case 'QURAN':
                        $sub_type = isset($input['sub_type']) ? $input['sub_type'] : '';

                        $cacheKey = 'chapters_search_' . $locale . '_' . md5($request->keyword . $sub_type . $request->page);

                        if (Cache::has($cacheKey)) {
                            // Retrieve from cache
                            $data = Cache::get($cacheKey);
                        } else {

                            $data = $this->searchVerses($request, $locale);
                            Cache::forever($cacheKey, $data);
                        }

                        break;

                    case 'DUA':
                        $select_fields = "id," . $locale . "_title as title,image";
                        $data = DuaCategory::selectRaw($select_fields)->where('status', 1);
                        if ($request->keyword) {
                            $search = normalizedArabic($request->keyword);
                            $data->where(function ($query) use ($search) {
                                $query->where("dua_categories.ar_title", 'LIKE', $search . '%');
                                $query->orWhere("dua_categories.search_title", 'LIKE', $search . '%');
                                foreach ($this->locales as $value) {
                                    $query->orWhere("dua_categories." . $value . "_title", 'LIKE', $search . '%');
                                }
                            });
                        }
                        $data = $data->orderBy('id', 'ASC')->paginate(10);

                        break;
                    case 'ATHKAR':
                        $select_fields = "id," . $locale . "_title as title,image";
                        $data = AthkarCategory::selectRaw($select_fields)->where('status', 1);
                        if ($request->keyword) {
                            $search = $request->keyword;
                            $data->where(function ($query) use ($search) {
                                $query->where("athkar_categories.ar_title", 'LIKE', $search . '%');
                                $query->orWhere("athkar_categories.search_title", 'LIKE', $search . '%');
                                foreach ($this->locales as $value) {
                                    $query->orWhere("athkar_categories." . $value . "_title", 'LIKE', $search . '%');
                                }
                            });
                        }
                        $data = $data->orderBy('id', 'ASC')->paginate(10);
                        break;

                    case 'RECITER':
                        $select_fields = "id," . $locale . "_title as title," . $locale . "_description as description,image";
                        $data = Reciter::selectRaw($select_fields)->where('status', 1);
                        if ($request->keyword) {
                            $search = $request->keyword;

                            $data->where(function ($query) use ($search) {
                                $searchNormal = normalizedArabic($search);
                                $query->where('reciters.search_title', 'LIKE', '%' . $searchNormal . '%');
                                $query->orWhere('reciters.search_description', 'LIKE', '%' . $searchNormal . '%');;
                                foreach ($this->locales as $value) {
                                    $query->orWhere('reciters.' . $value . '_title', 'LIKE', '%' . $searchNormal . '%')
                                        ->orWhere('reciters.' . $value . '_title', 'LIKE', '%' . $searchNormal . '%')
                                        ->orWhere('reciters.ar_description', 'LIKE', '%' . $searchNormal . '%');
                                }
                            });
                        }
                        $data = $data->orderBy('id', 'ASC')->paginate(10);
                        break;
                    case 'ANASHEED':
                        $select_fields = "music_album.id,music_album." . $locale . "_title as title,music_album.image";
                        $data = MusicAlbum::selectRaw($select_fields)->leftJoin('songs', 'music_album.id', '=', 'songs.music_album_id')->where('music_album.status', 1)->has('songs');
                        if ($request->keyword) {
                            $search = normalizedArabic($request->keyword);
                            $data->where(function ($query) use ($search) {
                                $query->where("music_album.ar_title", 'LIKE', $search . '%');
                                $query->orWhere("music_album.search_title", 'LIKE', $search . '%');
                                foreach ($this->locales as $value) {
                                    $query->orWhere("music_album." . $value . "_title", 'LIKE', $search . '%');
                                }

                                $query->orWhereRaw("MATCH(music_album.search_title) AGAINST('\"" . $search . "\"')");
                                foreach ($this->locales as $value) {
                                    $query->orWhereRaw("MATCH(music_album." . $value . "_title) AGAINST('\"" . $search . "\"')");
                                }
                            });
                        }
                        $data = $data->groupBy('music_album.id')->orderBy('music_album.id', 'ASC')->paginate(10);
                        break;
                    default:
                        break;
                }
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.search.success');
                    $this->data = $data;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.search.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }

    protected function searchVerses($request, $locale)
    {
        $select_fields = "chapters.id, chapters." . $locale . "_title as title, chapters.image";

        $mainQuery = Chapter::selectRaw($select_fields)
            ->leftJoin('verses', 'chapters.id', '=', 'verses.chapter_id')
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0);
        // Check if the request contains a keyword
        if ($request->keyword) {
            $search = normalizedArabic($request->keyword);

            // Filter chapters and verses with exact matches and partial matches
            $mainQuery->where(function ($query) use ($search, $locale, $request) {
                // If the sub_type is not 'CHAPTER', perform search on verses and chapters
                if ($request->sub_type != 'CHAPTER') {
                    // Search for exact and partial matches for verses
                    $query->where(function ($query) use ($search) {
                        $query->where("verses.search_title", 'LIKE', '% ' . $search . ' %') // contains search
                            ->orWhere("verses.search_title", 'LIKE', $search . '%')  // starts with search
                            ->orWhere("verses.search_title", 'LIKE', '%' . $search . '%');  // same as search
                    });

                    // Add conditions for locales and additional fields
                    foreach ($this->locales as $index => $value) {
                        if ($index != 3 || $locale != 'ar') {
                            $query->orWhere("verses." . $value . "_title", 'LIKE', '% ' . $search . ' %')
                                ->orWhere("verses." . $value . "_title", 'LIKE', $search . '%')
                                ->orWhere("verses." . $value . "_title", 'LIKE', '%' . $search . '%')  // Exact match for verses
                                ->orWhere('chapters.' . $value . '_title', 'LIKE', '% ' . $search . ' %')
                                ->orWhere('chapters.' . $value . '_title', 'LIKE', $search . '%')
                                ->orWhere('chapters.' . $value . '_title', 'LIKE', '%' . $search . '%'); // Exact match for chapters

                            // If sub_type is 'TOPIC', add keyword and description checks
                            if ($request->sub_type === 'TOPIC') {
                                $query->orWhere('verses.keyword', 'LIKE', '% ' . $search . ' %')
                                    ->orWhere('verses.keyword', 'LIKE', $search . '%')
                                    ->orWhere('verses.keyword', 'LIKE', '%' . $search . '%')  // Exact match for keyword
                                    ->orWhere('verses.description', 'LIKE', '% ' . $search . ' %')
                                    ->orWhere('verses.description', 'LIKE', $search . '%')
                                    ->orWhere('verses.description', 'LIKE', '%' . $search . '%'); // Exact match for description
                            }
                        }
                    }
                } else {
                    // If sub_type is 'CHAPTER', perform search only on chapters
                    $query->where(function ($query) use ($search, $locale) {
                        $query->where("chapters.search_title", 'LIKE', '%' . $search . '%')
                            ->orWhere("chapters.search_title", 'LIKE', $search . '%'); // Exact match for chapters

                        // Add conditions for locales
                        foreach ($this->locales as $index => $value) {
                            if ($index != 3 || $locale != 'ar') {
                                $query->orWhere('chapters.' . $value . '_title', 'LIKE', '%' . $search . '%')
                                    ->orWhere('chapters.' . $value . '_title', 'LIKE', $search . '%'); // Exact match for chapters
                            }
                        }
                    });
                }
            });
        }

        // If sub_type is not 'CHAPTER', ensure we only get chapters that have matching verses
        if ($request->sub_type != 'CHAPTER' && $request->keyword) {
            $search = normalizedArabic($request->keyword);
            $mainQuery->whereHas('verses', function ($query) use ($search, $request) {
                $query->where(function ($query) use ($search, $request) {
                    // Search for exact and partial matches in verses
                    $query->where("verses.search_title", 'LIKE', '% ' . $search . ' %')
                        ->orWhere("verses.search_title", 'LIKE', '%' . $search . '%')
                        ->orWhere("verses.search_title", 'LIKE', $search . '%');

                    // If sub_type is 'TOPIC', add additional filters for keyword and description
                    if ($request->sub_type == 'TOPIC') {
                        $query->orWhere('verses.keyword', 'LIKE', '% ' . $search . ' %')
                            ->orWhere('verses.keyword', 'LIKE', $search . '%')
                            ->orWhere('verses.description', 'LIKE', '% ' . $search . ' %')
                            ->orWhere('verses.description', 'LIKE', $search . '%');
                    }

                    // Loop through locales for additional matching
                    foreach ($this->locales as $value) {
                        $query->orWhere("verses." . $value . "_title", 'LIKE', '% ' . $search . '%')
                            ->orWhere("verses." . $value . "_title", 'LIKE', $search . '%');
                    }
                });
            });
        }

        // Use eager loading for verses to avoid N+1 query issue
        $mainQuery->with([
            'verses' => function ($query) use ($search, $request) {
                $query->where(function ($query) use ($search, $request) {
                    // Search for exact and partial matches in verses
                    $query->where("verses.search_title", 'LIKE', '% ' . $search . ' %')
                        ->orWhere("verses.search_title", 'LIKE', '%' . $search . '%')
                        ->orWhere("verses.search_title", 'LIKE', $search . '%');  // Exact match for verses

                    // If sub_type is 'TOPIC', add additional filters for keyword and description
                    if ($request->sub_type == 'TOPIC') {
                        $query->orWhere('verses.keyword', 'LIKE', '% ' . $search . ' %')
                            ->orWhere('verses.keyword', 'LIKE', $search . '%')  // Exact match for keyword
                            ->orWhere('verses.description', 'LIKE', '% ' . $search . ' %')
                            ->orWhere('verses.description', 'LIKE', $search . '%'); // Exact match for description
                    }

                    // Loop through locales for additional matching
                    foreach ($this->locales as $value) {
                        $query->orWhere("verses." . $value . "_title", 'LIKE', '% ' . $search . '%')
                            ->orWhere("verses." . $value . "_title", 'LIKE', $search . '%'); // Exact match for verses
                    }
                });
            }
        ])
            ->withCount('verses')
            ->groupBy('chapters.id')
            // Prioritize exact matches by using CASE for exact matches first
            ->orderByRaw("CASE WHEN chapters.search_title = ? THEN 0 ELSE 1 END", [$search]) // Prioritize exact matches in chapters
            ->orderByRaw("CASE WHEN verses.search_title = ? THEN 0 ELSE 1 END", [$search]) // Prioritize exact matches in verses
            ->orderBy('chapters.id', 'ASC');

        // Paginate the results (this will return a LengthAwarePaginator instance)
        return $mainQuery->paginate(5)->through(function ($chapter) {
            $returns = [
                'id' => (int) $chapter->id,
                'title' => (string) $chapter->title,
                'image' => (string) $chapter->image,
                'verses_count' => (int) $chapter->verses()->count(),
                'verses' => VerseResource::collection($chapter->verses)->response()->getData(true),
            ];

            return $returns;
        });
    }
}
