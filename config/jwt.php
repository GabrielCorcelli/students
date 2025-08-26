<?php

return [
    'secret' => $_ENV['JWT_SECRET'] ?? 'default-secret-key-change-in-production',
    'algorithm' => 'HS256',
    'expiration' => (int) ($_ENV['JWT_EXPIRATION'] ?? 900), // 15 minutos
    'refresh_expiration' => (int) ($_ENV['JWT_REFRESH_EXPIRATION'] ?? 604800), // 7 dias
    
    'issuer' => $_ENV['APP_NAME'] ?? 'Student Social Network',
    'audience' => $_ENV['APP_URL'] ?? 'http://localhost:8000',
    
    'cookie' => [
        'name' => 'jwt_token',
        'http_only' => true,
        'secure' => $_ENV['APP_ENV'] === 'production',
        'same_site' => 'Strict',
        'path' => '/',
    ],
    
    'refresh_cookie' => [
        'name' => 'refresh_token',
        'http_only' => true,
        'secure' => $_ENV['APP_ENV'] === 'production',
        'same_site' => 'Strict',
        'path' => '/api/auth/refresh',
    ],
];
