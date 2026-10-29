## 1. Configuración del modo SPA

- [x] 1.1 Reactivar `$middleware->statefulApi()` en `bootstrap/app.php` (reemplazar el comentario provisorio) y verificar con `php artisan route:list` / `Router::getMiddlewareGroups()` que el grupo `api` incluye `EnsureFrontendRequestsAreStateful`
- [x] 1.2 Documentar en `.env.example` `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE` y `SESSION_SAME_SITE` con valores de desarrollo (`localhost:3000`, dominio vacío, `lax`) y notas de producción; verificar que `config/cors.php` mantiene `supports_credentials=true` y que `GET /sanctum/csrf-cookie` responde 204 con la cookie `XSRF-TOKEN` desde un `Origin` permitido

## 2. Inicio y cierre de sesión (Actions, Requests, Controllers, Resource)

- [x] 2.1 Reemplazar `IssueAuthTokenAction` por `StartSessionAction::handle(User $user): void` (fija `last_logged_in_at`, `Auth::guard('web')->login()` y `session()->regenerate()`); verificar con un test que tras ejecutarla el usuario queda autenticado en el guard `web` y el id de sesión cambia
- [x] 2.2 Adaptar `LoginAction` y `VerifyLinkAction` para devolver el `User` y llamar a `StartSessionAction` (en el canje, dentro de la transacción como antes); verificar que `declare(strict_types=1);` y los tipos de retorno se mantienen y que los tests de las acciones pasan
- [x] 2.3 Hacer que `LoginRequest::authorize()` y `VerifyLinkRequest::authorize()` devuelvan `$this->hasSession()`; verificar que un `POST /api/login` y un `POST /api/auth/link/verify` sin origen del frontend responden 403 y que el link no se consume
- [x] 2.4 Reemplazar `AuthTokenResource` por `App\Http\Resources\Auth\UserResource` y usarlo en `LoginController` y `LinkController::verify`; verificar que la respuesta es `{ data: { id, name, last_name, email, email_verified_at, last_logged_in_at } }` sin `token` ni `password`
- [x] 2.5 Crear `LogoutAction` y `LogoutController` (invokable) con `guard('web')->logout()`, `session()->invalidate()` y `session()->regenerateToken()`, respondiendo 204; verificar con un test que tras el logout el usuario queda como invitado
- [x] 2.6 Actualizar `routes/api.php`: agregar `POST /logout` con `auth:sanctum` y hacer que `GET /user` responda con `UserResource`; verificar que `php artisan route:list` muestra las rutas y los middlewares esperados

## 3. Tests PHPUnit (con `.env.testing`)

- [x] 3.1 Crear un helper de tests (trait en `tests/`) que fije `sanctum.stateful` en `localhost:3000` y envíe `Origin`/`Referer` de ese host; verificar que se usa en todos los tests de auth (el CSRF sí se verifica en tests: el helper lo omite por defecto y se activa con `fromFrontend(enforceCsrf: true)`)
- [x] 3.2 Adaptar `tests/Feature/Auth/PasswordLoginTest.php`: credenciales válidas → 200 con usuario, sin `data.token`, `assertAuthenticatedAs`; credenciales inválidas → 422 y `assertGuest`; se mantienen validación, `last_logged_in_at` y throttle (429); verificar que el archivo completo pasa
- [x] 3.3 Adaptar `tests/Feature/Auth/LinkAuthenticationTest.php`: el canje válido responde 200 con usuario y sesión iniciada, elimina el link, marca `email_verified_at`; los casos inválidos/usados/vencidos → 422 y `assertGuest`; origen no permitido → 403 sin consumir el link; verificar que el archivo completo pasa
- [x] 3.4 Reemplazar `IssueAuthTokenAction` en `tests/Unit/AuthDataTest.php` por una prueba de `StartSessionAction` (usuario autenticado en `web`); verificar que `vendor/bin/phpunit --filter AuthDataTest` pasa
- [x] 3.5 Crear `tests/Feature/Auth/SessionAuthenticationTest.php`: `GET /sanctum/csrf-cookie` → 204 con `XSRF-TOKEN`; `GET /api/user` con sesión → 200 con `UserResource` y sin sesión → 401 JSON; `POST /api/logout` con sesión → 204 y luego invitado, sin sesión → 401; cookie de sesión `HttpOnly`; id de sesión regenerado al iniciar sesión; CORS con credenciales para el origen permitido y sin reflejar uno no permitido; y `CsrfProtectionTest` con POST de login sin token CSRF, con token incorrecto (419) y con token válido (200)
- [x] 3.6 Reemplazar `tests/Feature/Auth/TokenAuthenticationModeTest.php` por una prueba que exija `EnsureFrontendRequestsAreStateful` en el grupo `api`; verificar que falla si se vuelve a quitar `statefulApi()`

## 4. Cierre y verificación

- [x] 4.1 Actualizar las secciones `## Purpose` de `openspec/specs/password-authentication/spec.md` y `openspec/specs/link-authentication/spec.md` para que no mencionen "token de acceso" (ahora sesión por cookie); verificar con `openspec validate --strict`
- [x] 4.2 Ejecutar `vendor/bin/pint` y la suite completa con `vendor/bin/phpunit`; verificar que ambos pasan sin errores
- [x] 4.3 Verificación manual del flujo con el front en `http://localhost:3000`: `/sanctum/csrf-cookie` → `POST /api/login` → `GET /api/user` → `POST /api/logout`, y comprobar que un POST sin `X-XSRF-TOKEN` responde 419 desde el navegador; anotar el resultado
