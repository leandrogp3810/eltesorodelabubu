<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Configuración
$FLAG = "CYBERLAB{p4dd1ng_0r4cl3_l4bubu}";
$KEY = "LabubuSecretKey16"; // 16 bytes para AES-128

// Función para generar IV aleatorio
function generateIV() {
    return openssl_random_pseudo_bytes(16);
}

// Función para padding PKCS7
function pkcs7_pad($data, $block_size = 16) {
    $pad_length = $block_size - (strlen($data) % $block_size);
    return $data . str_repeat(chr($pad_length), $pad_length);
}

// Función para verificar padding PKCS7
function pkcs7_unpad($data) {
    $pad_length = ord($data[strlen($data) - 1]);
    if ($pad_length < 1 || $pad_length > 16) {
        throw new Exception("Bad padding length");
    }
    $padding = substr($data, -$pad_length);
    if ($padding !== str_repeat(chr($pad_length), $pad_length)) {
        throw new Exception("Bad padding bytes");
    }
    return substr($data, 0, -$pad_length);
}

// Función para cifrar con AES-CBC
function encrypt($data, $key, $iv) {
    $padded_data = pkcs7_pad($data);
    return openssl_encrypt($padded_data, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);
}

// Función para descifrar con AES-CBC
function decrypt($ciphertext, $key, $iv) {
    return openssl_decrypt($ciphertext, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);
}

// WAF simple - limitar tamaño del ciphertext
function waf_check($ciphertext) {
    if (strlen($ciphertext) > 1024) {
        return false;
    }
    return true;
}

// Rate limiting simple
$rate_limit_file = 'rate_limit.json';
$current_time = time();
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

function check_rate_limit($ip, $time) {
    global $rate_limit_file;
    
    if (!file_exists($rate_limit_file)) {
        file_put_contents($rate_limit_file, json_encode([]));
    }
    
    $rate_data = json_decode(file_get_contents($rate_limit_file), true);
    
    // Limpiar entradas antiguas (más de 1 minuto)
    foreach ($rate_data as $client => $last_request) {
        if ($time - $last_request > 60) {
            unset($rate_data[$client]);
        }
    }
    
    // Verificar rate limit (máximo 1 request por segundo)
    if (isset($rate_data[$ip]) && ($time - $rate_data[$ip]) < 1) {
        return false;
    }
    
    $rate_data[$ip] = $time;
    file_put_contents($rate_limit_file, json_encode($rate_data));
    return true;
}

// Función para agregar ruido ocasional (10% de probabilidad)
function add_noise() {
    return (rand(1, 100) <= 10);
}

// Manejar OPTIONS para CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

