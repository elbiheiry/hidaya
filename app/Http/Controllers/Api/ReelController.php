<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use App\Models\Reel;
use App\Models\ReelComment;
use App\Models\ReelCommentReport;
use App\Models\ReelLike;
use App\Models\ReelReport;
use App\Models\ReelView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ReelController extends ApiController
{
    public function __construct()
    {
        if (isset(getallheaders()['lang'])) {
            \App::setLocale(getallheaders()['lang']);
        } elseif (isset(getallheaders()['Lang'])) {
            \App::setLocale(getallheaders()['Lang']);
        }
    }

    public function listReel(Request $request)
    {
        try {
            $user_id = Auth::user()->id;
            $reels = Reel::where('status', 1)->whereRaw('(SELECT COUNT(*) from reel_reports where reel_id=reels.id and user_id = '.$user_id.')=0')->whereRaw('(SELECT COUNT(*) from reel_reports where reel_id=reels.id)<5');
            if ($request->user_id) {
                $reels = $reels->where('user_id', $request->user_id);
            }
            $reels = $reels->with('user')->withCount('likes', 'dislikes', 'isLike', 'isDislike', 'views', 'comments')->orderBy('id', 'desc')->paginate(20);
            if (isset($reels[0])) {
                $this->status = 'true';
                $this->message = trans('api_common.reels.success');
                $this->data = $reels;
            } else {
                $this->status = 'true';
                $this->message = trans('api_common.reels.not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = 'false';
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    public function addReel(Request $request)
    {
        $request->validate([
            'video' => 'required|mimes:mp4,MP4,mov,MOV',
        ]);

        $filePath = Storage::put('reels', $request->file('video'));

        $reels = new Reel;
        $reels->user_id = Auth::id();
        $reels->video = $filePath;
        $reels->image = makeThumbnailFromVideo(Storage::url($filePath), 'reels/')['thumb'];
        $reels->description = $request->description ?? '';
        $reels->status = 0;
        $reels->save();

        return $this->successResponse(message: trans('api_common.reels.add_success'));
    }

    public function deleteReel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                ReelComment::where('reel_id', $request->reel_id)->delete();
                ReelLike::where('reel_id', $request->reel_id)->delete();
                ReelView::where('reel_id', $request->reel_id)->delete();
                Reel::where('id', $request->reel_id)->delete();
                $this->status = 'true';
                $this->message = trans('api_common.reels.delete_reel');
                $this->data = [];

            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function reelLikeDislike(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
            'type' => 'required|in:LIKE,DISLIKE',
            'status' => 'required|in:0,1',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                if ($request->status == 0) {
                    ReelLike::where(['reel_id' => $request->reel_id, 'user_id' => $user_id, 'type' => $request->type])->delete();
                } else {
                    $reels = ReelLike::where(['reel_id' => $request->reel_id, 'user_id' => $user_id, 'type' => $request->type]);
                    if ($reels->count() == 0) {
                        ReelLike::where(['reel_id' => $request->reel_id, 'user_id' => $user_id])->delete();
                        $reels = new ReelLike;
                        $reels->reel_id = $request->reel_id;
                        $reels->user_id = $user_id;
                        $reels->type = $request->type;
                        $reels->save();
                    }
                }
                $reel = Reel::with('user')->withCount('likes', 'dislikes', 'isLike', 'isDislike', 'views', 'comments')->find($request->reel_id);
                $this->status = 'true';
                $this->message = trans('api_common.reels.like_dislike');
                $this->data = $reel;

            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function addComment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
            'comment' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $reels = new ReelComment;
                $reels->reel_id = $request->reel_id;
                $reels->user_id = $user_id;
                $reels->comment = $request->comment;
                $reels->save();
                $reel = ReelComment::with('user')->find($reels->id);
                $this->status = 'true';
                $this->message = trans('api_common.reels.add_comment');
                $this->data = $reel;

            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function listComment(Request $request)
    {
        try {
            $user_id = Auth::user()->id;
            $reels = ReelComment::where('reel_id', $request->reel_id)->whereRaw('(SELECT COUNT(*) from reel_comment_reports where reel_comment_id=reel_comments.id and user_id = '.$user_id.')=0')->whereRaw('(SELECT COUNT(*) from reel_comment_reports where reel_comment_id=reel_comments.id)<5')->with('user')->orderBy('id', 'desc')->paginate(20);
            if (isset($reels[0])) {
                $this->status = 'true';
                $this->message = trans('api_common.reels.list_comment');
                $this->data = $reels;
            } else {
                $this->status = 'true';
                $this->message = trans('api_common.reels.comment_not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = 'false';
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    public function deleteComment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'comment_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                ReelComment::where('id', $request->comment_id)->delete();
                $this->status = 'true';
                $this->message = trans('api_common.reels.delete_comment');
                $this->data = [];

            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function addView(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $reels = ReelView::where(['reel_id' => $request->reel_id, 'user_id' => $user_id]);
                if ($reels->count() == 0) {
                    $reels = new ReelView;
                    $reels->reel_id = $request->reel_id;
                    $reels->user_id = $user_id;
                    $reels->save();
                }

                $this->status = 'true';
                $this->message = trans('api_common.reels.add_view');
                $this->data = [];

            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function reportReel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
            // 'message' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $reels = ReelReport::where(['reel_id' => $request->reel_id, 'user_id' => $user_id]);
                if ($reels->count() == 0) {
                    $reels = new ReelReport;
                    $reels->reel_id = $request->reel_id;
                    $reels->user_id = $user_id;
                    $reels->message = $request->message ?? '';
                    $reels->save();
                }

                $this->status = 'true';
                $this->message = trans('api_common.reels.add_report');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function reportReelComment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'reel_id' => 'required',
            'reel_comment_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $user_id = Auth::user()->id;
                $reels = ReelCommentReport::where(['reel_id' => $request->reel_id, 'user_id' => $user_id, 'reel_comment_id' => $request->reel_comment_id]);
                if ($reels->count() == 0) {
                    $reels = new ReelCommentReport;
                    $reels->reel_id = $request->reel_id;
                    $reels->user_id = $user_id;
                    $reels->reel_comment_id = $request->reel_comment_id;
                    $reels->message = $request->message ?? '';
                    $reels->save();
                }

                $this->status = 'true';
                $this->message = trans('api_common.reels.add_comment_report');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = 'false';
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }
}
