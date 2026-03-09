<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromotionRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'from_academic_year_id',
        'to_academic_year_id',
        'started_at',
        'completed_at',
        'status',
        'message',
        'total_students',
        'promoted',
        'detained',
        'graduated',
        'skipped',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function fromYear()
    {
        return $this->belongsTo(AcademicYear::class, 'from_academic_year_id');
    }

    public function toYear()
    {
        return $this->belongsTo(AcademicYear::class, 'to_academic_year_id');
    }
}
