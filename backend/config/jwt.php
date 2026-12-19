<?php

return [
    // Kunci penandatangan HS256. Wajib diisi lewat .env, jangan di-commit.
    'secret' => env('JWT_SECRET'),

    'issuer' => env('APP_URL', 'teamflow'),

    // Masa berlaku access token (menit) dan refresh token (hari).
    'ttl_minutes' => (int) env('JWT_TTL_MINUTES', 15),
    'refresh_ttl_days' => (int) env('JWT_REFRESH_TTL_DAYS', 14),
];
