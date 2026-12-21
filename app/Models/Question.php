<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Question extends Model { protected $guarded=[]; protected $casts=array (
  'options' => 'array',
  'marks' => 'decimal:2',
);
public function subject(){return $this->belongsTo(Subject::class);}
}
