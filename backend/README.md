# Agenda de Contactos - Backend

El backend del sistema Agenda de Contactos está desarrollado con PHP y MySQL. Proporciona una API REST para gestionar usuarios y contactos, permitiendo la comunicación con el frontend desarrollado en Vue 3.

## Tecnologías utilizadas

- PHP 8.3
- MySQL
- PDO para la conexión a la base de datos
- API REST
- JSON para el intercambio de información

## Funcionalidades principales

- Registro e inicio de sesión de usuarios.
- Autenticación mediante tokens.
- Consulta y actualización del perfil.
- Cierre de sesión e invalidación del token.
- Registro, consulta, edición y eliminación de contactos.
- Carga de fotografías de usuarios y contactos.
- Protección de datos mediante consultas preparadas.

## Seguridad

La API utiliza contraseñas protegidas mediante hash, tokens de autenticación con tiempo de expiración y consultas preparadas con PDO. También verifica que cada usuario solamente pueda consultar y administrar sus propios contactos.

## Organización

El backend se organiza en los siguientes directorios:

- `api/auth/`: operaciones de autenticación y perfil.
- `api/contactos/`: operaciones CRUD de contactos.
- `api/config/`: configuración de conexión y CORS.
- `api/uploads/`: almacenamiento de fotografías.

## Publicación

El backend se encuentra desplegado en Railway y proporciona los servicios que consume el frontend mediante solicitudes HTTP.
