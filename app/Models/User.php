<?php

namespace App\Models;

use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passport\HasApiTokens;
use App\Services\DigiMatrix;
use Carbon\Carbon;
use Laravel\Passport\Passport;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;
    protected $primaryKey = 'id';
    protected $hidden = [
        'password',
        'remember_token',
        'remember_token',
    ];
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'phone_code',
        'phone_number',
        'gender',
        'zip_code',
        'street_address',
        'city',
        'state',
        'profile_picture',
        'thumb_image',
        'dob',
        'lat',
        'long',
        'description',
        'role_id',
        'social_id',
        'social_type',
        'default_lang',
        'notification_permissions',
        'profile_seen',
        'user_last_login',
        'is_default_password',
        'is_password',
        'is_online',
        'email_verified',
        'is_deleted',
        'station_id',
        'station_url',
        'sftp_created',
        'current_chapter_id',
        'current_group',
        'status',
        'device_unique_id'
    ];

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $type = null)
    {

        $q = User::where('id', '>', 2);

        $orderby = $orderby ? $orderby : 'users.created_at';
        $order = $order ? $order : 'desc';

        if ($search && !empty($search)) {
            $q->where(function ($query) use ($search) {
                $query->where('users.name', 'LIKE', '%' . $search . '%')
                    ->orWhere('users.email', 'LIKE', '%' . $search . '%')
                    ->orWhere('users.phone_number', 'LIKE', '%' . $search . '%');
            });
        }
        $role_id = 2;
        $q->where('role_id', $role_id);

        $response = $q->orderBy($orderby, $order);
        return $response;
    }

    public function roles()
    {
        return $this->belongsTo("App\Models\Role", 'role_id')->select('display_name');
    }

    public static function getProfile($user_id)
    {
        return User::where('id', $user_id)->first();
    }

    public function getProfilePictureAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function getThumbImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function AauthAcessToken()
    {
        return $this->hasMany('\App\Models\OauthAccessToken', 'user_id');
    }

    public function AauthAcessToken1($tokenId)
    {
        if ($tokenId == '') {
            return $this->hasMany('\App\Models\OauthAccessToken', 'user_id');
        } else {
            return OauthAccessToken::find($tokenId);
        }
    }

    public static function getBasicInfo($user_id)
    {
        return User::select('*')
            ->selectRaw('IFNULL(username,"") as username')->find($user_id);
    }

    public function isPlanPurchase()
    {
        if ($this->email == 'hidaya@hidaya.me') {
            return 1;
        }

        $data = (object) [
            'phone' => $this->phone_code . $this->phone_number
        ];
        $digiMatrix = new DigiMatrix();
        $subscriberDetails = $digiMatrix->subscriberDetails($data);

        $now = Carbon::now();

        if (array_key_exists('error', $subscriberDetails)) {
            return 0;
        }

        if (array_key_exists('failed', $subscriberDetails)) {
            return 0;
        }

        if ($subscriberDetails['success']['details']['status'] == 'cancel') {
            if ($subscriberDetails['success']['details']['expiration_date']) {
                $expiration_date = Carbon::parse($subscriberDetails['success']['details']['expiration_date']);
                if ($expiration_date->gt($now)) {
                    return 1;
                }
            }
            return 0;
        }

        if ($subscriberDetails['success']['details']['expiration_date']) {
            $expiration_date = Carbon::parse($subscriberDetails['success']['details']['expiration_date']);
            if ($expiration_date->gt($now)) {
                return 1;
            }
        }

        return 0;
    }

    public function expiration_date()
    {
        $data = (object) [
            'phone' => $this->phone_code . $this->phone_number
        ];
        $digiMatrix = new DigiMatrix();
        $subscriberDetails = $digiMatrix->subscriberDetails($data);
        $now = Carbon::now();
        if (array_key_exists('error', $subscriberDetails)) {
            return false;
        }

        if (array_key_exists('failed', $subscriberDetails)) {
            return false;
        }

        if (!$subscriberDetails['success']['details']) {
            return false;
        } else if ($subscriberDetails['success']['details']['status'] == 'cancel') {
            if ($subscriberDetails['success']['details']['expiration_date']) {
                $expiration_date = Carbon::parse($subscriberDetails['success']['details']['expiration_date']);
                if ($expiration_date->gt($now)) {
                    return $expiration_date;
                }
            }
        } else {
            $expiration_date = Carbon::parse($subscriberDetails['success']['details']['expiration_date']);
            if ($expiration_date->gt($now)) {
                return $expiration_date;
            }
        }
    }

    /**
     * Set the token expiration dynamically.
     *
     * @return void
     */
    public function setTokenExpiration()
    {
        if ($this->email == 'hidaya@hidaya.me') {
            $expire = Carbon::now()->addDays(365);
        } else {
            $expire = $this->expiration_date() != false ? Carbon::parse($this->expiration_date()) : Carbon::now();
        }

        Passport::personalAccessTokensExpireIn($expire); // Set the expiration date for tokens
    }
}