switch ($path) {
    case '/get_challenge':
        if ($method === 'GET') {
            $iv = generateIV();
            $ciphertext = encrypt($FLAG, $KEY, $iv);
            
            echo json_encode([
                'iv' => bin2hex($iv),
                'ciphertext' => bin2hex($ciphertext),
                'message' => 'Labubu ha cifrado un mensaje secreto. ¿Podrás descifrarlo usando el oráculo?'
            ]);
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/decrypt':
        if ($method === 'POST') {
            // Verificar rate limit
            if (!check_rate_limit($client_ip, $current_time)) {
                http_response_code(429);
                echo json_encode(['error' => 'Rate limit exceeded. Please wait 1 second between requests.']);
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['ciphertext']) || !isset($input['iv'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Missing ciphertext or iv']);
                break;
            }
            
            try {
                $ciphertext = hex2bin($input['ciphertext']);
                $iv = hex2bin($input['iv']);
                $customPadding = isset($input['padding']) && !empty($input['padding']) ? hex2bin($input['padding']) : null;
                
                // WAF check
                if (!waf_check($ciphertext)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Ciphertext too large']);
                    break;
                }
                
                // Verificar que el ciphertext sea múltiplo de 16 bytes
                if (strlen($ciphertext) % 16 !== 0) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Invalid ciphertext length']);
                    break;
                }
                
                // Si se proporciona padding personalizado, modificar el último bloque
                if ($customPadding !== null) {
                    $blocks = str_split($ciphertext, 16);
                    $lastBlock = end($blocks);
                    $modifiedLastBlock = $customPadding;
                    
                    // Asegurar que el padding personalizado sea de 16 bytes
                    if (strlen($modifiedLastBlock) < 16) {
                        $modifiedLastBlock = str_pad($modifiedLastBlock, 16, "\0");
                    } elseif (strlen($modifiedLastBlock) > 16) {
                        $modifiedLastBlock = substr($modifiedLastBlock, 0, 16);
                    }
                    
                    // Reemplazar el último bloque
                    $blocks[count($blocks) - 1] = $modifiedLastBlock;
                    $ciphertext = implode('', $blocks);
                }
                
                // Descifrar
                $decrypted = decrypt($ciphertext, $KEY, $iv);
                
                // Verificar padding
                pkcs7_unpad($decrypted);
                
                // Agregar ruido ocasional
                if (add_noise()) {
                    echo json_encode(['valid' => (rand(0, 1) === 1)]);
                } else {
                    echo json_encode(['valid' => true]);
                }
                
            } catch (Exception $e) {
                // Agregar ruido ocasional incluso en errores
                if (add_noise()) {
                    echo json_encode(['valid' => (rand(0, 1) === 1)]);
                } else {
                    echo json_encode(['valid' => false]);
                }
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/verify_flag':
        if ($method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['flag'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Flag is required']);
                break;
            }
            
            $submitted_flag = $input['flag'];
            
            if ($submitted_flag === $FLAG) {
                echo json_encode([
                    'success' => true,
                    'message' => '¡Felicitaciones! Has resuelto el desafío correctamente.',
                    'flag' => $FLAG
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Flag incorrecta. Sigue intentando.'
                ]);
            }
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/':
        // Servir el frontend HTML
        serveFrontend();
        break;
        
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}

// Función para servir el frontend HTML
function serveFrontend() {
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Labubu Cifrado - Oracle Padding Attack Challenge</title>
    <link rel="stylesheet" href="/static/style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <span class="labubu-emoji">🧸</span>
            <h1>Labubu Cifrado</h1>
            <p>Oracle Padding Attack Challenge</p>
        </div>

        <div class="challenge-info">
            <h2>🎯 Desafío</h2>
            <p>El misterioso Labubu ha cifrado un mensaje secreto usando <strong>AES-CBC</strong>. Tu objetivo es descifrar este mensaje.</p>
            
            <p><strong>¿Cómo funciona?</strong></p>
            <ul>
                <li>El endpoint <code>/decrypt</code> te dice si el padding es válido o no</li>
                <li>Puedes modificar el ciphertext y el IV para probar diferentes valores</li>
                <li>Analiza las respuestas del oráculo para encontrar patrones</li>
                <li>El mensaje contiene una flag en formato <code>CYBERLAB{...}</code></li>
            </ul>

            <div class="endpoints">
                <h3>📡 Endpoints Disponibles</h3>
                <div class="endpoint">
                    <span class="endpoint-method">GET</span> /get_challenge - Obtener el ciphertext y IV del desafío
                </div>
                <div class="endpoint">
                    <span class="endpoint-method">POST</span> /decrypt - Verificar si el padding es válido (oráculo)
                </div>
            </div>
        </div>

        <div class="main-content">
            <div class="card">
                <h2>🔐 Obtener Desafío</h2>
                <p id="challengeMessage">Haz clic en "Obtener Desafío" para comenzar</p>
                <button id="getChallengeBtn" class="btn">Obtener Desafío</button>
            </div>

            <div class="card">
                <h2>🔍 Verificar Padding</h2>
                <div class="form-group">
                    <label for="ciphertext">Ciphertext (hex):</label>
                    <div style="display: flex; align-items: center;">
                        <textarea id="ciphertext" rows="3" placeholder="Ingresa el ciphertext en formato hexadecimal..."></textarea>
                        <button id="copyCiphertextBtn" class="copy-btn">📋</button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="iv">IV (hex):</label>
                    <div style="display: flex; align-items: center;">
                        <input type="text" id="iv" placeholder="Ingresa el IV en formato hexadecimal...">
                        <button id="copyIvBtn" class="copy-btn">📋</button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="padding">Padding (hex):</label>
                    <div style="display: flex; align-items: center;">
                        <input type="text" id="padding" placeholder="Ingresa el padding en formato hexadecimal (opcional)...">
                        <button id="copyPaddingBtn" class="copy-btn">📋</button>
                    </div>
                    <small style="color: #666; font-size: 0.9em;">Deja vacío para usar el padding original del ciphertext</small>
                </div>

                <button id="decryptBtn" class="btn">Verificar Padding</button>
                <button onclick="generateExample()" class="btn" style="background: #17a2b8; margin-top: 10px;">Generar Ejemplo</button>
            </div>
        </div>

        <div class="card" style="grid-column: 1 / -1;">
            <h2>🏆 Enviar Resolución</h2>
            <p>Si has logrado descifrar el mensaje, ingresa la flag aquí:</p>
            <div class="form-group">
                <label for="flag">Flag:</label>
                <div style="display: flex; align-items: center;">
                    <input type="text" id="flag" placeholder="CYBERLAB{...}" style="flex: 1;">
                    <button id="submitFlagBtn" class="btn" style="width: auto; margin-left: 10px;">Verificar Flag</button>
                </div>
            </div>
            <div id="flagResult" class="result" style="display: none;"></div>
        </div>

        <div id="result" class="result" style="display: none;"></div>
    </div>

    <script src="/static/app.js"></script>
    <script>
        // Hacer la instancia globalmente accesible
        document.addEventListener('DOMContentLoaded', () => {
            window.labubuChallenge = new LabubuChallenge();
        });
    </script>
</body>
</html>
    <?php
}
?>
