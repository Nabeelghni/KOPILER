<?php
// Simple endpoint untuk live reload check
// Return timestamp untuk detect perubahan

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Get last modified time of current script or a marker file
$markerFile = __DIR__ . '/../.live-reload-marker';

// Touch marker file to update timestamp
touch($markerFile);

$lastModified = filemtime($markerFile);

echo json_encode([
    'timestamp' => $lastModified,
    'time' => time(),
    'date' => date('Y-m-d H:i:s')
]);

