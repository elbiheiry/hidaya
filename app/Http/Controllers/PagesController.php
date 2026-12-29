<?php

namespace App\Http\Controllers;

use App\CustomClasses\EmailProvider as CustomClassesEmailProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Cms;
use App\Models\ContactInquiry;
use EmailProvider;
use App\Lib\AudioStream;
use App\Models\Contact;

class PagesController extends Controller
{

    /**
     * about rander about page
     * @param  none
     * @return none
     */
    public function about(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $page = Cms::selectRaw($lang . '_title as title,' . $lang . '_content as content')->where('slug', 'about-us')->first();

        return view('page')->with('page', $page);
    }

    /**
     * terms_use rander terms of use page
     * @param  none
     * @return none
     */
    public function termsOfUsePage(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $page = Cms::selectRaw($lang . '_title as title,' . $lang . '_content as content')->where('slug', 'terms-and-condition')->first();
        return view('page')->with('page', $page);
    }

    public function support(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $page = Cms::selectRaw($lang . '_title as title,' . $lang . '_content as content')->where('slug', 'support')->first();

        app()->setLocale($lang);

        return view('page')->with('page', $page);
    }

    public function prayerTime(Request $request)
    {
        $city = $request->city;
        $country = $request->country;
        $month = $request->month;
        $year = $request->year;
        $title = $request->title;
        $message = '';
        try {
            //$url = 'http://api.aladhan.com/v1/calendarByCity/'.$year.'/'.$month.'?city='.$city.'&country='.$country.'&method=10&month='.$month.'&year='.$year;
            //$data = file_get_contents($url);
            //$data = @file_get_contents("http://api.aladhan.com/v1/calendarByCity/".$year."/".$month."?".http_build_query(['city'=>$city,'country'=>$country,'method'=>10,'month'=>$month,'year'=>$year]));
            $end_point = "http://api.aladhan.com/v1/calendarByCity/" . $year . "/" . $month . "?" . http_build_query(['city' => $city, 'country' => $country, 'method' => 10, 'month' => $month, 'year' => $year]);
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => $end_point,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_TIMEOUT => 30000,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "GET",
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                ),
            ));
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);

            if ($err) {
                $data = [
                    'data' => [],
                    'title' => $title,
                    'city' => $city,
                    'country' => $country,
                    'message' => $err,
                ];
                return view('prayer_time')->with($data);
            } else {
                if (!empty($response)) {
                    $response = json_decode($response);
                    //pr($response,1);
                    if (isset($response->code) && $response->code == 200) {
                        $data = $response->data;
                    } elseif (isset($response->code) && $response->code == 400) {
                        $data = [];
                        $message = $response->data;
                    } elseif ($response->message) {
                        $data = [];
                        $message = $response->message;
                    } else {
                        $data = [];
                        $message = 'Unable to fetch data, please try again.';
                    }
                    $data = [
                        'data' => $data,
                        'title' => $title,
                        'city' => $city,
                        'country' => $country,
                        'message' => $message,
                    ];
                    return view('prayer_time')->with($data);
                } else {
                    $message = 'Unable to fetch data, please try again.';
                    $data = [
                        'data' => [],
                        'title' => $title,
                        'city' => $city,
                        'country' => $country,
                        'message' => $message,
                    ];
                    return view('prayer_time')->with($data);
                }
            }
        } catch (\Exception $e) {
            $message = 'Unable to fetch data, please try after some time.';
            $data = [
                'data' => [],
                'title' => $title,
                'city' => $city,
                'country' => $country,
                'message' => $message,
            ];
            return view('prayer_time')->with($data);
        }
    }

    /**
     * privacy_policy rander privacy policy page
     * @param  none
     * @return none
     */
    public function privacyPolicyPage(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $page = Cms::selectRaw($lang . '_title as title,' . $lang . '_content as content')->where('slug', 'privacy-policy')->first();
        return view('page')->with('page', $page);
    }

    /**
     * faqPage rander privacy policy page
     * @param  none
     * @return none
     */
    public function faqPage(Request $request)
    {
        $lang = $request->get('lang') ? $request->get('lang') : 'en';
        $faqs = \App\Models\Faq::selectRaw('id,' . $lang . '_title as title,' . $lang . '_description as description')->where('status', 1)->get();
        return view('faq')->with('faqs', $faqs);
    }

    /**
     * contact rander contact page
     * @param  none
     * @return none
     */
    public function contact()
    {
        return view('contact-us');
    }

    /**
     * send_inquiry send inquiry
     * @param  none
     * @return none
     */
    public function send_inquiry(Request $request)
    {
        app()->setLocale($request->lang);
        $input = $request->all();
        $validator = Validator::make($input, [
            'name' => getRule('name', true),
            'email' => getRule('email', true),
            'subject' => 'required|max:100',
            'message' => 'required|max:1000',
        ], [], [
            'name' => __('admin_lang.name'),
            'email' => __('admin_lang.email'),
            'subject' => __('admin_lang.subject'),
            'message' => __('admin_lang.message'),
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        Contact::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'subject' => $input['subject'],
            'message' => $input['message']
        ]);

        return response()->json(['success' => 'Thank you for contacting us. We will get back to you soon.']);
    }


    public function passwordChanged()
    {
        return view('password-changed');
    }
    public function deepLinking()
    {

        return view('deep linking');
    }

    public function audioStream(Request $request, $file_id)
    {
        $input = $request->all();
        $file_id = decrypt($file_id);
        $file_path = ("storage/app/public/audio/$file_id");
        /*if ($stream = fopen($file_path, 'r')) {
            while (!feof($stream)) {
                echo fread($stream, 1024);
            }
            fclose($stream);
        }
        return response()->streamDownload(function () use ($file_id) {
            $file_path = url("storage/app/public/audio/$file_id");
            if ($stream = fopen($file_path, 'r')) {
                while (!feof($stream)) {
                    echo fread($stream, 1024);
                }
                fclose($stream);
            }
        }, 'file-name.wav');*/
        $stream = new AudioStream($file_path);
        $stream->start();
    }
}
