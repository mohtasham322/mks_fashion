<?php

/*
 * Only the keys MKS Fashion changes. Livewire merges this with its own defaults.
 * Artwork uploads may be up to 25 MB (see App\Support\PrivateFiles) — PHP's
 * upload_max_filesize / post_max_size must also allow this (see Phase 4 notes).
 */
return [
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:25600'],
        'directory' => null,
        'middleware' => 'throttle:30,1',
        'preview_mimes' => ['png', 'gif', 'bmp', 'svg', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 10,
        'cleanup' => true,
    ],
];
