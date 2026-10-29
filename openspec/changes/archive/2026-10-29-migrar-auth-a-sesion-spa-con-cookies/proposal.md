## Why

La autenticación actual emite tokens Bearer de Sanctum que el frontend debe guardar en `localStorage`, expuestos a robo por XSS, y no existe forma de cerrar sesión (el token sigue vigente en el servidor y no expira). El frontend (`vetria-front`) es una SPA propia del mismo sitio, para la que Sanctum ofrece el modo SPA con cookies de sesión `HttpOnly`, más seguro y con cierre de sesión real. Además, mientras la API tuvo `statefulApi()` activo sin que el flujo lo soportara, los POST del frontend fallaban con 419; hoy se desactivó de forma provisoria y esta migración lo resuelve de fondo.

## What Changes

- Reactivar `$middleware->statefulApi()` en `bootstrap/app.php`: las peticiones del frontend (dominios en `SANCTUM_STATEFUL_DOMAINS`) pasan a usar sesión y a exigir CSRF.
- `POST /api/login` inicia sesión con el guard `web` (regenerando el id de sesión) y responde 200 con los datos del usuario, **sin token**. Se mantienen la validación, el límite de intentos (`throttle:login`) y el mismo error ante credenciales inválidas.
- `POST /api/auth/link/verify` canjea el link de un solo uso e inicia sesión por cookie, **sin token**. `POST /api/auth/link` no cambia.
- Nuevo `POST /api/logout` (protegido): cierra la sesión, invalida la sesión y regenera el token CSRF.
- `GET /api/user` sigue devolviendo el usuario autenticado, ahora por cookie de sesión; sin sesión responde 401.
- Reemplazar `AuthTokenResource` por un API Resource de usuario, y `IssueAuthTokenAction` por una acción que registra `last_logged_in_at` e inicia la sesión.
- Configuración: `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS` (incluye `localhost:3000` en desarrollo), CORS con `supports_credentials=true` y `CORS_ALLOWED_ORIGINS` explícito (sin comodín), y revisión de `SESSION_SAME_SITE` / `SESSION_SECURE_COOKIE` por entorno.
- Tests PHPUnit: login y canje por sesión, logout, rutas protegidas sin sesión → 401, throttle; reemplazar `TokenAuthenticationModeTest` por uno que exija `statefulApi` activo.
- **BREAKING**: `POST /api/login` y `POST /api/auth/link/verify` dejan de devolver `{ data: { token, user } }`; ahora devuelven solo el usuario y fijan la cookie de sesión. Los clientes con Bearer dejan de autenticarse (no hay tokens en producción que migrar). El frontend debe llamar a `GET /sanctum/csrf-cookie` antes de autenticarse.
- La tabla `personal_access_tokens`, el trait `HasApiTokens` y el modelo `PersonalAccessToken` se conservan sin cambios, aunque dejan de usarse para autenticar.

## Capabilities

### New Capabilities
- `session-authentication`: sesión SPA con cookies de Sanctum: obtención de la cookie CSRF, protección CSRF de las peticiones del frontend, cierre de sesión, usuario autenticado actual y rechazo (401) de rutas protegidas sin sesión.

### Modified Capabilities
- `password-authentication`: el login con correo y clave inicia una sesión por cookie y responde con el usuario, sin emitir token de acceso.
- `link-authentication`: el canje del link inicia una sesión por cookie y responde con el usuario, sin emitir token de acceso.

## Impact

- **Código API**: `bootstrap/app.php`, `routes/api.php`, `app/Actions/Auth/*` (`LoginAction`, `VerifyLinkAction`, `IssueAuthTokenAction` → acción de inicio de sesión, nueva acción de logout), `app/Http/Controllers/Auth/*` (nuevo `LogoutController`), `app/Http/Resources/Auth/*`, `config/sanctum.php`, `config/cors.php`, `config/session.php`, `.env.example`.
- **Tests**: `tests/Feature/Auth/*` (se adaptan al login por sesión) y reemplazo de `TokenAuthenticationModeTest`.
- **Specs**: delta sobre `password-authentication` y `link-authentication`; nueva `session-authentication`.
- **Frontend (fuera de alcance de este cambio)**: `vetria-front` deberá pedir `/sanctum/csrf-cookie`, enviar `credentials: 'include'` y `X-XSRF-TOKEN`, dejar de guardar el token y de desempaquetar `data`, y proteger rutas consultando `/api/user`. Se hará en ese repo después de aplicar este cambio.
- **Operación**: el frontend y la API deben compartir sitio (mismo dominio base, p. ej. `app.vetria.test` y `api.vetria.test`; en desarrollo, `localhost` con puertos distintos). Las cookies de sesión y la tabla `sessions` (driver `database`) pasan a ser parte del flujo de autenticación.
