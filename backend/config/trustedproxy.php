<?php

$trustedProxiesEnv = trim((string) env('TRUSTED_PROXIES', ''));

$proxies = null;
if ($trustedProxiesEnv !== '') {
    $proxies = $trustedProxiesEnv === '*'
        ? '*'
        : array_values(array_filter(array_map('trim', explode(',', $trustedProxiesEnv))));
}

return [
    'proxies' => $proxies === [] ? null : $proxies,
];
