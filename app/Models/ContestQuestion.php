<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContestQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'contest_id',
        'question',
        'type',
        'points',
        'sort_order',
    ];

    public function contest()
    {
        return $this->belongsTo(Contest::class);
    }

    public function options()
    {
        return $this->hasMany(QuestionOption::class);
    }
}
