## Context

Ver `proposal.md` (Why) para la motivación. Estado actual:

- Las acciones `LoginAction` y `VerifyLinkAction` devuelven `['user' => User, 'token' => string]`; el token lo emite `IssueAuthTokenAction` (`createToken('auth')`) y `AuthTokenResource` lo serializa como `{ data: { token, user } }`.
- `bootstrap/app.php` tiene `statefulApi()` retirado de forma provisoria (con un comentario). Con él activo y `localhost:3000` en `SANCTUM_STATEFUL_DOMAINS`, los POST del front fallaban con 419.
- `config/session.php` usa `SESSION_DRIVER=database`; la tabla `sessions` ya existe y su `user_id` es UUID. `config/cors.php` ya tiene `supports_credentials=true`, cubre `api/*` y `sanctum/csrf-cookie`, y toma los orígenes de `CORS_ALLOWED_ORIGINS`/`FRONTEND_URL`.
- `config/auth.php` define solo el guard `web` (session). `config/sanctum.php` usa `guard => ['web']`, así que `auth:sanctum` ya autentica por sesión cuando la petición es stateful.
- Los límites de intentos (`login`, `auth-link`, `auth-link-verify`) viven en `AppServiceProvider` y no cambian.
- El front (repo `vetria-front`) queda fuera de este cambio.

## Goals / Non-Goals

**Goals:**
- Autenticación del frontend por cookie de sesión `HttpOnly` con protección CSRF, con logout real.
- Conservar el flujo `Route → FormRequest → DTO → Action → Controller → Resource` y el comportamiento observable de errores, límites de intentos y registro de `last_logged_in_at` / `email_verified_at`.

**Non-Goals:**
- Soporte de clientes no-navegador (móvil, integraciones): requerirían un endpoint de tokens aparte, no se diseña aquí.
- Expiración o revocación de tokens personales, recuperación de clave, 2FA, "recordarme".
- Cambios en el frontend.

## Decisions

### 1. Modo SPA de Sanctum mediante `statefulApi()`
Se reactiva `$middleware->statefulApi()`. Para las peticiones cuyo `Origin`/`Referer` coincide con `sanctum.stateful`, Sanctum añade cookies cifradas, sesión y verificación CSRF al grupo `api`; el resto de peticiones no recibe sesión.
- *Alternativa:* sesión manual con middleware `web` en las rutas de auth. Se descarta: duplica lo que Sanctum ya resuelve y rompe la convención `auth:sanctum`.

### 2. Un único punto de inicio de sesión: `StartSessionAction`
`IssueAuthTokenAction` se reemplaza por `StartSessionAction::handle(User $user): void`, que fija `last_logged_in_at`, ejecuta `Auth::guard('web')->login($user)` y `$request->session()->regenerate()` (anti fijación de sesión). `LoginAction` y `VerifyLinkAction` pasan a devolver el `User` y llaman a esta acción en el mismo punto donde antes emitían el token (dentro de la transacción en el canje del link).
- *Alternativa:* hacer el login en el controller. Se descarta: rompe el reparto de responsabilidades del proyecto (la lógica va en Actions).

### 3. Rechazo previo (403) de peticiones sin sesión disponible
Si la petición no viene de un dominio stateful, no tiene sesión y `$request->session()` fallaría con un 500, además de que en el canje el link ya estaría consumido. Por eso `LoginRequest::authorize()` y `VerifyLinkRequest::authorize()` devuelven `$this->hasSession()`; `false` produce un 403 antes de evaluar credenciales o consumir el link.
- *Alternativa:* comprobar dentro de `StartSessionAction`. Se descarta: para entonces las credenciales ya se evaluaron (filtra su validez desde orígenes no autorizados) y el link ya se eliminó.

### 4. `UserResource` único, también para `GET /api/user`
`AuthTokenResource` se reemplaza por `App\Http\Resources\Auth\UserResource` (campos: `id`, `name`, `last_name`, `email`, `email_verified_at`, `last_logged_in_at`), usado por login, canje y `GET /api/user`. Con el envoltorio `data` nativo de `JsonResource`, `/api/user` pasa de devolver el modelo directo a `{ data: {...} }`, de modo que el front tiene una sola forma de "usuario" (y el desempaquetado de `data` que ya hace para login se aplica también a `me()`).
- *Alternativa:* dejar `/user` como está (`$request->user()` crudo). Se descarta: dos formas distintas del mismo recurso y exposición de cualquier atributo no oculto que se agregue al modelo.

