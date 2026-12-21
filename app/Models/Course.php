<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Course extends Model { protected $guarded=[]; protected $casts=array (
  'seo' => 'array',
  'is_published' => 'boolean',
  'enrollment_enabled' => 'boolean',
  'is_demo' => 'boolean',
  'featured' => 'boolean',
  'price_inr' => 'decimal:2',
  'price_usd' => 'decimal:2',
);
public function category(){return $this->belongsTo(Category::class);} public function categories(){return $this->belongsToMany(Category::class);} public function subjects(){return $this->hasMany(Subject::class)->orderBy("sort_order")->orderBy("id");} public function author(){return $this->belongsTo(User::class,"published_by");} public function enrollments(){return $this->hasMany(Enrollment::class);}

    public function formattedFee(string $currency): string
    {
        $amount = $currency === 'INR' ? $this->price_inr : $this->price_usd;
        $symbol = $currency === 'INR' ? '₹' : 'US$';

        return $amount === null ? 'Contact admissions' : $symbol.number_format((float) $amount, 2);
    }
}
