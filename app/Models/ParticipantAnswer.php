<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParticipantAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'contest_participant_id',
        'contest_question_id',
        'question_option_id',
        'is_selected',
    ];

    protected $casts = [
        'is_selected' => 'boolean',
    ];

    public function participant()
    {
        return $this->belongsTo(ContestParticipant::class, 'contest_participant_id');
    }

    public function question()
    {
        return $this->belongsTo(ContestQuestion::class, 'contest_question_id');
    }

    public function option()
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }
}
