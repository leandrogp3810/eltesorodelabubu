<?php
// Configuración
$FLAG = "CYBERLAB{p4dd1ng_0r4cl3_l4bubu}";
$KEY = "LabubuSecretKey16"; // 16 bytes para AES-128

// Mensaje que se va a cifrar (incluye la flag)
$MESSAGE_TO_ENCRYPT = "🔐 Labubu Cifrado - Oracle Padding Attack Challenge

¡Hola, humano! Soy Labubu, el guardián de los secretos cifrados.

He cifrado un mensaje muy especial usando AES-CBC con padding PKCS#7.
El mensaje contiene una flag que necesitas recuperar.

¿Cómo puedes hacerlo? Usando mi oráculo de padding, por supuesto.

Mi oráculo te dirá si el padding es válido o no cuando descifres
un ciphertext. ¡Usa esa información sabiamente!

El mensaje que cifré es:
CYBERLAB{p4dd1ng_0r4cl3_l4bubu}

¡Buena suerte descifrándolo! 🧸✨";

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

// Si es una petición a la raíz, mostrar la página web
if ($path === '/' && $method === 'GET') {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Labubu Cifrado - Oracle Padding Attack Challenge</title>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                margin: 0;
                padding: 20px;
                min-height: 100vh;
            }
            .container {
                max-width: 800px;
                margin: 0 auto;
                background: white;
                border-radius: 15px;
                padding: 30px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            }
            .header {
                text-align: center;
                margin-bottom: 30px;
            }
            .labubu-emoji {
                font-size: 3em;
                display: block;
                margin-bottom: 10px;
            }
            h1 {
                color: #333;
                margin: 0;
                font-size: 2.5em;
            }
            .subtitle {
                color: #666;
                font-size: 1.2em;
                margin: 10px 0;
            }
            .card {
                background: #f8f9fa;
                border-radius: 10px;
                padding: 20px;
                margin: 20px 0;
                border-left: 4px solid #667eea;
            }
            .btn {
                background: #667eea;
                color: white;
                border: none;
                padding: 12px 24px;
                border-radius: 5px;
                cursor: pointer;
                font-size: 16px;
                margin: 5px;
                transition: background 0.3s;
            }
            .btn:hover {
                background: #5a6fd8;
            }
            .form-group {
                margin: 15px 0;
            }
            label {
                display: block;
                margin-bottom: 5px;
                font-weight: bold;
                color: #333;
            }
            input, textarea {
                width: 100%;
                padding: 10px;
                border: 1px solid #ddd;
                border-radius: 5px;
                font-size: 14px;
                box-sizing: border-box;
            }
            textarea {
                height: 100px;
                resize: vertical;
            }
            .result {
                margin: 15px 0;
                padding: 15px;
                border-radius: 5px;
                font-family: monospace;
                white-space: pre-wrap;
            }
            .success {
                background: #d4edda;
                border: 1px solid #c3e6cb;
                color: #155724;
            }
            .error {
                background: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
            }
            .info {
                background: #d1ecf1;
                border: 1px solid #bee5eb;
                color: #0c5460;
            }
            .endpoint {
                background: #e9ecef;
                padding: 10px;
                border-radius: 5px;
                margin: 10px 0;
                font-family: monospace;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <span class="labubu-emoji">🧸</span>
                <h1>Labubu Cifrado</h1>
                <p class="subtitle">Oracle Padding Attack Challenge</p>
            </div>

            <div class="card">
                <h2>🎯 Desafío</h2>
                <p>El misterioso Labubu ha cifrado un mensaje secreto usando <strong>AES-CBC</strong>. Tu objetivo es descifrar este mensaje.</p>
                
                <p><strong>¿Cómo funciona?</strong></p>
                <ul>
                    <li>El endpoint <code>/decrypt</code> te dice si el padding es válido o no</li>
                    <li>Puedes modificar el ciphertext y el IV para probar diferentes valores</li>
                    <li>Analiza las respuestas del oráculo para encontrar patrones</li>
                    <li>El mensaje contiene una flag en formato <code>CYBERLAB{...}</code></li>
                </ul>

                <div class="endpoint">
                    <strong>GET</strong> /get_challenge - Obtener el ciphertext y IV del desafío<br>
                    <strong>POST</strong> /decrypt - Verificar si el padding es válido (oráculo)
                </div>
            </div>

            <div class="card">
                <h2>🔐 Obtener Desafío</h2>
                <p id="challengeMessage">Haz clic en "Obtener Desafío" para comenzar</p>
                <button id="getChallengeBtn" class="btn">Obtener Desafío</button>
                <div id="challengeResult" class="result" style="display: none;"></div>
            </div>

            <div class="card">
                <h2>🔍 Verificar Padding</h2>
                <div class="form-group">
                    <label for="ciphertext">Ciphertext (hex):</label>
                    <textarea id="ciphertext" placeholder="Ingresa el ciphertext en formato hexadecimal..."></textarea>
                </div>
                <div class="form-group">
                    <label for="iv">IV (hex):</label>
                    <input type="text" id="iv" placeholder="Ingresa el IV en formato hexadecimal...">
                </div>
                <button id="decryptBtn" class="btn">Verificar Padding</button>
                <div id="decryptResult" class="result" style="display: none;"></div>
            </div>

            <div class="card">
                <h2>🏆 Enviar Flag</h2>
                <p>Si has logrado descifrar el mensaje, ingresa la flag aquí:</p>
                <div class="form-group">
                    <label for="flag">Flag:</label>
                    <input type="text" id="flag" placeholder="CYBERLAB{...}">
                </div>
                <button id="submitFlagBtn" class="btn">Verificar Flag</button>
                <div id="flagResult" class="result" style="display: none;"></div>
            </div>
        </div>

        <script>
            let currentChallenge = null;

            document.getElementById('getChallengeBtn').addEventListener('click', async () => {
                try {
                    const response = await fetch('/get_challenge');
                    const data = await response.json();
                    
                    currentChallenge = data;
                    
                    document.getElementById('challengeMessage').textContent = 'Desafío obtenido exitosamente!';
                    document.getElementById('ciphertext').value = data.ciphertext;
                    document.getElementById('iv').value = data.iv;
                    
                    const resultDiv = document.getElementById('challengeResult');
                    resultDiv.style.display = 'block';
                    resultDiv.className = 'result success';
                    resultDiv.textContent = `IV: ${data.iv}\nCiphertext: ${data.ciphertext.substring(0, 100)}...\nMensaje: ${data.message}`;
                } catch (error) {
                    const resultDiv = document.getElementById('challengeResult');
                    resultDiv.style.display = 'block';
                    resultDiv.className = 'result error';
                    resultDiv.textContent = 'Error obteniendo el desafío: ' + error.message;
                }
            });

            document.getElementById('decryptBtn').addEventListener('click', async () => {
                const ciphertext = document.getElementById('ciphertext').value;
                const iv = document.getElementById('iv').value;
                
                if (!ciphertext || !iv) {
                    alert('Por favor ingresa el ciphertext y el IV');
                    return;
                }
                
                try {
                    const response = await fetch('/decrypt', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            ciphertext: ciphertext,
                            iv: iv
                        })
                    });
                    
                    const data = await response.json();
                    
                    const resultDiv = document.getElementById('decryptResult');
                    resultDiv.style.display = 'block';
                    resultDiv.className = data.valid ? 'result success' : 'result error';
                    resultDiv.textContent = `Padding válido: ${data.valid}`;
                } catch (error) {
                    const resultDiv = document.getElementById('decryptResult');
                    resultDiv.style.display = 'block';
                    resultDiv.className = 'result error';
                    resultDiv.textContent = 'Error verificando padding: ' + error.message;
                }
            });

            document.getElementById('submitFlagBtn').addEventListener('click', () => {
                const flag = document.getElementById('flag').value;
                
                if (flag === '<?php echo $FLAG; ?>') {
                    const resultDiv = document.getElementById('flagResult');
                    resultDiv.style.display = 'block';
                    resultDiv.className = 'result success';
                    resultDiv.textContent = '¡Felicitaciones! Has encontrado la flag correcta! 🎉';
                } else {
                    const resultDiv = document.getElementById('flagResult');
                    resultDiv.style.display = 'block';
                    resultDiv.className = 'result error';
                    resultDiv.textContent = 'Flag incorrecta. Sigue intentando!';
                }
            });
        </script>
    </body>
    </html>
    <?php
    exit();
}

