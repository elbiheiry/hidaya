<?php

namespace App\Http\Controllers\Api;

use App\Helpers\PaginationHelper;
use App\Http\Controllers\ApiController;
use App\Http\Resources\VerseResource;
use Illuminate\Http\Request;
use App\Models\{AthkarCategory, AthkarSubcategory, Bookmark, Cms, MusicAlbum, Reciter, ReciterFollower, ReciterVerse, ReciterChapter, Chapter, Video, Contact, DuaCategory, Faq, ReciterVerseFavourite, Verse};
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Support\Facades\{App, Validator, Auth, Cache, DB, Mail, Config};

require_once __DIR__ . '/../../../Helpers/ArabicSearchHelper.php';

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
     * @Param slug
     * @Function used for get static pages
     * @return json
     */

    /**
     * Get static pages by slug
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Page fetched successfully.","data":{"id":1,"slug":"about-us","title":"About Us","content":"Page content"}}'])]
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

    /**
     * Get all FAQs from database
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"FAQs fetched successfully.","data":[{"id":1,"question":"Question text","answer":"Answer text"}]}'])]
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

    /**
     * Submit contact us form
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Contact form submitted successfully.","data":[]}'])]
    #[QueryParameter(name: 'name', type: 'string', required: true), QueryParameter(name: 'email', type: 'string', required: true), QueryParameter(name: 'subject', type: 'string', required: true), QueryParameter(name: 'message', type: 'string', required: true)]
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
    /**
     * Get application settings
     *
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Settings fetched successfully.","data":{"verse_in_group":5}}'])]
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

    /**
     * Get videos by album or reciter
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Videos fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Video Title","file":"url","image":"thumbnail"}]}}'])]
    #[QueryParameter(name: 'music_album_id', type: 'int', required: false), QueryParameter(name: 'reciter_id', type: 'int', required: false)]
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
    /**
     * Get reciter IDs for a specific chapter
     *
     * @param int $chapter_id
     * @return array
     */
    public function reciterIds($chapter_id)
    {
        return $verses = ReciterVerse::select('reciter_id')->where(['chapter_id' => $chapter_id])->pluck('reciter_id')->toArray() ?? 0;
    }
    /**
     * Get chapter reciter IDs for streaming
     *
     * @param int $chapter_id
     * @return array
     */
    public function chapterReciterIds($chapter_id)
    {
        return $verses = ReciterChapter::select('reciter_id')->where('chapter_id', $chapter_id)->where('status', 1)->pluck('reciter_id')->toArray() ?? 0;
    }
    /**
     * Get list of reciters with optional chapter filter
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Reciters fetched successfully.","data":{"data":{"current_page":1,"data":[{"id":1,"title":"Reciter Name","description":"Bio","image":"url","is_favourite":false}]}}}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: false)]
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

    /**
     * Get favourite chapter reciters
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Reciters fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Reciter Name","image":"url"}]}}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: true)]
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

    /**
     * Follow or unfollow a reciter
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Action completed successfully.","data":{"id":1,"user_id":1,"reciter_id":1}}'])]
    #[QueryParameter(name: 'reciter_id', type: 'int', required: true)]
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
    /**
     * Get list of followed reciters
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Follower list fetched successfully.","data":[{"id":1,"reciter":{"title":"Reciter Name","image":"url"}}]}'])]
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

    /**
     * Add or remove bookmark for chapter verse
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Bookmark action completed.","data":[]}'])]
    #[QueryParameter(name: 'reciter_id', type: 'int', required: true), QueryParameter(name: 'chapter_id', type: 'int', required: true), QueryParameter(name: 'verse_number', type: 'int', required: true), QueryParameter(name: 'status', type: 'int', required: true, description: '1=add, 0=remove')]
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

    /**
     * Universal search across different content types
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Search successful.","data":{"verses":[],"chapters":[],"duas":[],"athkars":[],"albums":[]}}'])]
    #[QueryParameter(name: 'keyword', type: 'string', required: true), QueryParameter(name: 'type', type: 'string', required: false, description: 'Filter by type: verses, chapters, duas, athkars, albums')]
    public function search(Request $request)
    {
        $input = $request->all();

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

                        $cacheKey = 'chapters_search_v2_' . $locale . '_' . md5($request->keyword . $sub_type . $request->page);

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
                                $query->where("music_album.ar_title", 'LIKE', '%' . $search . '%');
                                $query->orWhere("music_album.search_title", 'LIKE', '%' .  $search . '%');
                                foreach ($this->locales as $value) {
                                    $query->orWhere("music_album." . $value . "_title", 'LIKE', '%' .  $search . '%');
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

    /**
     * Search verses with advanced filtering
     *
     * @param Request $request
     * @param string $locale
     * @return mixed
     */
    protected function searchVerses($request, $locale)
    {
        $noTashkeel      = '';
        $booleanQuery   = '';
        $ngrams         = '';
        $normalized     = '';
        $subType        = $request->sub_type ?? '';
        $isArabicKeyword = false;

        if ($request->keyword) {
            $normalized = normalizedArabic($request->keyword);
            $isArabicKeyword = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $request->keyword);

            if ($isArabicKeyword) {
                $q            = buildArabicSearchQuery($normalized);
                $normalized   = $q['normalized'];
                $noTashkeel   = $q['no_tashkeel'];
                $booleanQuery = $q['boolean_query'];
                $ngrams       = $q['ngrams'];
            } else {
                $normalized   = $normalized ?: mb_strtolower(trim($request->keyword), 'UTF-8');
                $noTashkeel   = mb_strtolower(trim($request->keyword), 'UTF-8');
                // Split on any non-alphanumeric char (hyphens, apostrophes, etc.), not just
                // whitespace — otherwise e.g. "Al-Faatiha" is kept as one token and MySQL's
                // boolean-mode FULLTEXT parser reads the embedded "-" as a NOT operator,
                // turning "+al-faatiha*" into "+al -faatiha*" (excludes rows containing "faatiha").
                $tokens       = array_filter(preg_split('/[^\p{L}\p{N}]+/u', $noTashkeel));
                $booleanQuery = implode(' ', array_map(
                    // Words shorter than the FULLTEXT min token size aren't indexed, so making
                    // them required (+) with "+al*" would zero out the results; keep them optional.
                    fn($t) => mb_strlen($t, 'UTF-8') >= 3 ? "+{$t}*" : $t,
                    $tokens
                ));
            }
        }

        $selectFields = "chapters.id, chapters.{$locale}_title as title, chapters.image";

        // ── CASE 1: CHAPTER — search Surah names only ────────────────────────────
        if ($subType === 'CHAPTER') {
            $q = Chapter::selectRaw($selectFields)->where('status', 1)->where('for_kids', 0);

            if ($normalized) {
                $chapterSearch = sanitizeForLike($noTashkeel ?: $normalized);
                $q->where(function ($query) use ($chapterSearch, $locale) {
                    $query->where('search_title', 'LIKE', '%' . $chapterSearch . '%');
                    $query->orWhere('ar_title', 'LIKE', '%' . $chapterSearch . '%');
                    if ($locale != 'ar') {
                        $query->orWhere($locale . '_title', 'LIKE', '%' . $chapterSearch . '%');
                    }
                });
            }

            if ($normalized) {
                $q->orderByRaw(
                    "CASE WHEN search_title = ? OR ar_title = ? OR {$locale}_title = ? THEN 0 ELSE 1 END",
                    [$chapterSearch, $chapterSearch, $chapterSearch]
                );
            }

            return $q->orderBy('id')->paginate(10)->through(fn($chapter) => [
                'id'           => (int) $chapter->id,
                'title'        => (string) $chapter->title,
                'image'        => (string) $chapter->image,
                'verses_count' => 0,
                'verses'       => [],
            ]);
        }

        if (!$noTashkeel) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 5);
        }

        // N-grams only for 3-char keywords — FULLTEXT minimum word length is 3,
        // shorter words (e.g. حم) must fall back to LIKE
        $useNgram = $ngrams !== '' && mb_strlen($noTashkeel, 'UTF-8') === 3;

        // ── CASE 2: TOPIC — search keywords + description only ───────────────────
        if ($subType === 'TOPIC') {
            $chapterRankings = DB::table('verses')
                ->selectRaw("chapter_id, COUNT(*) as score")
                ->where(function ($q) use ($noTashkeel) {
                    $q->where('keyword', 'LIKE', "%{$noTashkeel}%")
                        ->orWhere('description', 'LIKE', "%{$noTashkeel}%");
                })
                ->groupBy('chapter_id')
                ->orderByDesc('score')
                ->get();

            $verseLoader = function ($q) use ($noTashkeel) {
                $q->where(function ($inner) use ($noTashkeel) {
                    $inner->where('keyword', 'LIKE', "%{$noTashkeel}%")
                        ->orWhere('description', 'LIKE', "%{$noTashkeel}%");
                });
            };
        } else {
            // ── CASE 3: VERSE — search verse Arabic text only ────────────────────
            if ($useNgram) {
                $chapterRankings = DB::table('verses')
                    ->selectRaw("chapter_id, SUM(CASE WHEN search_title_no_tashkeel = ? THEN 1000 ELSE 1 END) as score", [$noTashkeel])
                    ->whereRaw("MATCH(search_title_ngrams) AGAINST(? IN BOOLEAN MODE)", [$ngrams])
                    ->groupBy('chapter_id')
                    ->orderByDesc('score')
                    ->get();

                $verseLoader = function ($q) use ($ngrams) {
                    $q->where(function ($inner) use ($ngrams) {
                        $inner->whereRaw("MATCH(search_title_ngrams) AGAINST(? IN BOOLEAN MODE)", [$ngrams]);
                    });
                };
            } else {
                if ($isArabicKeyword && mb_strlen($noTashkeel, 'UTF-8') >= 4 && !shouldUseArabicPhraseFallback($request->keyword)) {
                    // FULLTEXT index lookup: 25ms vs 560ms for LIKE full scan
                    $ftRank = '+' . implode(' +', array_filter(preg_split('/\s+/u', trim($noTashkeel))));
                    $chapterRankings = DB::table('verses')
                        ->selectRaw("chapter_id, SUM(CASE WHEN search_title_no_tashkeel = ? THEN 1000 ELSE 1 END) as score", [$noTashkeel])
                        ->whereRaw("MATCH(search_title_no_tashkeel) AGAINST(? IN BOOLEAN MODE)", [$ftRank])
                        ->groupBy('chapter_id')
                        ->orderByDesc('score')
                        ->get();

                    // FULLTEXT also for verse loading: same results, 27ms vs 660ms
                    $verseLoader = function ($q) use ($noTashkeel, $ftRank) {
                        $q->whereRaw("MATCH(search_title_no_tashkeel) AGAINST(? IN BOOLEAN MODE)", [$ftRank])
                            ->orderByRaw("CASE WHEN search_title_no_tashkeel = ? THEN 0 ELSE 1 END", [$noTashkeel])
                            ->orderBy('verse_number');
                    };
                } else {
                    // Full-phrase Arabic queries can fail in MySQL FULLTEXT when they include
                    // stopwords, common Quran terms, or long multi-word verses. Fall back to
                    // direct substring matching to keep long verse searches working.
                    $chapterRankings = DB::table('verses')
                        ->selectRaw("chapter_id, SUM(CASE WHEN search_title_no_tashkeel = ? THEN 1000 ELSE 1 END) as score", [$noTashkeel])
                        ->where(function ($query) use ($noTashkeel, $normalized, $locale) {
                            $query->where('search_title_no_tashkeel', 'LIKE', "%{$noTashkeel}%")
                                ->orWhere('search_title', 'LIKE', "%{$normalized}%")
                                ->orWhere('search_title_no_tashkeel', 'LIKE', "%{$normalized}%");
                            if ($locale != 'ar') {
                                $query->orWhere("{$locale}_title", 'LIKE', "%{$noTashkeel}%");
                            }
                        })
                        ->groupBy('chapter_id')
                        ->orderByDesc('score')
                        ->get();

                    $verseLoader = function ($q) use ($noTashkeel, $normalized, $locale) {
                        $q->where(function ($inner) use ($noTashkeel, $normalized, $locale) {
                            $inner->where('search_title_no_tashkeel', 'LIKE', "%{$noTashkeel}%")
                                ->orWhere('search_title', 'LIKE', "%{$normalized}%")
                                ->orWhere('search_title_no_tashkeel', 'LIKE', "%{$normalized}%");
                            if ($locale != 'ar') {
                                $inner->orWhere("{$locale}_title", 'LIKE', "%{$noTashkeel}%");
                            }
                        })->orderByRaw("CASE WHEN search_title_no_tashkeel = ? THEN 0 ELSE 1 END", [$noTashkeel])
                            ->orderBy('verse_number');
                    };
                }
            }
        }

        $totalChapters = $chapterRankings->count();
        if ($totalChapters === 0) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 5);
        }

        $page           = max(1, (int) ($request->page ?? 1));
        $perPage        = 5;
        $pageChapterIds = $chapterRankings
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->pluck('chapter_id')
            ->toArray();

        $chapters = Chapter::selectRaw($selectFields)
            ->whereIn('id', $pageChapterIds)
            ->where('status', 1)
            ->where('for_kids', 0)
            ->with(['verses' => $verseLoader])
            ->get()
            ->keyBy('id');

        $orderedChapters = collect($pageChapterIds)
            ->map(fn($id) => $chapters->get($id))
            ->filter()
            ->values();

        return (new \Illuminate\Pagination\LengthAwarePaginator(
            $orderedChapters,
            $totalChapters,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        ))->through(fn($chapter) => [
            'id'           => (int) $chapter->id,
            'title'        => (string) $chapter->title,
            'image'        => (string) $chapter->image,
            'verses_count' => $chapter->verses->count(),
            'verses'       => VerseResource::collection($chapter->verses)->resolve(),
        ]);
    }
}
