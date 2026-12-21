<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MailDelivery extends Model { protected $guarded=[]; protected $casts=array (
  'sent_at' => 'datetime',
);

}
