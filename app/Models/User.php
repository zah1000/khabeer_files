<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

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
        'username',
        'email',
        'password',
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    public function isAdmin(): bool
    {
        return (bool) ($this->admin ?? false);
    }

    public function checkAdmin()
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            return redirect('/'); // ليس أدمن
        }
        return redirect('/admin'); // هو أدمن
    }


    public function followers()
    {
        // من يتابعوني
        return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id')
                    ->withTimestamps();
    }

    public function followings()
    {
        // من أتابعهم
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followed_id')
                    ->withTimestamps();
    }

    public function isFollowing(User $user): bool
    {
        // تأكيد بالحرف على جدول الـ pivot (الأضمن)
        return DB::table('follows')
            ->where('follower_id', $this->getKey())
            ->where('followed_id', $user->getKey())
            ->exists();
    }
}
