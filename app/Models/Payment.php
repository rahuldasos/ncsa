<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model { protected $guarded=[]; protected $casts=array (
  'metadata' => 'array',
  'paid_at' => 'datetime',
  'amount' => 'decimal:2',
  'is_manual' => 'boolean',
);
public function enrollment(){return $this->belongsTo(Enrollment::class);} public function user(){return $this->belongsTo(User::class);}
public function countsTowardBalance(): bool { return $this->status==='captured' && empty($this->metadata['exclude_from_balance']); }
}
