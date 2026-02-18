<?php
header('Content-Type: application/json');

$lat = $_GET['lat'] ?? null;
$lng = $_GET['lng'] ?? null;

if (!$lat || !$lng) {
    echo json_encode([
        "status" => "ERROR",
        "message" => "Coordenadas inválidas"
    ]);
    exit;
}

/* TOKEN DE MAPBOX */
$MAPBOX_TOKEN = "pk.eyJ1IjoibGl6bXZnIiwiYSI6ImNta2ZtMjkzNzAwbnozY3ByNDdjOXE2aHYifQ.WKtfTQlQb8x7jbPdYi43HA";

$url = "https://api.mapbox.com/geocoding/v5/mapbox.places/$lng,$lat.json"
     . "?access_token=$MAPBOX_TOKEN&language=es&limit=1";

$response = @file_get_contents($url);

if ($response === false) {
    echo json_encode([
        "status" => "ERROR",
        "message" => "No se pudo conectar con Mapbox"
    ]);
    exit;
}

$data = json_decode($response, true);

if (!isset($data['features'][0]['place_name'])) {
    echo json_encode([
        "status" => "ERROR",
        "message" => "Dirección no encontrada"
    ]);
    exit;
}

echo json_encode([
    "status"    => "OK",
    "direccion" => $data['features'][0]['place_name']
]);
