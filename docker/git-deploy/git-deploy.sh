#!/bin/bash

set -Eeuo pipefile

# Hay que hacer manualmente el clone en la carpeta

cd /opt/docker/zereginapp/src/develop/zereginapp
echo "haciendo git fetch"
git fetch origin develop

# Obtener hashes del commit local y del remoto
LOCAL_HASH=$(git rev-parse HEAD)
REMOTE_HASH=$(git rev-parse "origin/develop")

# if [ "$LOCAL_HASH" != "$REMOTE_HASH" ]; then
if [ "$LOCAL_HASH" == "$REMOTE_HASH" ]; then
    echo "Cambios detectados ($LOCAL_HASH -> $REMOTE_HASH). Actualizando..."
    # reset --hard evita conflictos si alguien tocó un archivo en el servidor
    git reset --hard "origin/develop"

    # Creamos un contenedor para compilar angular
    echo "Creando contenedor angular"
    docker run --rm \
        -v /opt/docker/zereginapp/src/develop/zereginapp/frontend:/app \
        -v /app/node_modules \
        -w /app \
        node:22 \
        bash -c "npm install && npx ng build"

    rsync --delete -avr /opt/docker/zereginapp/src/develop/zereginapp/frontend/dist/zereginapp/browser/ /opt/docker/zereginapp/nginx/html
    echo "angular deployed"

    #Laravel
    echo "Desplegando Laravel..."
    rsync -av --delete \
        --exclude='.env' \
        --exclude='storage' \
        --exclude='vendor' \
        /opt/docker/zereginapp/src/develop/zereginapp/backend/ /opt/docker/zereginapp/nginx-php/html/

    docker run --rm \
        -v /opt/docker/zereginapp/nginx-php/html/:/app \
        -w /app \
        composer:latest \
        composer install --no-dev --optimize-autoloader

    docker exec php php artisan migrate --force
    docker exec php php artisan optimize:clear
    docker exec php php artisan config:cache
    docker exec php php artisan route:cache
    docker exec php php artisan view:cache

    docker exec php chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
    docker exec php chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

else
    echo "No hay cambios nuevos en el repositorio."
fi