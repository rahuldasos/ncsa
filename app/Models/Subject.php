<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Subject extends Model { protected $guarded=[]; protected $casts=array (
  'is_published' => 'boolean',
);
public function course(){return $this->belongsTo(Course::class);} public function questions(){return $this->hasMany(Question::class)->orderBy("sort_order")->orderBy("id");}
}
