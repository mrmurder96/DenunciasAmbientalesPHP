<?php
/**
 * API para listar denuncias asignadas al usuario autenticado
 * GET /api/v1/denuncias
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../controllers/DenunciasConsultaController.php';
require_once __DIR__ . '/../../../utils/db.php';

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Validar método
ApiResponse::validateMethod(['GET']);

try {
    // Verificar autenticación
    $user = AuthMiddleware::authenticate();
    
    // Usuarios con rol EntidadEncargada ven sus denuncias asignadas, Administradores ven todas
    AuthMiddleware::requireRole(['EntidadEncargada', 'Administrador']);
    
    // Parámetros de paginación
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = min(50, max(1, intval($_GET['limit'] ?? 10)));
    $search = trim($_GET['search'] ?? '');
    $estado = trim($_GET['estado'] ?? '');
    
    $offset = ($page - 1) * $limit;
    
    // Obtener denuncias asignadas al usuario
    require_once __DIR__ . '/../../../models/Denuncias.php';
    $denunciasModel = new Denuncias();
    
    // Construir condiciones WHERE
    $where = [
        'denuncias.estado' => 'A'
    ];
    
    // Si no es administrador, solo ver denuncias asignadas
    if ($user['nombreRol'] !== 'Administrador') {
        $where['denuncias.asignadoA'] = $user['idUsuario'];
    }
    
    if (!empty($estado)) {
        $where['denuncias.estadoDenuncia'] = $estado;
    }
    
    if (!empty($search)) {
        $where['OR'] = [
            'denuncias.titulo[~]' => $search,
            'denuncias.descripcion[~]' => $search,
            'denuncias.codigoSeguimiento[~]' => $search,
            'denunciantes.nombreCompleto[~]' => $search
        ];
    }
    
    // Obtener denuncias con paginación
    $db = getDB();
    $denuncias = $db->select('denuncias', [
        '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
        '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
        '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria']
    ], [
        'denuncias.idDenuncia',
        'denuncias.codigoSeguimiento',
        'denuncias.titulo',
        'denuncias.descripcion',
        'denuncias.fechaPresentacion',
        'denuncias.estadoDenuncia',
        'denuncias.lugarDescripcion',
        'denuncias.latitud',
        'denuncias.longitud',
        'denunciantes.nombreCompleto',
        'denunciantes.correo',
        'denunciantes.numeroCelular',
        'subcategoriasdenuncias.nombreSubcategoria',
        'categoriasdenuncias.nombreCategoria'
    ], [
        'AND' => $where,
        'ORDER' => ['denuncias.fechaPresentacion' => 'DESC'],
        'LIMIT' => [$offset, $limit]
    ]);
    
    // Contar total
    $total = $db->count('denuncias', [
        '[>]denunciantes' => ['idDenunciante' => 'idDenunciante']
    ], 'denuncias.idDenuncia', [
        'AND' => $where
    ]);
    
    // Formatear respuesta
    $denunciasFormateadas = array_map(function($denuncia) {
        return [
            'id' => $denuncia['idDenuncia'],
            'codigo' => $denuncia['codigoSeguimiento'],
            'titulo' => $denuncia['titulo'],
            'descripcion' => $denuncia['descripcion'],
            'fechaPresentacion' => $denuncia['fechaPresentacion'],
            'estado' => $denuncia['estadoDenuncia'],
            'ubicacion' => [
                'descripcion' => $denuncia['lugarDescripcion'],
                'latitud' => $denuncia['latitud'],
                'longitud' => $denuncia['longitud']
            ],
            'categoria' => $denuncia['nombreCategoria'],
            'subcategoria' => $denuncia['nombreSubcategoria'],
            'denunciante' => [
                'nombre' => $denuncia['nombreCompleto'],
                'correo' => $denuncia['correo'],
                'telefono' => $denuncia['numeroCelular']
            ]
        ];
    }, $denuncias);
    
    ApiResponse::paginated($denunciasFormateadas, $total, $page, $limit, 'Denuncias obtenidas exitosamente');
    
} catch (Exception $e) {
    error_log('Error en listar denuncias API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
