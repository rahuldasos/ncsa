<?php

namespace App\Support;

class CallingCodes
{
    public static function all(): array
    {
        static $countries;
        return $countries??=json_decode(file_get_contents(resource_path('data/calling-codes.json')),true,512,JSON_THROW_ON_ERROR);
    }

    public static function nationalNumber(?string $mobile,?string $callingCode=null): string
    {
        $digits=preg_replace('/[^0-9]/','',$mobile??'');
        if(!$digits||!str_starts_with($mobile??'','+'))return $digits;
        $preferred=preg_replace('/[^0-9]/','',$callingCode??'');
        if($preferred&&str_starts_with($digits,$preferred))return substr($digits,strlen($preferred));
        $codes=array_unique(array_column(self::all(),'code'));
        usort($codes,fn($a,$b)=>strlen($b)<=>strlen($a));
        foreach($codes as $code)if(str_starts_with($digits,$code))return substr($digits,strlen($code));
        return $digits;
    }
}
