<?php
// Proxy para consultas a Nominatim evitando CORS
header('Content-Type: application/json');
if (!isset($_GET['q'])) {
    echo json_encode([]);
    exit;
}
$query = urlencode($_GET['q']);
$url = "https://nominatim.openstreetmap.org/search?format=json&q=$query";
$options = [
    'http' => [
        'header' => "User-Agent: Integrador/1.0\r\n"
    ]
];
$context = stream_context_create($options);
$response = file_get_contents($url, false, $context);
echo $response !== false ? $response : json_encode([]);
