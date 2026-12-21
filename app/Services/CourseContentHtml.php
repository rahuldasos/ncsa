<?php

namespace App\Services;

/** Richer formatting is restricted to course and subject content. */
class CourseContentHtml
{
    public static function clean(?string $value): string
    {
        if (!$value) return '';
        static $purifier;
        if (!$purifier) {
            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Cache.DefinitionImpl', null);
            $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
            $config->set('HTML.SafeIframe', true);
            $config->set('HTML.Allowed', 'div[style],p[style],br,strong,b,em,i,u,s,strike,del,h1[style],h2[style],h3[style],h4[style],h5[style],h6[style],ul[style|data-course-checklist],ol[style],li[style],blockquote[style],pre[style],code,a[href|title|target|rel|download],img[src|alt|width|height|style],table[style],thead,tbody,tr,th[colspan|rowspan|style],td[colspan|rowspan|style],hr,span[style|class|data-course-equation|data-course-check|role|aria-checked],font[face|size|color|style],mark[style],iframe[src|width|height|title|frameborder|allowfullscreen|data-course-video],video[src|controls|preload|poster|width|height|data-course-video]');
            $config->set('URI.AllowedSchemes', ['http'=>true,'https'=>true,'mailto'=>true,'tel'=>true]);
            $config->set('HTML.TargetBlank', true);
            $config->set('URI.SafeIframeRegexp', '~^https://(?:www\.youtube-nocookie\.com/embed/[A-Za-z0-9_-]+|player\.vimeo\.com/video/[0-9]+)(?:[?].*)?$~D');
            $definition = $config->getHTMLDefinition(true);
            $definition->addElement('mark', 'Inline', 'Inline', 'Common');
            $definition->addElement('video', 'Block', 'Flow', 'Common', [
                'src'=>'URI#embedded','controls'=>'Bool#controls','preload'=>'Enum#none,metadata,auto',
                'poster'=>'URI#embedded','width'=>'Length','height'=>'Length','data-course-video'=>'Text',
            ]);
            $definition->addAttribute('ul', 'data-course-checklist', 'Text');
            $definition->addAttribute('span', 'data-course-equation', 'Text');
            $definition->addAttribute('span', 'data-course-check', 'Enum#true,false');
            $definition->addAttribute('span', 'role', 'Enum#checkbox');
            $definition->addAttribute('span', 'aria-checked', 'Enum#true,false');
            $definition->addAttribute('a', 'download', 'Text');
            $definition->addAttribute('iframe', 'allowfullscreen', 'Bool#allowfullscreen');
            $definition->addAttribute('iframe', 'data-course-video', 'Text');
            $purifier = new \HTMLPurifier($config);
        }
        return $purifier->purify($value);
    }
}
