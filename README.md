# SIGMAEC - Sistema de Denuncias Ambientales

Aplicación web para el registro, gestión y seguimiento de denuncias ambientales, con módulos administrativos, API REST y generación de reportes.

## Resumen académico

- **Asignatura:** Programación Web 2
- **Periodo:** 4to semestre
- **Tipo de proyecto:** Integrador
- **Enfoque:** Digitalización del proceso de denuncias ambientales, trazabilidad y seguimiento de casos.

## Objetivo general

Desarrollar una plataforma web que permita registrar denuncias ambientales, gestionar su atención por parte de entidades responsables y mantener un historial de seguimiento con evidencias.

## Objetivos específicos

- Permitir registro público de denuncias con datos del denunciante y ubicación.
- Facilitar la gestión interna por roles (administrador y entidad encargada).
- Mantener trazabilidad mediante estados y seguimientos.
- Exponer funcionalidades clave mediante API REST con autenticación JWT.
- Generar reportes y exportaciones para análisis y control.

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

## Arquitectura del sistema (MVC)

```mermaid
flowchart LR
    U[Usuario] --> V[Views]
    V --> C[Controllers]
    C --> M[Models]
    M --> DB[(MySQL/MariaDB)]
    C --> API[API v1]
    API --> C
    C --> R[Reportes PDF/Excel]
```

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

## Módulos funcionales

- Gestión de usuarios, roles y permisos.
- Registro y consulta de denuncias.
- Seguimiento de denuncias por estado.
- Gestión y carga de evidencias.
- Reportes (incluye exportación PDF/Excel).
- Dashboard y estadísticas.

## Flujo general del proceso

1. El ciudadano registra una denuncia pública.
2. El sistema clasifica/relaciona la denuncia por categoría/subcategoría.
3. La entidad encargada revisa y actualiza el estado del caso.
4. Se agregan seguimientos y evidencias durante la investigación.
5. Se cierra el caso con estado final y trazabilidad completa.

## Evidencias del proyecto (capturas)

Guarda capturas en `docs/capturas/` y reemplaza/activa estas referencias:

![Login](docs/capturas/login.png)
![Dashboard](docs/capturas/dashboard.png)
![Registro de denuncia](docs/capturas/registro-denuncia.png)
![Seguimiento](docs/capturas/seguimiento.png)
![API](docs/capturas/api.png)

## Entregables sugeridos

- Código fuente completo.
- Script de base de datos.
- Evidencias de funcionamiento (capturas/video).
- Documentación de API.
- Presentación del proyecto.

## Autores

- **Estudiante(s):** _Completar nombres_
- **Docente:** _Completar nombre_
- **Universidad:** Universidad Internacional del Ecuador

## Notas de repositorio

- Se excluye del versionado el archivo pesado `public/IMG/background-video.mp4` para cumplir límites de GitHub.
- Se mantienen en el repositorio los paquetes de `vendor/` tal como está actualmente el proyecto.

## Estado

Proyecto académico/funcional en evolución.
