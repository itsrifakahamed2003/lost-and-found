<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

$q   = trim($_GET['q'] ?? '');
$lat = $_GET['lat'] ?? '';
$lng = $_GET['lng'] ?? '';

if ($q === '' && ($lat === '' || $lng === '' || !is_numeric($lat) || !is_numeric($lng))) {
    echo json_encode(['error' => 'Missing search query or coordinates.']);
    exit;
}

if ($q !== '') {
    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
        'format' => 'json',
        'q'      => $q,
        'limit'  => 1,
    ]);
} else {
    $url = 'https://nominatim.openstreetmap.org/reverse?' . http_build_query([
        'format' => 'json',
        'lat'    => $lat,
        'lon'    => $lng,
    ]);
}

$userAgent = 'LostAndFoundPortal/1.0 (found-items-app; local development)';

if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERAGENT      => $userAgent,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
} else {
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'header'  => "User-Agent: {$userAgent}\r\nAccept: application/json\r\n",
            'timeout' => 12,
        ],
    ]);
    $resp = @file_get_contents($url, false, $ctx);
    $code = $resp !== false ? 200 : 0;
}

if ($code !== 200 || !$resp) {
    echo json_encode(['error' => 'Location search is temporarily unavailable. Try manual entry below.']);
    exit;
}

$data = json_decode($resp, true);

if ($q !== '') {
    if (empty($data[0])) {
        echo json_encode(['error' => 'No matching location found. Try a more specific address or city.']);
        exit;
    }
    $r    = $data[0];
    $name = $r['display_name'] ?? $q;
    echo json_encode([
        'lat'  => (float)$r['lat'],
        'lng'  => (float)$r['lon'],
        'name' => trim(explode(',', $name)[0]) ?: $q,
    ]);
    exit;
}

$name = $data['display_name'] ?? 'Current location';
echo json_encode([
    'lat'  => (float)$lat,
    'lng'  => (float)$lng,
    'name' => trim(explode(',', $name)[0]) ?: 'Current location',
]);