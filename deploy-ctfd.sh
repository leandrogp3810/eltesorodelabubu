#!/bin/bash

# Script para desplegar el desafío Labubu Cifrado en CTFd
# Basado en la documentación oficial de CTFd: https://docs.ctfd.io/tutorials/challenges/deploying-challenges

set -e

# Configuración
IMAGE_NAME="labubu-cifrado"
SERVICE_NAME="labubu-cifrado"
CTFD_SUBDOMAIN="your-subdomain"  # Cambiar por tu subdominio de CTFd

echo "🚀 Desplegando desafío Labubu Cifrado en CTFd..."

# 1. Construir la imagen Docker
echo "📦 Construyendo imagen Docker..."
docker build -t $IMAGE_NAME .

# 2. Verificar que la imagen se construyó correctamente
echo "✅ Verificando imagen..."
docker images | grep $IMAGE_NAME

# 3. Probar la imagen localmente (opcional)
echo "🧪 Probando imagen localmente..."
docker run -d -p 8080:80 --name test-$IMAGE_NAME $IMAGE_NAME
sleep 5

# Verificar que el servicio responde
if curl -f http://localhost:8080/ > /dev/null 2>&1; then
    echo "✅ Servicio funcionando correctamente"
else
    echo "❌ Error: El servicio no responde"
    docker logs test-$IMAGE_NAME
    docker stop test-$IMAGE_NAME
    docker rm test-$IMAGE_NAME
    exit 1
fi

# Limpiar contenedor de prueba
docker stop test-$IMAGE_NAME
docker rm test-$IMAGE_NAME

echo ""
echo "🎯 Pasos para desplegar en CTFd:"
echo ""
echo "1. Login como administrador en tu instancia de CTFd"
echo "2. Ve al Admin Panel > Containers"
echo "3. Haz clic en el ícono '+' en la sección Images"
echo "4. Crea una nueva imagen con el nombre: $IMAGE_NAME"
echo ""
echo "5. Login al registro Docker de CTFd:"
echo "   docker login -u 'tu-usuario@$CTFD_SUBDOMAIN.ctfd.io' registry.ctfd.io"
echo ""
echo "6. Etiqueta tu imagen:"
echo "   docker tag $IMAGE_NAME registry.ctfd.io/$CTFD_SUBDOMAIN/$IMAGE_NAME"
echo ""
echo "7. Sube la imagen:"
echo "   docker push registry.ctfd.io/$CTFD_SUBDOMAIN/$IMAGE_NAME"
echo ""
echo "8. Crea un servicio:"
echo "   - Ve a Admin Panel > Containers > Services"
echo "   - Haz clic en el ícono '+'"
echo "   - Nombre del servicio: $SERVICE_NAME"
echo "   - Selecciona la imagen: $IMAGE_NAME"
echo "   - Haz clic en Create"
echo ""
echo "9. El servicio se desplegará automáticamente"
echo "   - Recibirás un email con el hostname del desafío"
echo "   - El hostname será algo como: https://$SERVICE_NAME.chals.io"
echo ""
echo "📚 Documentación completa: https://docs.ctfd.io/tutorials/challenges/deploying-challenges"
echo ""
echo "✅ Imagen lista para desplegar en CTFd!"
