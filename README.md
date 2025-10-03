# LibreriAPP

API REST para gestión de libros desarrollada con PHP nativo, siguiendo principios SOLID y arquitectura en capas (DDD).

## Requisitos

- Docker y Docker Compose
- Git

## Instalación y Ejecución

### Con Docker (recomendado)

```bash
# Clonar el repositorio
git clone <repository-url>
cd PRUEBA_TECNICA

# Levantar contenedores
docker-compose up -d --build

# Esperar 30 segundos para que MySQL inicialice

# Verificar instalación
curl http://localhost:8000/api/health
```

La aplicación estará disponible en:
- **API**: http://localhost:8000
- **PHPMyAdmin**: http://localhost:8081 (usuario: `root`, password: `secret`)

### Sin Docker

```bash
# Instalar dependencias
composer install

# Crear base de datos
mysql -u root -p -e "CREATE DATABASE bookmanager"
mysql -u root -p bookmanager < docker/init.sql

# Configurar variables de entorno
cp .env.example .env
# Editar .env con tus credenciales

# Crear directorios necesarios
mkdir -p logs cache

# Iniciar servidor
php -S localhost:8080 -t public/
```

## Ejecutar Tests

```bash
# Ejecutar tests
docker exec bookmanager_app composer test

# Con cobertura
docker exec bookmanager_app composer test-coverage
```

### Resultados de Tests

Los tests se ejecutan correctamente con los siguientes resultados:
- **97 tests** ejecutados
- **250 aserciones** verificadas
- **100% exitosos**
- Tiempo de ejecución: ~2.6 segundos

Los tests incluyen:
- Tests unitarios de casos de uso (Create, Update, Delete, Get, List, Search)
- Tests unitarios de servicios (AuthService)
- Tests unitarios de entidades (Book, User)
- Tests unitarios de middleware (CsrfMiddleware)
- Tests unitarios de factories (BookFactory)
- Tests de integración de repositorios (BookRepository)

## Uso de la API

### Autenticación

```bash
# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'

# Respuesta incluye el token JWT
```

### Operaciones CRUD

```bash
# Listar libros
curl http://localhost:8000/api/books

# Obtener libro por ID
curl http://localhost:8000/api/books/1

# Obtener token CSRF (necesario para operaciones POST/PUT/DELETE)
curl http://localhost:8000/api/csrf-token

# Crear libro (requiere autenticación + CSRF)
curl -X POST http://localhost:8000/api/books \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {TOKEN}" \
  -H "X-CSRF-Token: {CSRF_TOKEN}" \
  -d '{
    "title": "1984",
    "author": "George Orwell",
    "isbn": "9780451524935",
    "publication_year": 1949
  }'

# Actualizar libro
curl -X PUT http://localhost:8000/api/books/1 \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {TOKEN}" \
  -H "X-CSRF-Token: {CSRF_TOKEN}" \
  -d '{"title": "1984 - Updated"}'

# Eliminar libro
curl -X DELETE http://localhost:8000/api/books/1 \
  -H "Authorization: Bearer {TOKEN}" \
  -H "X-CSRF-Token: {CSRF_TOKEN}"

# Buscar libros
curl "http://localhost:8000/api/books/search?q=orwell"
```

### Autocompletar con API Externa

```bash
# Buscar libro en Open Library por ISBN
curl -X POST http://localhost:8000/api/books/autocomplete \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {TOKEN}" \
  -d '{"isbn": "9780451524935"}'
```

## Documentación de la API

### Endpoints Principales

| Método | Endpoint | Descripción | Auth | CSRF |
|--------|----------|-------------|------|------|
| POST | `/api/auth/login` | Login y obtención de token JWT | No | No |
| POST | `/api/auth/register` | Registro de nuevo usuario | No | Sí |
| GET | `/api/csrf-token` | Obtener token CSRF | No | No |
| GET | `/api/books` | Listar todos los libros | No | No |
| GET | `/api/books/{id}` | Obtener libro por ID | No | No |
| POST | `/api/books` | Crear nuevo libro | Sí | Sí |
| PUT | `/api/books/{id}` | Actualizar libro | Sí | Sí |
| DELETE | `/api/books/{id}` | Eliminar libro | Sí | Sí |
| GET | `/api/books/search?q={query}` | Buscar libros por título/autor | No | No |
| POST | `/api/books/autocomplete` | Obtener datos de Open Library API | Sí | Sí |
| POST | `/api/upload/cover` | Subir imagen de portada | Sí | Sí |

### Formato de Respuestas

**Éxito:**
```json
{
  "success": true,
  "data": {...}
}
```

**Error:**
```json
{
  "success": false,
  "error": "Mensaje de error"
}
```

### Códigos HTTP
- `200` - Éxito
- `201` - Creado
- `400` - Error de validación
- `401` - No autenticado
- `403` - Token CSRF inválido o prohibido
- `404` - No encontrado
- `429` - Rate limit excedido
- `500` - Error interno del servidor

