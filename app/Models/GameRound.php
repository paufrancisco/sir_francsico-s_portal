<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameRound extends Model
{
    protected $fillable = ['number', 'phase'];

    public function answers(): HasMany
    {
        return $this->hasMany(GameAnswer::class);
    }
}
