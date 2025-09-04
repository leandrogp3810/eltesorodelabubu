# Labubu Cifrado - Oracle Padding Attack Challenge

## 🔐 Descripción del Desafío

**Categoría:** Web / Crypto  
**Dificultad:** Medium–Hard  
**Nombre:** Labubu Cifrado

El misterioso Labubu cifra mensajes en un sistema casero usando AES en modo CBC. Parece seguro… hasta que te das cuenta de que su oráculo responde distinto si el padding es correcto o no.

Tienes un ciphertext generado con ese esquema y acceso a un endpoint que te dice si el padding del descifrado es válido o inválido.

¿Podrás explotar el oráculo para recuperar la flag escondida en el mensaje?

**Formato de la flag:** `CYBERLAB{...}`

## 🚀 Instalación y Configuración

### Requisitos
- PHP 7.4 o superior
- Extensión OpenSSL habilitada
- Servidor web (Apache/Nginx) o servidor de desarrollo PHP

### Instalación
1. Clona o descarga los archivos del desafío
2. Coloca los archivos en el directorio de tu servidor web
3. Asegúrate de que PHP tenga permisos de escritura para el archivo `rate_limit.json`

### Configuración del Servidor
```bash
# Para desarrollo local con servidor PHP integrado:
php -S localhost:8000

# O configura tu servidor web para servir desde este directorio
```

## 📂 Archivos del Desafío

- `index.php` - Servicio web principal con los endpoints
- `challenge.txt` - Contiene el IV y ciphertext del desafío
- `generate_challenge.php` - Script para generar nuevos desafíos
- `README.md` - Este archivo de documentación

## 🌐 Endpoints Disponibles

### GET /
Interfaz web frontend para interactuar con el desafío.

### GET /get_challenge
Obtiene un nuevo ciphertext y IV para el desafío.

**Respuesta:**
```json
{
    "iv": "a1b2c3d4e5f678901234567890123456",
    "ciphertext": "8f2a1b3c4d5e6f7890abcdef1234567890abcdef1234567890abcdef12345678",
    "message": "Labubu ha cifrado un mensaje secreto. ¿Podrás descifrarlo usando el oráculo?"
}
```

### POST /decrypt
Verifica si el padding de un ciphertext es válido (oráculo).

**Parámetros:**
```json
{
    "ciphertext": "hex_string",
    "iv": "hex_string"
}
```

**Respuesta:**
```json
{
    "valid": true
}
```
o
```json
{
    "valid": false
}
```

### POST /verify_flag
Verifica si la flag enviada es correcta.

**Parámetros:**
```json
{
    "flag": "CYBERLAB{...}"
}
```

**Respuesta:**
```json
{
    "success": true,
    "message": "¡Felicitaciones! Has resuelto el desafío correctamente.",
    "flag": "CYBERLAB{p4dd1ng_0r4cl3_l4bubu}"
}
```

## 🎯 Cómo Resolver el Desafío

1. **Obtén el ciphertext:** Usa el endpoint `/get_challenge` para obtener el IV y ciphertext
2. **Analiza el oráculo:** 
   - Modifica el ciphertext y prueba con el endpoint `/decrypt`
   - Observa las respuestas del oráculo para encontrar patrones
   - Experimenta con diferentes valores
3. **Descifra la flag:** Una vez que tengas el texto plano, busca la flag en formato `CYBERLAB{...}`
4. **Verifica la flag:** Usa el endpoint `/verify_flag` o la interfaz web para confirmar tu respuesta

## 🔧 Características de Dificultad

### WAF (Web Application Firewall)
- Limita el tamaño del ciphertext a 1024 bytes máximo

### Rate Limiting
- Máximo 1 request por segundo por IP
- Respuesta HTTP 429 si se excede el límite

### Ruido Aleatorio
- 10% de probabilidad de respuesta aleatoria para confundir scripts automatizados

## 🐳 Docker

### Desarrollo Local

```bash
docker build -t labubu-cifrado .
docker run -p 8080:80 labubu-cifrado
```

### Despliegue en CTFd

