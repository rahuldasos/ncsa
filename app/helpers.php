<?php
if(!function_exists('setting')){function setting($key,$default=null){return \App\Services\Settings::get($key,$default);}}
