<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Brand asset directory
    |--------------------------------------------------------------------------
    |
    | Directory under public/ holding the logo files. Indirected through config
    | purely so the test suite can point at a throwaway directory — a test that
    | writes to the real one would destroy the uploaded logo.
    |
    | See public/images/README.md for the expected filenames.
    |
    */

    'directory' => env('BRAND_DIRECTORY', 'images'),

];
