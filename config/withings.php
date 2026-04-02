<?php

return [
    'client_id'     => env('WITHINGS_CLIENT_ID'),
    'client_secret' => env('WITHINGS_CLIENT_SECRET'),
    'redirect_uri'  => env('WITHINGS_REDIRECT_URI'),

    'auth_url'  => 'https://account.withings.com/oauth2_user/authorize2',
    'token_url' => 'https://wbs.api.withings.com/v2/oauth2',
    'api_url'   => 'https://wbs.api.withings.com',

    // Scope minimal pour lire les mesures corporelles
    'scopes' => 'user.metrics',

    // Secret inclus dans l'URL webhook enregistrée chez Withings.
    // Génère une valeur aléatoire : php artisan tinker --execute="echo Str::random(40);"
    'webhook_secret' => env('WITHINGS_WEBHOOK_SECRET'),
];
