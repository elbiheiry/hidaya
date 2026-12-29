<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bookmark extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'reciter_verse_id', 'guest_login_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reciterVerse()
    {
        return $this->belongsTo(ReciterVerse::class);
    }

    public function guestLogin()
    {
        return $this->belongsTo(GuestLogin::class);
    }
}
