<?php

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;

return [

    'api_path' => 'api',


    'api_domain' => null,


    'export_path' => 'api.json',


    'cache' => [
        'key' => 'scramble.openapi',
        'store' => 'file',
    ],

    'info' => [
        'version' => env('API_VERSION', '0.1.0'),
        'description' => <<<'MD'
    Cookie-based authentication (Laravel Sanctum SPA mode).

    1. Send `GET /sanctum/csrf-cookie` to receive the `XSRF-TOKEN` and session cookies.
    2. Send `POST /api/auth/login` (or `/api/auth/register`) with credentials and the `X-XSRF-TOKEN` header.
    3. Send the session cookie with every following request (`credentials: 'include'`).
    MD,
    ],

    'ui' => [
        'title' => 'Esport Platform API',
    ],


    'dev_tools' => [
        'enabled' => env('SCRAMBLE_DEV_TOOLS', env('APP_DEBUG', false)),
    ],

    'renderer' => 'elements',

    'renderers' => [

        'elements' => [
            'view' => 'scramble::docs',
            'theme' => 'light',
            'hideTryIt' => false,
            'hideSchemas' => false,
            'logo' => '',
            'tryItCredentialsPolicy' => 'include',
            'layout' => 'responsive',
            'router' => 'hash',
        ],

        'scalar' => [
            'view' => 'scramble::scalar',
            'cdn' => 'https://cdn.jsdelivr.net/npm/@scalar/api-reference',
            'theme' => 'laravel',
            'proxyUrl' => 'https://proxy.scalar.com',
            'darkMode' => false,
            'showDeveloperTools' => 'never',
            'agent' => ['disabled' => true],
            'credentials' => 'include',
        ],
    ],

   
    'servers' => [
    'Default' => rtrim(env('APP_URL', 'http://localhost:8000'), '/').'/api',
],

    
    'enum_cases_description_strategy' => 'description',

    
    'enum_cases_names_strategy' => false,

    
    'flatten_deep_query_parameters' => true,

    'middleware' => [
        'web',
        RestrictedDocsAccess::class,
    ],

    'extensions' => [],

    
    'security_strategy' => null,

    'public' => env('API_DOCS_PUBLIC', false),
];
