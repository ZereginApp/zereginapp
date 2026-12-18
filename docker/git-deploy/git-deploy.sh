#!/bin/bash

# Hay que hacer manualmente el clone en la carpeta

cd /opt/docker/zereginapp/src/develop/zereginapp
echo "haciendo git fetch"
git fetch origin develop

# Obtener hashes del commit local y del remoto
LOCAL_HASH=$(git rev-parse HEAD)
REMOTE_HASH=$(git rev-parse "origin/develop")

if [ "$LOCAL_HASH" != "$REMOTE_HASH" ]; then
    echo "Cambios detectados ($LOCAL_HASH -> $REMOTE_HASH). Actualizando..."
    # reset --hard evita conflictos si alguien tocó un archivo en el servidor
    git reset --hard "origin/develop"

    # Creamos un contenedor para compilar angular
    echo "Creando contenedor angular"
    docker run --rm \
        -v /opt/docker/zereginapp/src/develop/zereginapp/frontend:/app \
        -v /app/node_modules \
        -w /app \
        node:lts \
        bash -c "npm install && npx ng build"

    rsync --delete -avr /opt/docker/zereginapp/src/develop/zereginapp/frontend/dist/zereginapp/browser/ /opt/docker/zereginapp/nginx/html
    echo "angular deployed"

    #Laravel, similar a angular pero sin tener que compilarlo, o si, no lo se :)

else
    echo "No hay cambios nuevos en el repositorio."
fi
