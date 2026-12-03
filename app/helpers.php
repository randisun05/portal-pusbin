<?php

if (! function_exists('mask_nip')) {
    /** Samarkan NIP untuk tampilan publik: 6 digit awal dan 4 digit akhir saja. */
    function mask_nip(?string $nip): string
    {
        $nip = (string) $nip;

        return strlen($nip) > 10 ? \Illuminate\Support\Str::mask($nip, '*', 6, strlen($nip) - 10) : $nip;
    }
}

if (! function_exists('mask_nip_publik')) {
    /** NIP di halaman publik: hanya 4 digit akhir yang terlihat. Halaman admin tetap memakai mask_nip(). */
    function mask_nip_publik(?string $nip): string
    {
        $nip = (string) $nip;
        $terlihat = strlen($nip) > 4 ? substr($nip, -4) : '';

        return str_repeat('*', strlen($nip) - strlen($terlihat)).$terlihat;
    }
}
