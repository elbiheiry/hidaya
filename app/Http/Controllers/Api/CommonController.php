<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use App\Models\{Category, DuaSubcategory, AthkarSubcategory, Cms, MusicAlbum, Reciter, ReciterFollower, ReciterVerse, ReciterChapter, Chapter, Video, Contact, ReciterVerseFavourite};
use Illuminate\Support\Facades\{App, Validator, Auth, DB, Mail, Config};

class CommonController extends ApiController
{

    public function __construct()
    {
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
            $data = \App\Models\Faq::where('status', 1)->get();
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

    // /*
    //  * @author Rakesh Yadav
    //  * @Param Null
    //  * @Function used for get categories
    //  * @return json
    //  */
    // public function getCategories(Request $request)
    // {
    //     $input = $request->all();
    //     try {
    //         $data = Category::select('id', 'title', 'image')->where('status', 1)->orderBy('title', 'asc')->get();
    //         if (isset($data[0])) {
    //             $this->status = "true";
    //             $this->message = trans('api_common.category.success');
    //             $this->data = $data;
    //         } else {
    //             $this->status = "false";
    //             $this->message = trans('api_common.category.not_found');
    //             $this->data = [];
    //         }
    //     } catch (\Exception $ex) {
    //         $this->status = "false";
    //         $this->message = trans('api_common.somewrong');
    //         $this->data = [];
    //     }
    //     $this->response();
    // }

    // /*
    //  * @author Rakesh Yadav
    //  * @Param Null
    //  * @Function used for add category
    //  * @return json
    //  */
    // public function addCategory(Request $request)
    // {
    //     $input = $request->all();
    //     $validator = Validator::make($request->all(), [
    //         'category_name' => 'required',
    //     ]);
    //     if ($this->validate($validator)) {
    //         try {
    //             $data = new Category;
    //             $data->title = $input['category_name'];
    //             $data->status = 0;
    //             $data->save();

    //             $this->status = "true";
    //             $this->message = trans('api_common.category.add');
    //             $this->data = [];
    //         } catch (\Exception $ex) {
    //             $this->status = "false";
    //             $this->message = trans('api_common.somewrong');
    //             $this->data = [];
    //         }
    //     }
    //     $this->response();
    // }

    // /*
    //  * @author Rakesh Yadav
    //  * @Param Null
    //  * @Function used for add bookmarks
    //  * @return json
    //  */
    // public function addBookmark(Request $request)
    // {
    //     $input = $request->all();
    //     $validator = Validator::make($request->all(), [
    //         'type' => 'required',
    //         'type_id' => 'required',
    //     ]);
    //     if ($this->validate($validator)) {
    //         try {
    //             $bookmark = Bookmark::where('user_id', Auth::user()->id)->where('type_id', $input['type_id'])->where('type', $input['type'])->first();
    //             if (!empty($bookmark)) {
    //                 $data = $bookmark->delete();
    //                 $this->status = "true";
    //                 $this->message = trans('api_common.bookmarks.delete');
    //                 $this->data = [];
    //             } else {
    //                 $data = new Bookmark;
    //                 $data->user_id = Auth::user()->id;
    //                 $data->type = $input['type'];
    //                 $data->type_id = $input['type_id'];
    //                 $data->save();
    //                 $this->status = "true";
    //                 $this->message = trans('api_common.bookmarks.add');
    //                 $this->data = [];
    //             }
    //         } catch (\Exception $ex) {
    //             $this->status = "false";
    //             $this->message = trans('api_common.somewrong');
    //             $this->data = [];
    //         }
    //     }
    //     $this->response();
    // }

    // public function myBookmark(Request $request)
    // {
    //     try {
    //         $data['catalog'] = Bookmark::where('user_id', Auth::user()->id)->where('type', 'CATALOG')->with('catalog', 'catalog.user', 'catalog.categoryInfo', 'catalog.images')->get();
    //         $data['promotion'] = Bookmark::where('user_id', Auth::user()->id)->where('type', 'PROMOTION')->with('promotion', 'promotion.user', 'promotion.categoryInfo', 'promotion.images')->get();
    //         $data['contractor'] = Bookmark::where('user_id', Auth::user()->id)->where('type', 'CONTRACTOR')->with('user')->get();
    //         $this->status = "true";
    //         $this->message = trans('api_common.bookmarks.success');
    //         $this->data = $data;
    //     } catch (\Exception $ex) {
    //         $this->status = "false";
    //         $this->message = trans('api_common.somewrong');
    //         $this->data = [];
    //     }
    //     $this->response();
    // }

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
        return $verses = ReciterChapter::select('reciter_id')->where(['chapter_id' => $chapter_id])->pluck('reciter_id')->toArray() ?? 0;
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
                            $reciter->verse_count = ReciterVerse::where('reciter_id', $reciter->id)->where('chapter_id', $request->chapter_id)->count() ?? 0;
                            $reciter->favourite_verse_count = ReciterVerseFavourite::where('user_id', $user->id)->where('reciter_id', $reciter->id)->where('chapter_id', $request->chapter_id)->count() ?? 0;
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
                $select_field = "id," . $locale . "_title as title," . $locale . "_description as description,image,is_favourite";
                $data = Reciter::selectRaw($select_field)
                    ->whereStatus(true)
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

                $songs = ReciterFollower::where(['user_id' => $user->id, 'reciter_id' => $request->reciter_id])->first();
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
                if ($type == "QURAN") {
                    $sub_type = isset($input['sub_type']) ? $input['sub_type'] : '';
                    $select_fields = "chapters.id,chapters." . $locale . "_title as title,chapters.image";
                    $data = Chapter::selectRaw($select_fields)->leftJoin('verses', 'chapters.id', '=', 'verses.chapter_id')->where('chapters.status', 1);
                    if ($request->keyword) {
                        $search = $request->keyword;
                        $data->where(function ($query) use ($search, $sub_type) {
                            $query->whereRaw("MATCH(verses.search_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                            $query->orWhereRaw("MATCH(verses.en_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                            // $query->orWhereRaw("MATCH(verses.ar_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                            $query->orWhereRaw("MATCH(verses.fr_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                            $query->orWhereRaw("MATCH(verses.ur_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                            $query->orWhereRaw("MATCH(verses.hi_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                            $query->orWhereRaw("MATCH(verses.id_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                            $query->orWhereRaw("MATCH(verses.ms_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                            $query->orWhereRaw("MATCH(verses.tr_title) AGAINST(? IN BOOLEAN MODE)", [$search]);

                            if ($sub_type == '' || $sub_type == 'CHAPTER' || $sub_type == 'VERSE') {
                                $query->orWhere('chapters.search_title', 'LIKE', '%' . $search . '%');
                                $query->orWhere('chapters.en_title', 'LIKE', '%' . $search . '%');
                                $query->orWhere(function ($query1) use ($search) {
                                    $query1->where('chapters.ar_title', 'LIKE', '%' . str_replace('ي', 'ي', $search) . '%');
                                    $query1->orWhere('chapters.ar_title', 'LIKE', '%' . str_replace('ى', 'ي', $search) . '%');
                                    $query1->orWhere('chapters.ar_title', 'LIKE', '%' . str_replace('ه', 'ة', $search) . '%');
                                    $query1->orWhere('chapters.ar_title', 'LIKE', '%' . str_replace('ة', 'ه', $search) . '%');
                                });
                                $query->orWhere('chapters.fr_title', 'LIKE', '%' . $search . '%');
                                $query->orWhere('chapters.ur_title', 'LIKE', '%' . $search . '%');
                                $query->orWhere('chapters.hi_title', 'LIKE', '%' . $search . '%');
                                $query->orWhere('chapters.id_title', 'LIKE', '%' . $search . '%');
                                $query->orWhere('chapters.ms_title', 'LIKE', '%' . $search . '%');
                                $query->orWhere('chapters.tr_title', 'LIKE', '%' . $search . '%');
                            }
                            // $query->orWhereRaw("MATCH(verses.keyword) AGAINST('\"".$search."\"')");
                            if ($sub_type == '' || $sub_type == 'TOPIC') {
                                $query->orWhere('verses.keyword', 'LIKE', '%' . $search . '%');
                                $query->orWhere('verses.description', 'LIKE', '%' . $search . '%');
                            }
                        });
                    }
                    $returns = [
                        'verse_title' => $locale . '_title',
                    ];

                    $data = $data->with(['verses' => function ($query1) use ($search, $returns, $sub_type) {
                        $query1->whereRaw("MATCH(verses.search_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        $query1->orWhereRaw("MATCH(verses.en_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        // $query1->orWhereRaw("MATCH(verses.ar_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        $query1->orWhereRaw("MATCH(verses.fr_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        $query1->orWhereRaw("MATCH(verses.ur_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        $query1->orWhereRaw("MATCH(verses.hi_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        $query1->orWhereRaw("MATCH(verses.id_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        $query1->orWhereRaw("MATCH(verses.ms_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        $query1->orWhereRaw("MATCH(verses.tr_title) AGAINST(? IN BOOLEAN MODE)", [$search]);
                        $query1->orWhere('verses.keyword', 'LIKE', '%' . $search . '%');
                        $query1->orWhere('verses.description', 'LIKE', '%' . $search . '%');


                        $query1->selectRaw("*, {$returns['verse_title']} as verse_title");

                        return $query1;
                    }])
                        ->withCount('verses')
                        ->groupBy('chapters.id');
                    // Add custom sorting expression for exact matches first

                    $data = $data->orderByRaw("CASE 
                                WHEN verses.search_title = ? THEN 0
                                WHEN verses.en_title = ? THEN 0
                                WHEN verses.ar_title = ? THEN 0
                                WHEN verses.fr_title = ? THEN 0
                                WHEN verses.ur_title = ? THEN 0
                                WHEN verses.hi_title = ? THEN 0
                                WHEN verses.id_title = ? THEN 0
                                WHEN verses.ms_title = ? THEN 0
                                WHEN verses.tr_title = ? THEN 0            
                                WHEN chapters.en_title = ? THEN 0
                                WHEN chapters.ar_title = ? THEN 0
                                WHEN chapters.fr_title = ? THEN 0
                                WHEN chapters.ur_title = ? THEN 0
                                WHEN chapters.hi_title = ? THEN 0
                                WHEN chapters.id_title = ? THEN 0
                                WHEN chapters.ms_title = ? THEN 0
                                WHEN chapters.tr_title = ? THEN 0
                                
                                ELSE 1 
                                END", array_fill(0, 17, $search));

                    $data = $data->paginate(10);
                    // $data = QuraanResource::collection($data)->response()->getData(true);
                } elseif ($type == "DUA") {
                    $select_fields = "id," . $locale . "_title as title,ar_description," . $locale . "_description as description,dua_category_id,audio,reciter_id";
                    $data = DuaSubcategory::selectRaw($select_fields)->where('status', 1);
                    if ($request->keyword) {
                        $search = $request->keyword;
                        $data->where(function ($query) use ($search) {
                            $query->whereRaw("MATCH(dua_subcategories.en_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.ar_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.fr_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.ur_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.hi_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.id_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.ms_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.tr_title) AGAINST('\"" . $search . "\"')");

                            $query->orWhereRaw("MATCH(dua_subcategories.en_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.ar_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.fr_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.ur_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.hi_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.id_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.ms_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(dua_subcategories.tr_description) AGAINST('\"" . $search . "\"')");
                        });
                    }
                    $data = $data->orderBy('id', 'ASC')->paginate(10);
                    //pr($data);
                } elseif ($type == "ATHKAR") {
                    $select_fields = "id," . $locale . "_title as title,ar_description," . $locale . "_description as description,athkar_category_id,audio,reciter_id";
                    $data = AthkarSubcategory::selectRaw($select_fields)->where('status', 1);
                    if ($request->keyword) {
                        $search = $request->keyword;
                        $data->where(function ($query) use ($search) {

                            $query->whereRaw("MATCH(athkar_subcategories.en_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.ar_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.fr_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.ur_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.hi_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.id_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.ms_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.tr_title) AGAINST('\"" . $search . "\"')");

                            $query->orWhereRaw("MATCH(athkar_subcategories.en_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.ar_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.fr_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.ur_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.hi_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.id_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.ms_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(athkar_subcategories.tr_description) AGAINST('\"" . $search . "\"')");
                        });
                    }
                    $data = $data->orderBy('id', 'ASC')->paginate(10);
                } elseif ($type == "RECITER") {
                    $select_fields = "id," . $locale . "_title as title," . $locale . "_description as description,image";
                    $data = Reciter::selectRaw($select_fields)->where('status', 1);
                    if ($request->keyword) {
                        $search = $request->keyword;

                        $data->where(function ($query) use ($search) {
                            $query->whereRaw("MATCH(reciters.en_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ar_title) AGAINST('\"" . str_replace('ي', 'ى', $search) . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ar_title) AGAINST('\"" . str_replace('ى', 'ي', $search) . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ar_title) AGAINST('\"" . str_replace('أ', 'ا', $search) . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ar_title) AGAINST('\"" . str_replace('ا', 'أ', $search) . "\"')");
                            $query->orWhereRaw("MATCH(reciters.fr_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ur_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.hi_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.id_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ms_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.tr_title) AGAINST('\"" . $search . "\"')");

                            $query->orWhereRaw("MATCH(reciters.en_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ar_description) AGAINST('\"" . str_replace('ي', 'ى', $search) . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ar_description) AGAINST('\"" . str_replace('ى', 'ي', $search) . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ar_description) AGAINST('\"" . str_replace('أ', 'ا', $search) . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ar_description) AGAINST('\"" . str_replace('ا', 'أ', $search) . "\"')");
                            $query->orWhereRaw("MATCH(reciters.fr_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ur_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.hi_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.id_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.ms_description) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(reciters.tr_description) AGAINST('\"" . $search . "\"')");
                        });
                    }
                    $data = $data->orderBy('id', 'ASC')->paginate(10);
                } elseif ($type == "ANASHEED") {
                    $select_fields = "music_album.id,music_album." . $locale . "_title as title,music_album.image";
                    $data = MusicAlbum::selectRaw($select_fields)->leftJoin('songs', 'music_album.id', '=', 'songs.music_album_id')->where('music_album.status', 1)->has('songs');
                    if ($request->keyword) {
                        $search = $request->keyword;
                        $data->where(function ($query) use ($search) {
                            $query->whereRaw("MATCH(music_album.en_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(music_album.ar_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(music_album.fr_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(music_album.ur_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(music_album.hi_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(music_album.id_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(music_album.ms_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(music_album.tr_title) AGAINST('\"" . $search . "\"')");

                            $query->whereRaw("MATCH(songs.en_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(songs.ar_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(songs.fr_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(songs.ur_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(songs.hi_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(songs.id_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(songs.ms_title) AGAINST('\"" . $search . "\"')");
                            $query->orWhereRaw("MATCH(songs.tr_title) AGAINST('\"" . $search . "\"')");
                        });
                    }
                    $data = $data->groupBy('music_album.id')->orderBy('music_album.id', 'ASC')->paginate(10);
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
}
