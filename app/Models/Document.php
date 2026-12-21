<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Document extends Model { protected $guarded=[]; protected $casts=array (
  'snapshot' => 'array',
  'issued_at' => 'datetime',
);
public function enrollment(){return $this->belongsTo(Enrollment::class);}
}
