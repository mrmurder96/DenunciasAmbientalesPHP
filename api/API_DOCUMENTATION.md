# API SIGMAEC - Documentación Completa

## Información General

- **Versión**: v1.0
- **Base URL**: `http://localhost:8080/Integrador/api/v1`
- **Autenticación**: JWT Bearer Token
- **Formato**: JSON

## Endpoints Disponibles

### 🔐 Autenticación

#### POST /auth/login
Inicia sesión con credenciales.

**Request:**
```json
{
  "username": "entidad2",
  "password": "password"
}
```

**Response:**
```json
{
  "success": true,
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "user": {
    "idUsuario": 6,
    "nombreUsuario": "entidad2",
    "nombres": "Juan",
    "apellidos": "Lopez",
    "institucion": "MinisterioAntiCorrupcion",
    "nombreRol": "EntidadEncargada"
  }
}
```

### 📝 Denuncias Públicas

#### POST /public/denuncia
Registra una nueva denuncia (acceso público).

**Headers:**
```
Content-Type: multipart/form-data
```

**Request:**
```json
{
  "titulo": "Contaminación en río",
  "descripcion": "Agua contaminada detectada",
  "idSubcategoria": 1,
  "denunciante": {
    "nombreCompleto": "Juan Pérez",
    "cedula": "1234567890",
    "correo": "juan@email.com",
    "numeroCelular": "0999999999",
    "direccion": "Dirección de prueba"
  },
  "lugarDescripcion": "Sector norte del río",
  "latitud": -0.180653,
  "longitud": -78.467834
}
```

**Archivos opcionales:**
- `imageInput[]`: Hasta 3 imágenes (máx. 5MB cada una)
- `videoInput`: 1 video (máx. 50MB)

### 📋 Gestión de Denuncias (Requiere Auth)

#### GET /denuncias
Lista denuncias asignadas al usuario autenticado.

**Headers:**
```
Authorization: Bearer {token}
```

**Parámetros de consulta:**
- `page`: Número de página (default: 1)
- `limit`: Elementos por página (default: 10, máx: 50)
- `search`: Término de búsqueda
- `estado`: Filtrar por estado

#### GET /denuncias/{id}
Obtiene detalles de una denuncia específica.

#### POST /denuncias/seguimiento
**CORREGIDO** - Agrega seguimiento a una denuncia.

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request:**
```json
{
  "idDenuncia": 47,
  "comentario": "Seguimiento desde API - Caso en investigación",
  "nuevoEstado": "En Proceso"
}
```

**Estados válidos:**
- `Pendiente`
- `En Proceso`
- `En Revisión`
- `Resuelto`
- `Cerrado`

**Response:**
```json
{
  "success": true,
  "message": "Seguimiento agregado exitosamente",
  "data": {
    "idSeguimiento": 123,
    "nuevoEstado": "En Proceso"
  }
}
```

#### POST /denuncias/evidencias
Subir nuevas evidencias o asignar evidencias existentes a una denuncia.

**Headers:**
```
Authorization: Bearer {token}
Content-Type: multipart/form-data (para archivos) o application/json (para asignación)
```

**Subida de archivos nuevos:**
```http
POST http://localhost:8080/Integrador/api/v1/denuncias/evidencias
Content-Type: multipart/form-data

Form Data:
- idDenuncia: 47
- evidencias[]: [archivos]
```

**Asignación de evidencias existentes:**
```json
POST http://localhost:8080/Integrador/api/v1/denuncias/evidencias
{
  "idDenuncia": 47,
  "comentario": "Asignación de evidencias existentes",
  "evidencias": [
    {
      "id": 19,
      "nombre": "img_68775871e0210_Screenshot00003.jpg",
      "tipo": "image/jpeg",
      "fecha": "2025-07-16 07:44:49",
      "descripcion": ""
    },
    {
      "id": 18,
      "nombre": "img_68775795e4427_Screenshot00004.jpg",
      "tipo": "image/jpeg",
      "fecha": "2025-07-16 07:41:09",
      "descripcion": ""
    }
  ]
}
```

