<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ContestQuestion;
use App\Models\ContestParticipant;
use App\Models\WonPrize;

class Contest extends Model
{
    protected $fillable = [
        'name',
        'description',
        'access_level',
        'start_at',
        'end_at',
        'prize',
        'status',
        'created_by',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions()
    {
        return $this->hasMany(ContestQuestion::class);
    }

    public function participants()
    {
        return $this->hasMany(ContestParticipant::class);
    }

    public function prizes()
    {
        return $this->hasMany(WonPrize::class);
    }
}
