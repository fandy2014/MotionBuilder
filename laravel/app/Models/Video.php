<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Video extends Model
{
    use SoftDeletes;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['payload' => 'array'];

    public static function visible(User $user)
    {
        return static::query()->when(!$user->is_admin, fn ($q) => $q->where('user_id', $user->id),
            fn ($q) => $q->where(fn ($scope) => $scope->where('kind', '!=', 'avatar')->orWhere('user_id', $user->id)));
    }
}
