# SIGMAEC - Sistema de Denuncias Ambientales

Aplicación web para el registro, gestión y seguimiento de denuncias ambientales, con módulos administrativos, API REST y generación de reportes.

## Tecnologías

- PHP (arquitectura MVC)
- Composer
- MySQL/MariaDB (script SQL incluido)
- API REST con autenticación JWT
- Librerías principales:
  - `dompdf/dompdf`
  - `catfan/medoo`
  - `phpmailer/phpmailer`
  - `phpoffice/phpspreadsheet`

## Estructura principal

- `controllers/`: lógica de negocio
- `models/`: acceso a datos
- `views/`: interfaz web
- `api/`: API REST (`v1`)
- `utils/`: helpers y utilidades
- `config/`: configuración de correo y parámetros
- `public/`: recursos estáticos (CSS, JS, imágenes)
- `basededatosdenunciasambientales.sql`: estructura/base de datos

## Requisitos

- PHP 8.1 o superior
- Composer 2.x
- MySQL o MariaDB
- Servidor web local (Apache/Nginx o entorno equivalente)

## Instalación rápida

1. Clona el repositorio:

   ```bash
   git clone https://github.com/mrmurder96/DenunciasAmbientalesPHP.git
   cd DenunciasAmbientalesPHP
   ```

2. Instala dependencias:

   ```bash
   composer install
   ```

3. Crea la base de datos e importa el script:

   - Archivo: `basededatosdenunciasambientales.sql`

4. Configura credenciales y parámetros según tu entorno en:

   - `utils/db.php`
   - `api/config.php`
   - `config/email.php`

5. Levanta el proyecto en tu servidor local y abre la ruta principal de la aplicación.

## API

- Base URL de referencia local: `http://localhost:8080/Integrador/api/v1`
- Autenticación: JWT Bearer Token
- Documentación completa: `api/API_DOCUMENTATION.md`

Endpoints destacados:

- `POST /auth/login`
- `POST /public/denuncia`
- `GET /denuncias`
- `GET /denuncias/{id}`
- `POST /denuncias/seguimiento`
- `POST /denuncias/evidencias`

## Notas de repositorio

- Se excluye del versionado el archivo pesado `public/IMG/background-video.mp4` para cumplir límites de GitHub.
- Se mantienen en el repositorio los paquetes de `vendor/` tal como está actualmente el proyecto.

## Estado

Proyecto académico/funcional en evolución. Se recomienda usar ramas para nuevas funcionalidades y pruebas.
