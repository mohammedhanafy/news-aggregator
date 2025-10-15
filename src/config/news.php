<?php

return [

    'newsapi' => [
        'key' => env('NEWSAPI_KEY'),
        'base_url' => env('NEWSAPI_BASE_URL', 'https://newsapi.org/v2'),
    ],

    'guardian' => [
        'key' => env('GUARDIAN_API_KEY'),
        'base_url' => env('GUARDIAN_BASE_URL', 'https://content.guardianapis.com'),
    ],

    'nyt' => [
        'key' => env('NYT_API_KEY'),
        'base_url' => env('NYT_BASE_URL', 'https://api.nytimes.com/svc'),
    ],

];
