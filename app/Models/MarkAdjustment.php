<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MarkAdjustment extends Model { protected $guarded=[]; protected $casts=array (
);
public function attempt(){return $this->belongsTo(ExamAttempt::class,"exam_attempt_id");} public function user(){return $this->belongsTo(User::class);}
}
