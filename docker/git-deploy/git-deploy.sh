#!/bin/bash

set -Eeuo pipefail

# Hay que hacer manualmente el clone en la carpeta

cd /opt/docker/zereginapp/src/develop/zereginapp
echo "haciendo git fetch"
git fetch origin develop

# Obtener hashes del commit local y del remoto
LOCAL_HASH=$(git rev-parse HEAD)
REMOTE_HASH=$(git rev-parse "origin/develop")

if [ "$LOCAL_HASH" != "$REMOTE_HASH" ]; then
# Por si hay que forzar la descarga
# if [ "$LOCAL_HASH" == "$REMOTE_HASH" ]; then
    echo "Cambios detectados ($LOCAL_HASH -> $REMOTE_HASH). Actualizando..."
    # reset --hard evita conflictos si alguien tocó un archivo en el servidor
    git reset --hard "origin/develop"

    # Configuracion nginx
    OLD_FILE=/opt/docker/zereginapp/nginx/conf.d/default.conf
    NEW_FILE=/opt/docker/zereginapp/src/develop/zereginapp/docker/nginx/conf.d/default.conf
    if cmp -s "$OLD_FILE" "$NEW_FILE"; then
        echo "Ficheros configuracion nginx sin cambios"
    else
        rsync -avr "$NEW_FILE" "$OLD_FILE"
        docker container restart nginx
    fi
    
    # Configuracion nginx-php
    OLD_FILE=/opt/docker/zereginapp/nginx-php/conf.d/default.conf
    NEW_FILE=/opt/docker/zereginapp/src/develop/zereginapp/docker/nginx-php/conf.d/default.conf
    if cmp -s "$OLD_FILE" "$NEW_FILE"; then
        echo "Ficheros configuracion nginx-php sin cambios"
    else
        rsync -avr "$NEW_FILE" "$OLD_FILE"
        docker container restart nginx-php
    fi
    
    # Configuracion traefik
    OLD_FILE_CONFIG=/opt/docker/zereginapp/traefik/traefik.yml
    NEW_FILE_CONFIG=/opt/docker/zereginapp/src/develop/zereginapp/docker/traefik/traefik.yml
    if cmp -s "$OLD_FILE_CONFIG" "$NEW_FILE_CONFIG"; then
        echo "Ficheros configuracion traefik config sin cambios"
    else
        rsync -avr "$NEW_FILE_CONFIG" "$OLD_FILE_CONFIG"
        docker container restart traefik
    fi

    OLD_FILE_DYNAMIC=/opt/docker/zereginapp/traefik/config-dynamic.yml
    NEW_FILE_DYNAMIC=/opt/docker/zereginapp/src/develop/zereginapp/docker/traefik/config-dynamic.yml
    if cmp -s "$OLD_FILE_DYNAMIC" "$NEW_FILE_DYNAMIC"; then
        echo "Ficheros configuracion traefik dynamic sin cambios"
    else
        rsync -avr "$NEW_FILE_DYNAMIC" "$OLD_FILE_DYNAMIC"
    fi

    # Creamos un contenedor para compilar angular
    echo "Creando contenedor angular"
    docker run --rm \
        -v /opt/docker/zereginapp/src/develop/zereginapp/frontend:/app \
        -v /app/node_modules \
        -w /app \
        node:22 \
        bash -c "npm ci && npx ng build"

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