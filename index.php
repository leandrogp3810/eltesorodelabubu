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
        
    case '/':
        echo json_encode([
            'message' => 'Labubu Cifrado - Oracle Padding Attack Challenge',
            'endpoints' => [
                'GET /get_challenge' => 'Obtener el ciphertext y IV del desafío',
                'POST /decrypt' => 'Verificar si el padding es válido (oráculo)'
            ],
            'instructions' => 'Envía bloques cifrados al endpoint /decrypt para verificar padding.'
        ]);
        break;
        
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}
?>
