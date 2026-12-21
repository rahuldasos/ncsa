<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'mobile', 'is_student', 'is_active', 'must_change_password', 'profile',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'profile'=>'array','is_student'=>'boolean','is_active'=>'boolean','must_change_password'=>'boolean',
    ];
    public function roles(){return $this->belongsToMany(Role::class);}
    public function getUsernameAttribute(): string { return \App\Support\CallingCodes::nationalNumber($this->mobile,$this->profile['country_code']??null); }
    public function enrollments(){return $this->hasMany(Enrollment::class);}
    public function isStaff(){return !$this->is_student && $this->is_active;}
    public function canAccess($permission){if(!$this->isStaff())return false;foreach($this->roles as $role){if($role->slug==='super-admin'||\App\Support\Permissions::allows($role->permissions??[],$permission))return true;}return false;}
}
