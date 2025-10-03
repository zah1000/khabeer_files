<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class MinifyHtml
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // طبّق فقط في الإنتاج وعلى استجابات HTML
        if (
            app()->environment('production') &&
            $response->headers->has('Content-Type') &&
            str_contains($response->headers->get('Content-Type'), 'text/html')
        ) {
            $output = $response->getContent();

            // استثناءات اختيارية لمسارات أدوات التطوير
            if ($request->is('telescope*') || $request->is('_debugbar*')) {
                return $response;
            }

            // احفظ كتل pre/textarea/script/style مؤقتًا حتى لا تتلف
            $placeholders = [];
            $i = 0;
            $output = preg_replace_callback(
                '#<(pre|textarea|script|style)\b[^>]*>.*?</\1>#si',
                function ($m) use (&$placeholders, &$i) {
                    $key = "###MINIFY_BLOCK_{$i}###";
                    $placeholders[$key] = $m[0];
                    $i++;
                    return $key;
                },
                $output
            );

            // أزل التعليقات (عدا شرطيات IE إن وجدت)
            $output = preg_replace('/<!--(?!\[if).*?-->/s', '', $output);
            // أزل الفراغات بين الوسوم
            $output = preg_replace('/>\s+</', '><', $output);
            // قلّص المسافات المتتالية
            $output = preg_replace('/\s{2,}/', ' ', $output);

            // أعد الكتل كما كانت
            if ($placeholders) $output = strtr($output, $placeholders);

            $response->setContent(trim($output));
        }

        return $response;
    }
}
