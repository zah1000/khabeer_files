<?php

namespace App\Helpers;

class AESHelper
{
    public static function encrypt($plaintext)
    {
        $key = config('aes.key');
        $iv  = config('aes.iv');

        $encrypted = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($encrypted);
    }

    public static function decrypt($ciphertext)
    {
        $key = config('aes.key');
        $iv  = config('aes.iv');

        return openssl_decrypt(base64_decode($ciphertext), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    }
}
