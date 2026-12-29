# Despliegue de ZereginApp

Documentación sobre la arquitectura de despliegue de **ZereginApp**, el flujo de actualización automática y los pasos necesarios para comprobar y visualizar la aplicación desde la máquina virtual (MV) proporcionada por **BIRT LH**.

* **URL de acceso:** [https://zereginapp.duckdns.org](https://zereginapp.duckdns.org)
* **Directorio del proyecto en la MV:** `/opt/docker/zereginapp/`

---

## Arquitectura y contenedores

El despliegue se gestiona mediante Docker Compose y consta de **5 contenedores** distribuidos en **3 redes aisladas** para separar el tráfico público de la base de datos.

| Contenedor | Imagen | Función principal | Redes |
| :--- | :--- | :--- | :--- |
| **`traefik`** | `traefik:v3` | Proxy inverso y gestión de certificados SSL (Let's Encrypt + DuckDNS). | `frontend-network` |
| **`nginx`** | `nginx:1` | Servidor web encargado de servir la aplicación frontend (Angular). | `frontend-network` |
| **`nginx-php`** | `nginx:1` | Intermediario HTTP → FastCGI para las peticiones dirigidas a `/api`. | `frontend-network`, `backend-network` |
| **`php`** | `php:8-fpm` | Intérprete PHP-FPM encargado de ejecutar la lógica del backend. | `backend-network`, `database-network` |
| **`mysql`** | `mysql` | Servidor de base de datos relacional (`zereginapp`). | `database-network` |

### Detalle de los servicios

* **Traefik:** Es el único punto de entrada desde el exterior (puertos `80` y `443`). Realiza la terminación SSL y enruta el tráfico según la URL:
  * Peticiones generales a `zereginapp.duckdns.org` → **`nginx`** (frontend).
  * Peticiones a `zereginapp.duckdns.org/api` → **`nginx-php`** (backend).
* **Nginx:** Sirve los archivos estáticos compilados de Angular ubicados en `/opt/docker/zereginapp/nginx/html`.
* **nginx-php:** Pieza intermedia imprescindible entre Traefik y PHP. Traefik solo trabaja con tráfico HTTP/HTTPS y no soporta el protocolo **FastCGI**; `nginx-php` recibe las peticiones HTTP de `/api` y las traduce a FastCGI para enviárselas al contenedor `php`.
* **php (PHP-FPM):** Ejecuta el código PHP del backend y se conecta a la base de datos utilizando las credenciales definidas en el archivo `.env` del servidor.
* **MySQL:** Aloja la base de datos `zereginapp` con persistencia mediante el volumen de Docker `db`. Al estar únicamente en `database-network`, no es accesible ni desde el exterior ni desde el frontend.

---

## Cómo acceder y comprobar la aplicación

Para visualizar el proyecto en [https://zereginapp.duckdns.org](https://zereginapp.duckdns.org), asegúrate previamente de cumplir estos dos pasos:

### 1. Verificar que la máquina virtual está encendida
Accede al panel de gestión de la MV proporcionado por **BIRT LH** y comprueba que la máquina esté iniciada y operativa.

### 2. Comprobar que los contenedores están levantados
Conéctate por SSH a la máquina virtual, accede a la carpeta del proyecto y revisa el estado de los servicios:

```bash
cd /opt/docker/zereginapp/
docker compose ps
```

Todos los contenedores (`traefik`, `nginx`, `nginx-php`, `php`, `mysql`) deben aparecer con estado `Up`.

Si alguno está detenido o no aparecen levantados, inícialos en segundo plano con:

```bash
docker compose up -d
```

> **Importante:** Usa siempre la opción `-d` (*detached*) para que los contenedores sigan funcionando cuando cierres la sesión SSH.

Si no aparece ningún error, la aplicación ya estará accesible desde el navegador en [https://zereginapp.duckdns.org](https://zereginapp.duckdns.org).

---

## Despliegue automático (Script + Cron)

El servidor cuenta con un script en Bash programado mediante **cron** que se encarga de descargar la última versión del código desde la rama `develop`, compilar el frontend y actualizar los archivos servidos por Nginx de forma automática.

`*/10 * * * * /opt/git-deploy/git-deploy.sh`

> **Nota:** Actualmente el script automatiza el despliegue del frontend (**Angular**). La automatización del backend (**Laravel**) está pendiente de integración.

### Flujo de ejecución del script

1. **Comprobación de cambios (comparación de hashes):**
   El script descarga las referencias de `origin/develop` (`git fetch`) y compara el hash del último commit local (`LOCAL_HASH`) con el remoto (`REMOTE_HASH`).
   * Si coinciden, termina sin hacer nada (`No hay cambios nuevos en el repositorio.`).
   * Si difieren, inicia el proceso de despliegue.

2. **Sincronización del código local (`git reset --hard`):**
   Fuerza que el repositorio local del servidor quede exactamente igual que `origin/develop`, descartando cualquier modificación manual previa en el servidor para evitar conflictos de Git.

3. **Compilación de Angular en contenedor efímero:**
   Para no instalar Node.js directamente en la MV, se lanza un contenedor temporal con la imagen `node:lts` y la opción `--rm` (se elimina automáticamente al finalizar):
   * Monta la carpeta `frontend` del repositorio en `/app`.
   * Crea un volumen aislado para `/app/node_modules` para evitar conflictos de permisos o dependencias con el host.
   * Ejecuta `npm install && npx ng build`, generando los archivos de producción en `frontend/dist/zereginapp/browser/`.

4. **Publicación en Nginx (`rsync`):**
   Sincroniza la compilación hacia el directorio servido por Nginx (`/opt/docker/zereginapp/nginx/html`):
   * `--delete`: elimina en destino cualquier archivo antiguo que ya no exista en la nueva compilación.
   * `-avr`: copia de forma recursiva manteniendo permisos y mostrando el detalle de los archivos actualizados.

---

## Revisión de logs

Si la aplicación no carga, devuelve un error `502/504` o algo falla en la API, puedes consultar los logs desde `/opt/docker/zereginapp/`.

### Logs de contenedores Docker

```bash
# Ver las últimas 100 líneas de todos los servicios en tiempo real
docker compose logs -f --tail=100

# Ver logs de un contenedor específico (traefik, nginx, nginx-php, php, mysql)
docker compose logs -f traefik
docker compose logs -f php
docker compose logs -f nginx-php
```

* **Problemas de HTTPS / certificados / enrutamiento:** revisar `traefik`.
* **Errores al cargar la web de Angular:** revisar `nginx`.
* **Errores en endpoints `/api` (500, 502):** revisar `nginx-php` y `php`.
* **Errores de conexión a base de datos:** revisar `mysql` y comprobar que las variables del archivo `.env` coinciden.

### Logs del despliegue automático (Cron)
Para comprobar si el cron se está ejecutando correctamente o revisar la última salida del script:

```bash
# Ver las tareas programadas en cron
crontab -l

# Consultar ejecuciones recientes del servicio cron en el sistema
grep CRON /var/log/syslog | tail -n 20
```