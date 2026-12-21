<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Category extends Model { protected $guarded=[]; protected $casts=array (
  'seo' => 'array',
  'is_published' => 'boolean',
);
public function courses(){return $this->hasMany(Course::class);} public function allCourses(){return $this->belongsToMany(Course::class);}
}
