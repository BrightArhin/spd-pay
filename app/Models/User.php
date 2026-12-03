<?php

namespace App\Models;

use App\Models\Admin\Role;
use App\Models\Admin\Transaction;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens , HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'sending_pin',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'tour_seen_at' => 'datetime',
        'role_id'=>'integer'
    ];

    public static $rules = [
        'name'=>'required',
        'email'=>'required'
    ];

    public function transactions(){
        return $this->hasMany(Transaction::class);
    }

    public function role(){
        return $this->belongsTo(Role::class);
    }

    public function signatures()
    {
        return $this->hasMany(UserSignature::class);
    }

    /** The signature this user signs bank advice with, whatever their current role. */
    public function activeSignature()
    {
        return $this->hasOne(UserSignature::class)->where('is_active', true)->latest('id');
    }
}
