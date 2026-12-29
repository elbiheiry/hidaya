<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Input;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Storage,
    Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Models\Quiz;
use App\Models\Question;
use App\Models\QuizAnswer;


class QuizController extends ApiController {

    public function __construct() {
        if (isset(getallheaders()['lang']))
            \App::setLocale(getallheaders()['lang']);
        elseif(isset(getallheaders()['Lang']))
            \App::setLocale(getallheaders()['Lang']);
    }

    public function getQuiz(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                 'type'=>'required'       
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = \App::getLocale();
                $select_fields = "id,".$locale."_title as title,duration,type,image";
                $quiz = Quiz::selectRaw($select_fields)->where('status',1)->where('type',$request->type)->withCount('question')->orderBy('id','asc')->paginate(20);
                if (isset($quiz[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.success');
                    $this->data = $quiz;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.not_found');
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
    public function getQuestion(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        'quiz_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = \App::getLocale();
                $select_fields = "id,".$locale."_question as question,type,file,".$locale."_option1 as option1,".$locale."_option2 as option2,".$locale."_option3 as option3,".$locale."_option4 as option4,answer";
                $questions = Question::selectRaw($select_fields)->where('status',1)->where('quiz_id',$request->quiz_id);
                /*if($request->keyword){
                    $search = $request->keyword;
                    $athkars->where(function($query) use ($search) {
                        $query->where('en_title', 'LIKE', '%' . $search . '%');
                        $query->orWhere('ar_title', 'LIKE', '%' . $search . '%');
                        $query->orWhere('en_description', 'LIKE', '%' . $search . '%');
                        $query->orWhere('ar_description', 'LIKE', '%' . $search . '%');
                        //$query->orWhere(DB::raw('concat(fm.first_name," ",fm.last_name)'), 'LIKE', '%' . $search . '%');
                    });
                }*/
                
                $questions = $questions->orderBy('id','asc')->get();
                if (isset($questions[0])) {
                    foreach($questions as $k=>$v){
                        $questions[$k]['options']= [["key"=>1,"value"=>$v->option1],["key"=>2,"value"=>$v->option2],["key"=>3,"value"=>$v->option3],["key"=>4,"value"=>$v->option4]];
                    }
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.question_success');
                    $this->data = $questions;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.question_not_found');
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

    public function quizAnswer(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        'quiz_id' => 'required',
                        'time_spent' => 'required',
                        'answers' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $qa = new QuizAnswer;
                $qa->quiz_id = $request->quiz_id;
                $qa->user_id = Auth::user()->id;
                $qa->time_spent = $request->time_spent;
                $qa->answers = $request->answers;
                $answers = json_decode($request->answers);
                $correct_count = 0;
                foreach($answers as $answer){
                    $que = Question::find($answer->question_id);
                    if($que->answer==$answer->answer){
                        $correct_count++;
                    }
                }
                $total_ques = Question::where('quiz_id',$request->quiz_id)->count();
                $score = ($correct_count/$total_ques)*100;
                $qa->score = $score;
                $qa->correct_answers = $correct_count;
                $qa->save();
                $this->status = "true";
                $this->message = trans('api_common.quiz.submit_success');
                $this->data = [];
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    public function getLeaderboard(Request $request) {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
                        // 'quiz_id' => 'required',
                        // 'time_spent' => 'required',
                        // 'answers' => 'required',
        ]);
        if ($this->validate($validator)) {
            //try {
                $scores = QuizAnswer::selectRaw('users.id,users.name,users.thumb_image,ROUND(AVG(score),1) as score')->leftJoin('users','quiz_answers.user_id','users.id')->groupBy('user_id')->orderBY('score','desc')->get();
                if (isset($scores[0])) {
                    $my_score= new \stdClass();;
                    foreach($scores as $k=>$score){
                        if($score->id==Auth::user()->id){
                            $my_score = $score;
                            $my_score['rank'] = $k+1;
                        }
                    }
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.leaderboard_success');
                    $this->data['others_score'] = $scores;
                    $this->data['my_score'] = $my_score;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.quiz.leaderboard_not_found');
                    $this->data = [];
                }
            /*} catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }*/
        }
        $this->response();
    }
}
