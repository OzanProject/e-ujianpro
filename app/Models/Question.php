<?php

namespace App\Models;

use App\Traits\Multitenantable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Question extends Model
{
    use HasFactory, Multitenantable;

    protected $fillable = [
        'subject_id',
        'reading_text_id',
        'question_group_id',
        'content',
        'type',
        'difficulty',
        'created_by'
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
    
    public function readingText()
    {
        return $this->belongsTo(ReadingText::class);
    }

    public function questionGroup()
    {
        return $this->belongsTo(QuestionGroup::class);
    }

    public function options()
    {
        return $this->hasMany(QuestionOption::class);
    }

    /**
     * Valid premis-pasangan pairs for matching questions (excluding distractor-only choices).
     */
    public function matchingPairs()
    {
        return $this->options->filter(function ($opt) {
            return $opt->is_correct
                && trim(strip_tags((string) $opt->content)) !== ''
                && trim(strip_tags((string) $opt->match_content)) !== '';
        })->values();
    }

    public function examPackages()
    {
        return $this->belongsToMany(ExamPackage::class, 'exam_package_question');
    }
}
