<?php
namespace App\Http\Controllers\Admin;
use Auth;
use Valid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Config;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Storage;
use App\Lib\PushNotification;

class NotificationController extends Controller {
    
    public $pageUrl="notification";
    public $langPath="notification";
    public function __construct() {
        
    }
    public function index(Request $request) {   
        $data = [
            "page_title" => "Admin | Manage ".ucwords($this->pageUrl),
            "langPath" => 'notification',
            'pagePath'=> 'notification',
            ];
        return view('admin.'.$this->pageUrl.'.create', $data);
    }
    
    public function sendNotification(Request $request){
        $input = $request->all();
        $message = ['title'=> $input['title'], 'description' => $input['message']];
        PushNotification::adminNotifyAll($message, '', 'ADMIN_BULK');
        $request->session()->flash('alert-success', trans("admin_lang.record_add_success"));
        return redirectRoute($this->pageUrl.'.index');
    }

}

