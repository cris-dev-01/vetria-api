# session-authentication Specification

## Purpose

Define la sesión de autenticación por cookies (modo SPA de Sanctum) que usa el frontend: obtención de la cookie CSRF, protección CSRF, usuario autenticado actual, cierre de sesión y rechazo de rutas protegidas sin sesión.

## Requirements

### Requirement: Cookie CSRF previa a la autenticación
El sistema SHALL exponer `GET /sanctum/csrf-cookie`, que responda con código 204 y establezca la cookie `XSRF-TOKEN` que el frontend debe reenviar en el header `X-XSRF-TOKEN` de sus peticiones mutantes.

#### Scenario: El frontend solicita la cookie CSRF
- **WHEN** el frontend envía `GET /sanctum/csrf-cookie`
- **THEN** la respuesta tiene código 204
- **AND** la respuesta establece la cookie `XSRF-TOKEN`

### Requirement: Protección CSRF de las peticiones del frontend
El sistema SHALL tratar como sesión con estado las peticiones cuyo origen pertenezca a los dominios del frontend configurados, y MUST rechazar con código 419 las peticiones mutantes (`POST`, `PUT`, `PATCH`, `DELETE`) de esos orígenes que no incluyan un token CSRF válido.

#### Scenario: Petición mutante sin token CSRF
- **WHEN** se envía `POST /api/login` desde un origen del frontend sin el header `X-XSRF-TOKEN` válido
- **THEN** la respuesta tiene código 419
- **AND** no se evalúan las credenciales

#### Scenario: Petición mutante con token CSRF válido
- **WHEN** se envía `POST /api/login` desde un origen del frontend con la cookie `XSRF-TOKEN` obtenida previamente y su valor en `X-XSRF-TOKEN`
- **THEN** la petición se procesa con normalidad

### Requirement: Inicio de sesión solo desde orígenes del frontend
El sistema SHALL iniciar sesión únicamente para peticiones originadas en los dominios del frontend configurados. Una petición de inicio de sesión (`POST /api/login` o `POST /api/auth/link/verify`) desde otro origen MUST responder con código 403, sin evaluar credenciales ni consumir el link.

#### Scenario: Login desde un origen no configurado
- **WHEN** se envía `POST /api/login` sin `Origin`/`Referer` de un dominio del frontend configurado
- **THEN** la respuesta tiene código 403
- **AND** no se evalúan las credenciales ni se inicia sesión

#### Scenario: Canje de link desde un origen no configurado
- **WHEN** se envía `POST /api/auth/link/verify` con un token vigente sin `Origin`/`Referer` de un dominio del frontend configurado
- **THEN** la respuesta tiene código 403
- **AND** el link no se consume y sigue siendo válido desde el frontend

### Requirement: Cookie de sesión no accesible desde JavaScript
La cookie de sesión emitida por el sistema SHALL ser `HttpOnly`, y el sistema MUST regenerar el identificador de sesión al iniciar sesión para impedir la fijación de sesión.

#### Scenario: Atributos de la cookie de sesión
- **WHEN** un usuario inicia sesión correctamente
- **THEN** la respuesta establece una cookie de sesión marcada `HttpOnly`

#### Scenario: Identificador de sesión nuevo al iniciar sesión
- **WHEN** un usuario inicia sesión con una sesión previa abierta
- **THEN** el identificador de sesión posterior al inicio de sesión es distinto del anterior

### Requirement: Usuario autenticado actual
El sistema SHALL exponer `GET /api/user`, que responda con código 200 y los datos básicos del usuario de la sesión actual (sin la clave ni campos ocultos).

#### Scenario: Sesión activa
- **WHEN** un usuario con sesión activa envía `GET /api/user`
- **THEN** la respuesta tiene código 200
- **AND** el cuerpo incluye `id`, `name`, `last_name`, `email`, `email_verified_at` y `last_logged_in_at`, sin la clave

#### Scenario: Sin sesión
- **WHEN** se envía `GET /api/user` sin una sesión activa
- **THEN** la respuesta tiene código 401 en formato JSON

### Requirement: Rutas protegidas exigen sesión
El sistema MUST responder con código 401 en formato JSON a las peticiones a rutas protegidas que no tengan una sesión autenticada.

#### Scenario: Ruta protegida sin cookie de sesión
- **WHEN** se envía una petición a una ruta protegida sin cookie de sesión
- **THEN** la respuesta tiene código 401 en formato JSON

#### Scenario: Sesión cerrada
- **WHEN** se envía una petición a una ruta protegida con la cookie de una sesión que ya fue cerrada
- **THEN** la respuesta tiene código 401

### Requirement: Cierre de sesión
El sistema SHALL exponer `POST /api/logout`, protegido, que cierre la sesión del usuario, invalide la sesión actual y regenere el token CSRF, y responda con código 204.

#### Scenario: Logout con sesión activa
- **WHEN** un usuario con sesión activa envía `POST /api/logout`
- **THEN** la respuesta tiene código 204
- **AND** una petición posterior a `GET /api/user` con la misma cookie responde 401

#### Scenario: Logout sin sesión
- **WHEN** se envía `POST /api/logout` sin una sesión activa
- **THEN** la respuesta tiene código 401

### Requirement: CORS con credenciales solo para el frontend configurado
El sistema SHALL aceptar peticiones con credenciales (cookies) únicamente desde los orígenes del frontend configurados explícitamente, y MUST NOT usar un origen comodín.

#### Scenario: Origen del frontend configurado
- **WHEN** una petición llega con el header `Origin` de un origen permitido
- **THEN** la respuesta incluye `Access-Control-Allow-Origin` con ese origen y `Access-Control-Allow-Credentials: true`

#### Scenario: Origen no configurado
- **WHEN** una petición llega con un `Origin` que no está en la lista permitida
- **THEN** la respuesta no permite ese origen: `Access-Control-Allow-Origin` no es ese origen ni un comodín
