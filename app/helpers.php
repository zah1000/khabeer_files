<?php

if (!function_exists('highlightSearch')) {
    function highlightSearch($text, $keyword) {
        if (!$keyword || !$text) {
            return $text;
        }

        // ✅ Split the keyword into individual words (handles Arabic words correctly)
        $words = explode(' ', trim($keyword));

        // ✅ Escape each word and join them into a regex pattern
        $pattern = "/" . implode('|', array_map('preg_quote', $words)) . "/iu";

        // ✅ Replace matched words with highlighted span
        return preg_replace($pattern, "<span class='highlight'>$0</span>", $text);
    }
}