## Arquitectura

```
/src
  /Domain              # Entidades y lógica de negocio
  /Infrastructure      # BD, APIs externas, caché, logs
  /Application         # Casos de uso, controladores, middleware
/tests                 # Tests unitarios e integración
/config                # Configuración y DI container
/public                # Punto de entrada (index.php)
/docker                # Dockerfile e init.sql
```

### Principios y Patrones Implementados

**SOLID:**
- Single Responsibility Principle
- Open/Closed Principle
- Liskov Substitution Principle
- Interface Segregation Principle
- Dependency Inversion Principle

**Patrones de Diseño:**
- Repository Pattern (acceso a datos)
- Factory Pattern (creación de entidades)
- Singleton Pattern (conexión DB)
- Dependency Injection (todo el sistema)

**Arquitectura:**
- Domain-Driven Design (DDD)
- CQRS (separación Commands/Queries)
- Arquitectura en capas

## Características Implementadas

### Funcionales
- CRUD completo de libros
- Búsqueda por título y autor con FULLTEXT
- Integración con Open Library API
- Sistema de autenticación JWT
- Internacionalización (ES/EN)
- Interfaz web responsive

### Técnicas
- PHP nativo (sin frameworks)
- Tests unitarios e integración (PHPUnit) - 97 tests, 250 assertions
- MySQL con índices optimizados
- Cache de respuestas API externa (JSON, no serialize)
- Logging de eventos y errores
- Rate limiting (100 req/hora por IP)
- Docker y Docker Compose
- Manejo robusto de errores
- Validación de inputs con sanitización

### Seguridad
- Autenticación JWT con refresh automático
- Protección contra SQL Injection (prepared statements)
- Protección contra XSS (sanitización de todos los inputs)
- Protección CSRF (tokens en todos los endpoints de escritura)
- Protección contra Object Injection (JSON en lugar de serialize)
- Passwords hasheados con bcrypt (cost 12)
- Rate limiting por IP
- Validación de tipos de archivos en uploads
- CORS restringido a orígenes específicos

## Configuración

Las variables de entorno están en `.env.example`. Copia y ajusta según necesites:

```bash
# Database
DB_HOST=mysql
DB_PORT=3306
DB_NAME=bookmanager
DB_USER=root
DB_PASSWORD=secret

# Application
APP_ENV=development
APP_DEBUG=true
APP_URL=http://localhost:8000

# JWT
JWT_SECRET=change-me-to-a-secure-random-string-min-32-chars
JWT_EXPIRATION=3600

# Open Library API
OPEN_LIBRARY_API_URL=https://openlibrary.org/api/books

# Cache
CACHE_ENABLED=true
CACHE_TTL=3600

# Logging
LOG_LEVEL=debug
LOG_PATH=/var/www/html/logs

# Rate Limiting
RATE_LIMIT_ENABLED=true
RATE_LIMIT_MAX_REQUESTS=100
RATE_LIMIT_WINDOW=3600
```

## Usuario por Defecto

- Username: `admin`
- Password: `admin123`

**Importante:** Cambiar credenciales en producción.

## Comandos Útiles

```bash
# Ver logs de la aplicación
docker exec -it bookmanager_app tail -f logs/app-$(date +%Y-%m-%d).log

# Acceder al contenedor
docker exec -it bookmanager_app bash

# Ver logs de MySQL
docker-compose logs mysql

# Reiniciar servicios
docker-compose restart

# Detener todo
docker-compose down

# Detener y eliminar volúmenes
docker-compose down -v
```

## Estructura del Proyecto

```
.
├── config/                 # Configuración y DI
├── docker/                 # Docker files
├── logs/                   # Logs de aplicación
├── cache/                  # Cache de API externa
├── public/                 # Entrada pública
│   └── index.php          # API entry point
├── src/
│   ├── Application/       # Casos de uso, controladores
│   ├── Domain/            # Entidades y lógica de negocio
│   └── Infrastructure/    # Implementaciones técnicas
├── tests/                 # Tests PHPUnit
├── .env.example           # Variables de entorno
├── composer.json          # Dependencias PHP
├── docker-compose.yml     # Orquestación Docker
└── phpunit.xml           # Configuración PHPUnit
```

## Troubleshooting

**Error: "Connection refused"**
- Verifica que Docker esté ejecutándose
- Espera 30 segundos después de `docker-compose up`

**Error: "Authentication failed"**
- Verifica que el token JWT sea válido
- Los tokens expiran en 1 hora

**Tests fallan**
- Asegúrate de que MySQL esté inicializado
- Verifica logs: `docker-compose logs mysql`

**No se conecta a Open Library API**
- Verifica conexión a internet
- Revisa logs: `logs/app-{date}.log`
