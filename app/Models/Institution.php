<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Institution extends Model
{
    public const DEFAULT_STUDENT_MOTIVATION = 'Kesuksesan berawal dari kejujuran dan usaha terbaik hari ini. Tetap tenang, teliti, dan percaya diri!';

    protected $fillable = [
        'user_id',
        'name',
        'dinas_name',
        'npsn',
        'email',
        'phone',
        'address',
        'city',
        'type',
        'head_master',
        'nip_head_master',
        'academic_year',
        'student_motivation',
        'student_motivation_author',
        'show_student_motivation',
        'subdomain',
        'affiliate_code',
        'logo',
        'logo_kiri',
        'logo_kanan',
        'signature',
        'stamp',
    ];

    protected $casts = [
        'show_student_motivation' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(PointTransaction::class);
    }

    /**
     * Resolve effective student dashboard motivation quote for this institution.
     * Returns null when explicitly disabled by school admin.
     *
     * @return array{text: string, author: ?string, is_default: bool}|null
     */
    public function getEffectiveStudentMotivation(): ?array
    {
        $enabled = $this->show_student_motivation ?? true;
        if (!$enabled) {
            return null;
        }

        $text = trim((string) ($this->student_motivation ?? ''));
        $author = trim((string) ($this->student_motivation_author ?? ''));

        if ($text !== '') {
            return [
                'text' => $text,
                'author' => $author !== '' ? $author : ($this->name ?: null),
                'is_default' => false,
            ];
        }

        return [
            'text' => self::DEFAULT_STUDENT_MOTIVATION,
            'author' => $author !== '' ? $author : ($this->name ?: 'Pengelola Ujian'),
            'is_default' => true,
        ];
    }
}
