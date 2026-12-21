<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExamAttempt extends Model { protected $guarded=[]; protected $casts=array (
  'question_snapshot' => 'array',
  'answers' => 'array',
  'submitted_at' => 'datetime',
  'obtained_marks' => 'decimal:2',
  'total_marks' => 'decimal:2',
);
public function enrollment(){return $this->belongsTo(Enrollment::class);} public function subject(){return $this->belongsTo(Subject::class);} public function adjustments(){return $this->hasMany(MarkAdjustment::class);}
}
