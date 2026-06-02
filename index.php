<?php
// index.php - Sistema completo de Clima
require_once 'config.php';

// Usar la variable global $apiKey
global $apiKey;
$ciudad = trim($_GET['ciudad'] ?? '');
$action = $_GET['action'] ?? 'clima';
$result = null;
$mensaje = '';
$tipo_mensaje = '';

$mostrarUsuarios = ($action === 'usuarios');

// EJERCICIO 1: Múltiples ciudades
if (isset($_GET['ciudades']) && !$mostrarUsuarios) {
    $ciudades = explode(',', $_GET['ciudades']);
    $resultadosMultiples = [];
    
    foreach ($ciudades as $city) {
        $city = trim($city);
        if (!empty($city)) {
            // Construir URL correctamente
            $url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($city) . "&appid=" . $apiKey . "&units=metric&lang=es";
            
            $response = apiRequest($url);
            
            if (!$response['error'] && $response['status'] == 200 && isset($response['data']['main'])) {
                $resultadosMultiples[] = $response['data'];
            }
        }
    }
    
    if (!empty($resultadosMultiples)) {
        $result = $resultadosMultiples;
        $mensaje = "✅ Mostrando clima para " . count($resultadosMultiples) . " ciudades";
        $tipo_mensaje = 'exito';
    } else {
        $mensaje = "❌ No se encontraron ciudades válidas";
        $tipo_mensaje = 'error';
    }
}
// EJERCICIO 2: Búsqueda individual
elseif (!empty($ciudad) && !$mostrarUsuarios) {
    if (!validarCiudad($ciudad)) {
        $mensaje = "❌ Ciudad inválida. Mínimo 2 caracteres.";
        $tipo_mensaje = 'error';
    } else {
        // Construir URL correctamente - VERIFICAR QUE LA API KEY SE INCLUYE
        $url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($ciudad) . "&appid=" . $apiKey . "&units=metric&lang=es";
        
        // Depuración: Ver la URL que se está generando
        // echo "URL: " . $url; // Descomentar para depurar
        
        $response = apiRequest($url);
        
        // Depuración: Ver la respuesta
        // echo "<pre>"; print_r($response); echo "</pre>"; // Descomentar para depurar
        
        if ($response['error']) {
            $mensaje = "❌ Error de conexión: " . $response['message'];
            $tipo_mensaje = 'error';
        } else {
            $statusCode = $response['status'];
            $data = $response['data'];
            
            if ($statusCode == 200) {
                $result = $data;
                $mensaje = "✅ Clima obtenido para " . $result['name'];
                $tipo_mensaje = 'exito';
            } elseif ($statusCode == 401) {
                $mensaje = "❌ Error 401: API Key inválida. Verifica tu clave: " . substr($apiKey, 0, 10) . "...";
                $tipo_mensaje = 'error';
            } elseif ($statusCode == 404) {
                $mensaje = "❌ Error 404: Ciudad '$ciudad' no encontrada";
                $tipo_mensaje = 'error';
            } elseif ($statusCode == 429) {
                $mensaje = "❌ Error 429: Demasiadas peticiones. Espera un momento.";
                $tipo_mensaje = 'error';
            } else {
                $mensaje = "❌ Error desconocido (Código: $statusCode). " . ($data['message'] ?? '');
                $tipo_mensaje = 'error';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Clima - OpenWeatherMap</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Sistema de Consulta de Clima</h1>
            <p>Grupo 4 - UCV</p>
        </div>
        
        <div class="nav">
            <a href="?action=clima">Clima por Ciudad</a>
            <a href="?action=multiples">Múltiples Ciudades</a>
            <a href="?action=usuarios">Usuarios (JSONPlaceholder)</a>
        </div>
        
        <?php if ($mensaje): ?>
            <div class="mensaje <?= $tipo_mensaje ?>">
                <?= $mensaje ?>
            </div>
        <?php endif; ?>
        
        <!-- Formulario Clima Individual -->
        <?php if ($action === 'clima'): ?>
        <div class="card">
            <h2>Consultar Clima por Ciudad</h2>
            <form method="GET">
                <input type="hidden" name="action" value="clima">
                <div class="form-group">
                    <label>Nombre de la ciudad:</label>
                    <input type="text" name="ciudad" placeholder="Ej: Lima, Madrid, New York" 
                           value="<?= htmlspecialchars($ciudad) ?>" required>
                    <small>Ingresa el nombre de la ciudad en español o inglés</small>
                </div>
                <button type="submit">Buscar Clima</button>
            </form>
            
            <?php if ($result && isset($result['main'])): ?>
            <div style="margin-top: 30px; text-align: center;">
                <div class="clima-card">
                    <h3><?= $result['name'] ?></h3>
                    <div class="clima-temp"><?= round($result['main']['temp']) ?>°C</div>
                    <div class="clima-info">💧 Humedad: <?= $result['main']['humidity'] ?>%</div>
                    <div class="clima-info">🌤️ <?= ucfirst($result['weather'][0]['description']) ?></div>
                    <div class="clima-info">🌡️ Sensación: <?= round($result['main']['feels_like']) ?>°C</div>
                    <div class="clima-info">💨 Viento: <?= $result['wind']['speed'] ?> m/s</div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Múltiples Ciudades -->
        <?php if ($action === 'multiples'): ?>
        <div class="card">
            <h2>Consultar Clima para Múltiples Ciudades</h2>
            <form method="GET">
                <input type="hidden" name="action" value="multiples">
                <div class="form-group">
                    <label>Ciudades (separadas por comas):</label>
                    <input type="text" name="ciudades" placeholder="Ej: Lima, Madrid, Bogotá, Santiago" required>
                    <small>Ingresa varias ciudades separadas por comas</small>
                </div>
                <button type="submit">Buscar Clima</button>
            </form>
            
            <?php if ($result && is_array($result) && !isset($result['main'])): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Ciudad</th>
                            <th>Temperatura</th>
                            <th>Humedad</th>
                            <th>Descripción</th>
                            <th>Viento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result as $ciudadData): ?>
                        <tr>
                            <td><strong><?= $ciudadData['name'] ?></strong></td>
                            <td><?= round($ciudadData['main']['temp']) ?>°C</td>
                            <td><?= $ciudadData['main']['humidity'] ?>%</td>
                            <td><?= ucfirst($ciudadData['weather'][0]['description']) ?></td>
                            <td><?= $ciudadData['wind']['speed'] ?> m/s</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- JSONPlaceholder con Fetch API -->
        <?php if ($action === 'usuarios'): ?>
        <div class="card">
            <h2>Lista de Usuarios (JSONPlaceholder API)</h2>
            <button id="cargarUsuarios">Cargar Usuarios</button>
            <div id="usuariosContainer" class="usuarios-grid" style="margin-top: 20px;"></div>
        </div>
        
        <script>
            document.getElementById('cargarUsuarios').addEventListener('click', async function() {
                const container = document.getElementById('usuariosContainer');
                container.innerHTML = '<div class="loading"><div class="spinner"></div><p>Cargando usuarios...</p></div>';
                
                try {
                    const response = await fetch('https://jsonplaceholder.typicode.com/users');
                    const usuarios = await response.json();
                    
                    container.innerHTML = '';
                    usuarios.forEach(usuario => {
                        const usuarioCard = document.createElement('div');
                        usuarioCard.className = 'usuario-card';
                        usuarioCard.innerHTML = `
                            <h3>${usuario.name}</h3>
                            <p>${usuario.email}</p>
                            <p>${usuario.phone}</p>
                            <p>${usuario.company.name}</p>
                            <p>${usuario.website}</p>
                        `;
                        container.appendChild(usuarioCard);
                    });
                } catch (error) {
                    container.innerHTML = '<p class="mensaje error">❌ Error al cargar usuarios: ' + error.message + '</p>';
                }
            });
        </script>
        <?php endif; ?>
    </div>
</body>
</html>