### 5. Logout: `POST /api/logout`, 204
`LogoutAction` ejecuta `Auth::guard('web')->logout()`, `session()->invalidate()` y `session()->regenerateToken()`; `LogoutController` responde `204`. La ruta usa `auth:sanctum`, por lo que sin sesión devuelve 401. No usa `DELETE`/`GET` para ser consistente con la protección CSRF de métodos mutantes.

### 6. Configuración por entorno
- **CORS:** sin cambios de estructura; `CORS_ALLOWED_ORIGINS` explícito en cada entorno (nunca `*`, que además es inválido con credenciales). `supports_credentials` se queda en `true`.
- **Stateful:** `SANCTUM_STATEFUL_DOMAINS` lista exacta de `host[:puerto]` del front (dev: `localhost:3000`). Se documenta en `.env.example`.
- **Cookie:** en desarrollo, `localhost:3000` y `localhost:8000` son del mismo *site* (el puerto no cuenta), por lo que `SameSite=Lax` basta y `SESSION_DOMAIN` queda vacío. En producción, `SESSION_DOMAIN` = dominio base compartido (p. ej. `.vetria.test` en el `.env.example` actual), `SESSION_SECURE_COOKIE=true` y `SESSION_SAME_SITE=lax`.
- *Alternativa:* `SameSite=None`. Se descarta: solo se necesita con front y API en sitios distintos, que esta arquitectura no contempla.

### 7. Los tokens personales se conservan
Se mantienen la tabla `personal_access_tokens`, `HasApiTokens` y `PersonalAccessToken` (con `HasUuids`) sin cambios. No tiene costo, y deja abierta una futura vía de tokens para clientes no-navegador. Dejan de emitirse por los endpoints de auth.

### 8. Estrategia de tests
Las peticiones de tests deben simular el origen del front (header `Origin: http://localhost:3000` y `sanctum.stateful` con ese host) para que reciban sesión. Se usa un helper compartido en `tests/Concerns` para añadir ese origen; en este proyecto el CSRF sí se verifica durante los tests, así que el helper lo omite por defecto y los tests de CSRF lo activan. Los tests existentes (`PasswordLoginTest`, `LinkAuthenticationTest`, `tests/Unit/AuthDataTest.php`) se adaptan: ya no comprueban `data.token`, sino el usuario autenticado en el guard `web` (`assertAuthenticatedAs`). `TokenAuthenticationModeTest` se reemplaza por una prueba que exige `EnsureFrontendRequestsAreStateful` en el grupo `api`.

## Risks / Trade-offs

- [CSRF pasa a ser una superficie real] → Cookie `SameSite=Lax` + verificación CSRF de Sanctum en peticiones mutantes de orígenes stateful; el front debe llamar a `/sanctum/csrf-cookie`.
- [Clientes no-navegador (Postman, scripts, apps móviles) ya no pueden iniciar sesión: reciben 403] → Aceptado como non-goal; para pruebas manuales se envía `Origin` del front. Si aparece la necesidad, se agrega un endpoint de tokens aparte.
- [419 al caducar el token CSRF o la sesión] → El front reintenta una vez tras volver a pedir `/sanctum/csrf-cookie`; la respuesta 419 es un contrato documentado en el spec.
- [Crecimiento de la tabla `sessions`] → El driver `database` ya incluye limpieza probabilística (`lottery`); se revisa `SESSION_LIFETIME` (120 min) como límite razonable.
- [Los tests no conservan cookies entre peticiones, por lo que un token CSRF no sobrevive a más de una] → El helper de tests omite la verificación CSRF por defecto y `CsrfProtectionTest` la activa para comprobar el 419 con token ausente, incorrecto y válido.
- [`SESSION_DOMAIN`/HTTPS mal configurados en producción dejan al usuario sin sesión] → Valores explícitos por entorno en `.env.example` y verificación manual del flujo completo.

## Migration Plan

1. Aplicar el cambio en la API y desplegar junto con el cambio equivalente del front (no hay periodo de convivencia: los endpoints cambian de contrato).
2. Configurar variables en cada entorno: `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE`.
3. No hay tokens vigentes en producción que migrar; los usuarios deberán iniciar sesión nuevamente.
4. Rollback: revertir el cambio de API y del front a la vez (el commit anterior restaura el modo token).

## Open Questions

- Si `SESSION_LIFETIME` (120 min) es adecuado para el uso real de la clínica o conviene una sesión más larga; ajustable por configuración sin cambiar specs.