// Para las demás rutas, usar JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

switch ($path) {
    case '/get_challenge':
        if ($method === 'GET') {
            $iv = generateIV();
            $ciphertext = encrypt($MESSAGE_TO_ENCRYPT, $KEY, $iv);
            
            echo json_encode([
                'iv' => bin2hex($iv),
                'ciphertext' => bin2hex($ciphertext),
                'message' => 'Labubu ha cifrado un mensaje secreto. ¿Podrás descifrarlo usando el oráculo?',
                'challenge_info' => [
                    'name' => 'Labubu Cifrado',
                    'category' => 'Web/Crypto',
                    'difficulty' => 'Medium-Hard',
                    'algorithm' => 'AES-128-CBC',
                    'padding' => 'PKCS7',
                    'flag_format' => 'CYBERLAB{...}',
                    'message_length' => strlen($MESSAGE_TO_ENCRYPT),
                    'blocks' => ceil(strlen($MESSAGE_TO_ENCRYPT) / 16)
                ],
                'instructions' => [
                    '1. Usa el endpoint /decrypt como oráculo de padding',
                    '2. Modifica el ciphertext para probar diferentes valores',
                    '3. Analiza las respuestas del oráculo',
                    '4. Implementa un Padding Oracle Attack',
                    '5. Recupera la flag del mensaje descifrado'
                ]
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
        
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}
?>