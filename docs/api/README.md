# Contrato de la API

El contrato está en [`openapi.yaml`](openapi.yaml), en formato OpenAPI 3.1. Describe cada endpoint: su ruta, qué recibe, qué devuelve y qué errores puede dar.


## Cómo verlo

- **En VS Code:** instala la extensión "OpenAPI (Swagger) Editor", de 42Crunch. Abre `openapi.yaml` y pulsa el icono de vista previa.
- **En el navegador, sin instalar nada:** abre [editor.swagger.io](https://editor.swagger.io) y pega el contenido del archivo.
- **Como página HTML navegable:** genérala fuera del repositorio y ábrela en el navegador.

  ```bash
  npx @redocly/cli build-docs docs/api/openapi.yaml --output ../zereginapp-api.html
  ```

## Comprobar que el contrato es válido

Antes de subir un cambio:

```bash
npx @redocly/cli lint docs/api/openapi.yaml
```

Tiene que terminar sin errores ni avisos. Las reglas del linter están en `redocly.yaml`, en la raíz del repositorio, y las excepciones justificadas en `.redocly.lint-ignore.yaml` (por ejemplo, `/sanctum/csrf-cookie` no tiene respuesta 4xx porque siempre responde 204).

Un error de formato en el YAML hace que ninguna de las herramientas anteriores funcione.

Cada operación tiene un `operationId` en castellano y camelCase (`inscribirseEnTarea`, `listarHistorial`…). Si se generan los servicios de TypeScript a partir del contrato, son los nombres de los métodos, así que no se cambian sin avisar al frontend.

## Desarrollar el frontend sin backend

Mientras no existan los endpoints reales, el frontend puede trabajar con un servidor simulado que responde según el contrato:

```bash
npx @stoplight/prism-cli mock docs/api/openapi.yaml
```

El servidor se levanta en `http://localhost:4010` y devuelve datos de ejemplo generados a partir del contrato.

Prism comprueba la seguridad declarada en el contrato: sin la cookie de sesión `zereginapp-session`, responde 401 a todo lo que requiere sesión. Como con el simulador no hay un inicio de sesión real, el proxy de `ng serve` añade una cookie fija a cada petición:

```json
{
  "/api": {
    "target": "http://localhost:4010",
    "headers": { "Cookie": "zereginapp-session=simulada" }
  },
  "/sanctum": {
    "target": "http://localhost:4010"
  }
}
```

Guárdalo como `frontend/proxy.prism.json` y arranca Angular con `npx ng serve --proxy-config proxy.prism.json`. Prism no comprueba el valor de la cookie, solo que exista.