**Response:**
```json
{
  "success": true,
  "message": "2 evidencia(s) asignada(s) exitosamente",
  "data": {
    "asignadas": 2,
    "errores": []
  }
}
```

## 📊 Estados de Denuncias

| Estado | Descripción |
|--------|-------------|
| `Pendiente` | Denuncia registrada, esperando revisión |
| `En Proceso` | Caso siendo investigado |
| `En Revisión` | Caso bajo revisión adicional |
| `Resuelto` | Caso finalizado satisfactoriamente |
| `Cerrado` | Caso cerrado sin resolución |

## 🔑 Roles y Permisos

### Administrador
- Acceso completo a todas las denuncias
- Gestión de usuarios y configuración

### EntidadEncargada
- Acceso solo a denuncias asignadas a su institución
- Puede agregar seguimientos y cambiar estados
- Puede subir evidencias adicionales

## 🚨 Códigos de Error Comunes

| Código | Descripción |
|--------|-------------|
| `400` | Datos inválidos o faltantes |
| `401` | Token de autenticación faltante o inválido |
| `403` | Usuario sin permisos para la operación |
| `404` | Recurso no encontrado |
| `405` | Método HTTP no permitido |
| `500` | Error interno del servidor |

## 📝 Ejemplos de Uso

### 1. Registrar Denuncia con Evidencias
```bash
curl -X POST "http://localhost:8080/Integrador/api/v1/public/denuncia" \
  -F "titulo=Contaminación Ambiental" \
  -F "descripcion=Basura en río principal" \
  -F "idSubcategoria=1" \
  -F "denunciante={\"nombreCompleto\":\"Ana García\",\"cedula\":\"0987654321\",\"correo\":\"ana@email.com\",\"numeroCelular\":\"0998887777\"}" \
  -F "imageInput[]=@foto1.jpg" \
  -F "imageInput[]=@foto2.jpg"
```

### 2. Agregar Seguimiento (CORREGIDO)
```bash
curl -X POST "http://localhost:8080/Integrador/api/v1/denuncias/seguimiento" \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..." \
  -H "Content-Type: application/json" \
  -d '{
    "idDenuncia": 47,
    "comentario": "Caso asignado a equipo técnico",
    "nuevoEstado": "En Proceso"
  }'
```

### 3. Listar Denuncias Asignadas
```bash
curl -X GET "http://localhost:8080/Integrador/api/v1/denuncias?page=1&limit=10&estado=Pendiente" \
  -H "Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
```

## ⚠️ Notas Importantes

1. **Asignación Automática**: Las denuncias se asignan automáticamente a la entidad correspondiente según la subcategoría seleccionada.

2. **Autenticación**: Todos los endpoints protegidos requieren un token JWT válido en el header `Authorization`.

3. **Límites de Archivos**:
   - Imágenes: Máximo 3, 5MB cada una (JPEG, PNG, GIF)
   - Videos: Máximo 1, 50MB (MP4, AVI, MOV)

4. **Compatibilidad**: El endpoint de seguimiento acepta tanto POST como PUT para mayor flexibilidad.

5. **Router vs Directo**: Puedes acceder a los endpoints tanto a través del router (`/api/v1/denuncias/{id}/seguimiento`) como directamente al archivo PHP.

## 🐛 Solución de Problemas

### Error "Método HTTP no permitido"
- **Solución**: Usa POST o PUT según corresponda
- **Verificación**: Revisa los headers `Access-Control-Allow-Methods`

### Error "No tiene permisos"
- **Solución**: Verifica que el usuario tenga rol `EntidadEncargada` o `Administrador`
- **Verificación**: Confirma que la denuncia esté asignada al usuario

### Error "Estado no válido"
- **Solución**: Usa uno de los estados válidos listados arriba
- **Verificación**: Revisa la ortografía exacta (incluyendo espacios)

---

**Última actualización**: 11 de septiembre de 2025
**Versión API**: 1.0
