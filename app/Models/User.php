<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'max_students',
        'points_balance',
        'whatsapp',
        'photo',
        'created_by',
        'exam_room_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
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

    public function student()
    {
        return $this->hasOne(Student::class);
    }

    // Accessor for all students created by this user (Admin Lembaga)
    public function students()
    {
        // Admin -> created_by -> Student (Profile)
        // Since we added 'created_by' directly to 'students' table, we can use hasMany directly
        return $this->hasMany(Student::class, 'created_by');
    }

    public function institution()
    {
        return $this->hasOne(Institution::class);
    }

    public function pointTransactions()
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Tag IDs restricting what questions this teacher ('pengajar') can access.
     * Empty array means unrestricted across all tags of their assigned subjects.
     */
    public function assignedTagIds(): array
    {
        if ($this->role !== 'pengajar' || !\Illuminate\Support\Facades\Schema::hasTable('tag_user')) {
            return [];
        }

        return $this->tags()->pluck('tags.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Restrict a Question query to the teacher's assigned tags when configured.
     */
    public function scopeQuestionQueryForTeacher($query)
    {
        $tagIds = $this->assignedTagIds();
        if (!empty($tagIds)) {
            $query->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $tagIds));
        }

        return $query;
    }

    /**
     * Verify whether this teacher can view/edit/delete the given question.
     */
    public function canAccessQuestion(Question $question): bool
    {
        if ($this->role !== 'pengajar') {
            return (int) $question->created_by === (int) $this->getInstitutionId();
        }

        if (!$this->subjects()->where('subjects.id', $question->subject_id)->exists()) {
            return false;
        }

        $tagIds = $this->assignedTagIds();
        if (empty($tagIds)) {
            return true;
        }

        return $question->tags()->whereIn('tags.id', $tagIds)->exists();
    }

    public function examRoom()
    {
        return $this->belongsTo(ExamRoom::class);
    }

    public function proctorAssignments()
    {
        return $this->belongsToMany(ExamSession::class, 'exam_session_proctors', 'user_id', 'exam_session_id')
                    ->withPivot('exam_room_id')
                    ->withTimestamps();
    }

    /**
     * Check if user can add more students based on quota.
     * 
     * @param int $count Number of students to add
     * @return bool
     */
    public function canAddStudents(int $count = 1): bool
    {
        // If max_students is null, it means unlimited
        if (is_null($this->max_students)) {
            return true;
        }

        $currentCount = $this->students()->count();

        return ($currentCount + $count) <= $this->max_students;
    }

    /**
     * Get the Institution ID for multi-tenant scoping.
     * Admin Lembaga uses their own ID. Sub-users (Operator, Teacher, Proctor) use their creator's ID.
     */
    public function getInstitutionId()
    {
        if ($this->role === 'super_admin') {
            return $this->id;
        }

        if ($this->role === 'admin_lembaga') {
            return $this->id;
        }

        if (in_array($this->role, ['operator', 'pengajar', 'proctor'])) {
            return $this->created_by;
        }

        return $this->id;
    }
}
