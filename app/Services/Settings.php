<?php
namespace App\Services;
use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
class Settings {
 public const DEFAULT_HOMEPAGE_ANNOUNCEMENT = 'Admissions enquiries are welcome. Explore our courses and speak with a course counsellor about your next step.';
 public const DEFAULT_FOOTER_TEXT = 'A Recognized Skill Development & Professional Training Institution, empowering careers through professional education, industry-oriented courses, vocational training, and career-focused learning programs to enhance skills and build a brighter future.';
 public const DEFAULT_REGISTERED_ADDRESS = "Gargari hat\nHarishchandra pur\nMalda\n732125";

 private static $cache=[];
 public static function get($key,$default=null){if(array_key_exists($key,self::$cache))return self::$cache[$key];try{$row=Setting::where('key',$key)->first();if(!$row)return $default;$value=$row->secret?Crypt::decryptString($row->value):$row->value;return self::$cache[$key]=json_decode($value,true)??$default;}catch(\Throwable $e){return $default;}}
 public static function set($key,$value,$secret=false){$json=json_encode($value,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);Setting::updateOrCreate(['key'=>$key],['value'=>$secret?Crypt::encryptString($json):$json,'secret'=>$secret]);unset(self::$cache[$key]);}
 public static function allPublic(){return Setting::where('secret',false)->get()->mapWithKeys(fn($s)=>[$s->key=>json_decode($s->value,true)])->all();}
 public static function clear(){self::$cache=[];}
}
