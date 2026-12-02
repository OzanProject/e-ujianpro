<?php

namespace App\Models;

use App\Traits\Multitenantable;
use Illuminate\Database\Eloquent\Model;

class ExamAnswer extends Model
{
    use Multitenantable;

    protected $fillable = [
        'exam_attempt_id',
        'question_id',
        'question_option_id',
        'answer_text',
        'score',
        'is_correct',
        'is_doubtful',
        'created_by', // Added for tenant isolation
    ];

    protected $casts = [
        'score' => 'float',
        'is_correct' => 'boolean',
        'is_doubtful' => 'boolean',
    ];

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function option()
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }

    /**
     * Determine whether this answer contains an actual non-empty response.
     */
    public function hasSubstantiveAnswer(?string $questionType = null): bool
    {
        if ($this->question_option_id) {
            return true;
        }

        $text = trim((string) $this->answer_text);
        if ($text === '' || $text === '[]' || $text === '{}') {
            return false;
        }

        $type = $questionType ?? ($this->relationLoaded('question') ? $this->question?->type : null);
        if (in_array($type, ['multiple_choice_complex', 'boolean_grid', 'matching'], true)) {
            $decoded = json_decode($text, true);
            if (is_array($decoded)) {
                foreach ($decoded as $val) {
                    if ($val !== null && trim((string) $val) !== '') {
                        return true;
                    }
                }

                return false;
            }
        }

        return true;
    }
}
