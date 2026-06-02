<?php
// config.php - Configuración y funciones auxiliares

// IMPORTANTE: Usar variable de entorno para la API Key
$apiKey = getenv('WEATHER_API_KEY') ?: 'c405d2d5dcd0026174a84c6523b3431d';

// Función para hacer peticiones con cURL
function apiRequest($url) {
    $ch = curl_init($url);
    
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,  // Cambiar a true en producción
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: MiAppClima/1.0'
        ]
    ]);
    
    $response = curl_exec($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($error) {
        return [
            'error' => true,
            'status' => 0,
            'message' => "Error cURL: $error",
            'data' => []
        ];
    }
    
    $data = json_decode($response, true);
    
    if ($statusCode != 200) {
        error_log("API Error $statusCode: " . print_r($data, true));
    }
    
    return [
        'error' => false,
        'status' => $statusCode,
        'data' => $data
    ];
}

// Función para validar ciudad
function validarCiudad($ciudad) {
    $ciudad = trim($ciudad);
    if (empty($ciudad)) return false;
    if (strlen($ciudad) < 2) return false;
    if (strlen($ciudad) > 100) return false;
    return true;
}
?>