Este desafío está optimizado para el sistema de despliegue automático de CTFd. Para desplegarlo:

#### Opción 1: Script Automático
```bash
./deploy-ctfd.sh
```

#### Opción 2: Manual
Sigue los pasos de la [documentación oficial de CTFd](https://docs.ctfd.io/tutorials/challenges/deploying-challenges):

1. **Construir la imagen:**
   ```bash
   docker build -t labubu-cifrado .
   ```

2. **Login al registro de CTFd:**
   ```bash
   docker login -u 'tu-usuario@subdominio.ctfd.io' registry.ctfd.io
   ```

3. **Etiquetar la imagen:**
   ```bash
   docker tag labubu-cifrado registry.ctfd.io/subdominio/labubu-cifrado
   ```

4. **Subir la imagen:**
   ```bash
   docker push registry.ctfd.io/subdominio/labubu-cifrado
   ```

5. **Crear el servicio en CTFd:**
   - Ve a Admin Panel > Containers > Services
   - Crea un nuevo servicio con la imagen subida
   - El servicio se desplegará automáticamente

#### Requisitos para CTFd
- ✅ Imagen construida para plataforma `linux/amd64`
- ✅ Puerto 80 expuesto con `EXPOSE 80`
- ✅ Servicio web funcionando en el puerto expuesto
- ✅ Sin dependencias de Docker Compose

## 🧪 Script de Ejemplo

```python
import requests
import binascii

# Obtener el desafío
response = requests.get('http://localhost:8000/get_challenge')
data = response.json()

iv = data['iv']
ciphertext = data['ciphertext']

print(f"IV: {iv}")
print(f"Ciphertext: {ciphertext}")

# Ejemplo de uso del oráculo
oracle_data = {
    'ciphertext': ciphertext,
    'iv': iv
}

response = requests.post('http://localhost:8000/decrypt', json=oracle_data)
result = response.json()
print(f"Padding válido: {result['valid']}")
```

## 🔒 Consideraciones de Seguridad

- Este desafío está diseñado específicamente para ser vulnerable a Padding Oracle Attacks
- **NO usar en producción** - es solo para fines educativos y CTF
- La clave está hardcodeada para consistencia en el desafío
- El rate limiting es básico y puede ser mejorado

## 📝 Notas para Organizadores

- La flag puede ser cambiada modificando la variable `$FLAG` en `index.php`
- Para generar nuevos desafíos, ejecuta `php generate_challenge.php`
- El archivo `rate_limit.json` se crea automáticamente
- Considera usar HTTPS en entornos de producción

## 🏆 Solución Esperada

Los jugadores deberían implementar un script que:
1. Obtenga el ciphertext del endpoint `/get_challenge`
2. Implemente el algoritmo de Padding Oracle Attack
3. Descifre byte por byte usando el oráculo
4. Extraiga la flag del texto plano resultante

## 🏆 Configuración para CTFd

### Archivos de Configuración
- `ctfd-config.json` - Configuración completa del desafío para CTFd
- `deploy-ctfd.sh` - Script automatizado para despliegue

### Características del Desafío
- **Categoría:** Crypto
- **Dificultad:** Medium-Hard
- **Puntos:** 400
- **Flag:** `CYBERLAB{p4dd1ng_0r4cl3_l4bubu}`
- **Tags:** crypto, padding-oracle, aes-cbc, oracle-attack

### Vulnerabilidad
- **CWE-327:** Use of a Broken or Risky Cryptographic Algorithm
- **OWASP A02:2021:** Cryptographic Failures
- **Técnica:** Padding Oracle Attack contra AES-CBC

### Hints para CTFd
1. El endpoint /decrypt te dice si el padding es válido o no
2. Puedes modificar el ciphertext y el IV para probar diferentes valores
3. Implementa un algoritmo de Padding Oracle Attack byte por byte
4. El mensaje contiene una flag en formato CYBERLAB{...}

### Monitoreo
- Rate limiting: 1 request/segundo por IP
- WAF: Máximo 1024 bytes de ciphertext
- Ruido aleatorio: 10% de probabilidad de respuesta aleatoria

¡Buena suerte con el desafío!
