<?php
namespace App\Services;
class Html {public static function clean($value){if(!$value)return '';static $purifier;if(!$purifier){$config=\HTMLPurifier_Config::createDefault();$config->set('Cache.DefinitionImpl',null);$config->set('HTML.Allowed','p,br,strong,b,em,i,u,s,h1,h2,h3,h4,h5,h6,ul,ol,li,blockquote,pre,code,a[href|title|target|rel],img[src|alt|width|height],table,thead,tbody,tr,th[colspan|rowspan],td[colspan|rowspan],hr,span');$config->set('URI.AllowedSchemes',['http'=>true,'https'=>true,'mailto'=>true,'tel'=>true]);$config->set('HTML.TargetBlank',true);$purifier=new \HTMLPurifier($config);}return $purifier->purify($value);}
    public const COURSE_POLICY = "sandbox allow-scripts allow-forms allow-popups; default-src http: https: data: blob:; script-src http: https: data: blob: 'unsafe-inline' 'unsafe-eval'; style-src http: https: 'unsafe-inline'; object-src 'none'; base-uri http: https:; frame-ancestors 'self'";
    public const EDITOR_POLICY = "default-src 'none'; script-src 'none'; style-src http: https: 'unsafe-inline'; img-src http: https: data: blob:; media-src http: https: data: blob:; frame-src https://www.youtube-nocookie.com https://player.vimeo.com; font-src http: https: data:; base-uri http: https:; frame-ancestors 'self'";

    public static function text(string $content): string
    {
        return strip_tags(preg_replace('/<(style|script)\b[^>]*>.*?<\/\1>/is', '', $content));
    }

    public static function courseDocument(string $content): string
    {
        $base = '<base href="'.e(url('/').'/').'">';
        if (preg_match('/<head\b[^>]*>/i', $content)) {
            $content = preg_replace_callback('/<head\b[^>]*>/i', fn ($match) => $match[0].$base, $content, 1);
        } else {
            $content = '<!doctype html><html><head>'.$base.'</head><body>'.$content.'</body></html>';
        }
        if (str_contains($content,'data-course-equation') || str_contains($content,'data-course-video') || str_contains($content,'data-course-checklist')) $content .= '<script defer src="'.e(asset('assets/course-content.js')).'"></script>';
        return $content.'<script data-course-frame src="'.e(asset('assets/course-html.js')).'"></script>';
    }
}
