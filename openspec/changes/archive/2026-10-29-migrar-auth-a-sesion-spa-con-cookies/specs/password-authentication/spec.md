## MODIFIED Requirements

### Requirement: Login con correo y clave
El sistema SHALL exponer `POST /api/login` que reciba `email` y `password` y, si las credenciales son válidas, inicie una sesión por cookie y responda con código 200 y los datos básicos del usuario. El sistema MUST NOT emitir ningún token de acceso.

#### Scenario: Credenciales válidas
- **WHEN** se envía `POST /api/login` con el correo y la clave correctos de un usuario existente
- **THEN** la respuesta tiene código 200
- **AND** el cuerpo incluye los datos del usuario (sin la clave) y no incluye ningún token
- **AND** la respuesta establece la cookie de sesión
- **AND** esa sesión permite acceder a rutas protegidas

#### Scenario: Clave incorrecta
- **WHEN** se envía `POST /api/login` con un correo existente y una clave incorrecta
- **THEN** la respuesta tiene código 422
- **AND** no se inicia ninguna sesión

#### Scenario: Correo inexistente
- **WHEN** se envía `POST /api/login` con un correo que no pertenece a ningún usuario
- **THEN** la respuesta tiene código 422 con el mismo mensaje de error que para una clave incorrecta
- **AND** no se inicia ninguna sesión
