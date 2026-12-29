<?php

return [
    'core_api_url' => rtrim((string) env('YOTA_CORE_API_URL', 'https://core.siyota.or.id/api/v1'), '/'),
    'access_url' => rtrim((string) env('SIYOTA_APP_ACCESS_URL', 'https://access.siyota.or.id'), '/'),
    'service_token' => (string) env('SIYOTA_INTERNAL_SERVICE_TOKEN', 'siyota_internal_service_token_2027'),

    'keycloak' => [
        'base_url' => rtrim((string) env('KEYCLOAK_BASE_URL', 'https://core.siyota.or.id'), '/'),
        'realm' => (string) env('KEYCLOAK_REALM', 'yota'),
        'client_id' => (string) env('KEYCLOAK_CLIENT_ID', 'yota-adm'),
        'client_secret' => (string) env('KEYCLOAK_CLIENT_SECRET', ''),
        'redirect_uri' => (string) env('KEYCLOAK_REDIRECT_URI', 'https://adm.siyota.or.id/auth/yota/callback'),
        'idp_hint' => (string) env('KEYCLOAK_IDP_HINT', 'google'),
    ],
];
