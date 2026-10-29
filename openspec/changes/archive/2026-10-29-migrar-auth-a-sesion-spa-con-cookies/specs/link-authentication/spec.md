## RENAMED Requirements

- FROM: `### Requirement: Canje del link por un token de acceso`
- TO: `### Requirement: Canje del link e inicio de sesión`

## MODIFIED Requirements

### Requirement: Canje del link e inicio de sesión
El sistema SHALL exponer `POST /api/auth/link/verify` que reciba el `token` del link y, si es válido, inicie una sesión por cookie y responda con código 200 y los datos básicos del usuario. El sistema MUST NOT emitir ningún token de acceso.

#### Scenario: Token válido
- **WHEN** se envía `POST /api/auth/link/verify` con un token vigente y no usado
- **THEN** la respuesta tiene código 200
- **AND** el cuerpo incluye los datos del usuario (sin la clave) y no incluye ningún token
- **AND** la respuesta establece la cookie de sesión
- **AND** el registro del link se elimina de la base de datos

#### Scenario: Token ya usado
- **WHEN** se envía `POST /api/auth/link/verify` con un token que ya fue canjeado
- **THEN** la respuesta tiene código 422 con el mismo mensaje de error que para un token inexistente
- **AND** no se inicia ninguna sesión

#### Scenario: Token vencido
- **WHEN** se envía `POST /api/auth/link/verify` con un token cuya vigencia de 15 minutos ya terminó
- **THEN** la respuesta tiene código 422
- **AND** no se inicia ninguna sesión

#### Scenario: Token inexistente
- **WHEN** se envía `POST /api/auth/link/verify` con un token que no corresponde a ningún link emitido
- **THEN** la respuesta tiene código 422 con el mismo mensaje de error que para un token vencido o usado
- **AND** no se inicia ninguna sesión

#### Scenario: Token faltante
- **WHEN** se envía `POST /api/auth/link/verify` sin `token`
- **THEN** la respuesta tiene código 422 con el error de validación del campo
