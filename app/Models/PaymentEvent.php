<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PaymentEvent extends Model { protected $guarded=[]; protected $casts=array (
  'payload' => 'array',
  'processed_at' => 'datetime',
);

}
