<?php
/**
 * API para obtener detalles de una denuncia específica
 * GET /api/v1/denuncias/{id}
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../controllers/DenunciasConsultaController.php';
require_once __DIR__ . '/../../../controllers/SeguimientoDenunciasController.php';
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
    
    // Permitir EntidadEncargada y Administrador
    AuthMiddleware::requireRole(['EntidadEncargada', 'Administrador']);
    
    // Obtener ID de la denuncia
    $idDenuncia = $_GET['id'] ?? null;
    
    if (!$idDenuncia || !is_numeric($idDenuncia)) {
        ApiResponse::error('ID de denuncia requerido', 400);
    }
    
    // Verificar que la denuncia esté asignada al usuario (solo para EntidadEncargada)
    require_once __DIR__ . '/../../../models/Denuncias.php';
    $denunciasModel = new Denuncias();
    
    $db = getDB();
    $denuncia = $db->get('denuncias', [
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
        'denuncias.asignadoA',
        'denunciantes.nombreCompleto',
        'denunciantes.correo',
        'denunciantes.numeroCelular',
        'denunciantes.direccion',
        'subcategoriasdenuncias.nombreSubcategoria',
        'categoriasdenuncias.nombreCategoria'
    ], [
        'denuncias.idDenuncia' => $idDenuncia,
        'denuncias.estado' => 'A'
    ]);
    
    if (!$denuncia) {
        ApiResponse::error('Denuncia no encontrada', 404);
    }
    
    // Verificar que esté asignada al usuario actual (solo para EntidadEncargada)
    if ($user['nombreRol'] === 'EntidadEncargada' && $denuncia['asignadoA'] != $user['idUsuario']) {
        ApiResponse::error('No tiene permisos para ver esta denuncia', 403);
    }
    
    // Obtener seguimientos
    $seguimientoController = new SeguimientoDenunciasController();
    $seguimientos = $seguimientoController->getSeguimientosByDenuncia($idDenuncia);
    
    // Obtener evidencias
    require_once __DIR__ . '/../../../models/Evidencias.php';
    $evidenciasModel = new Evidencias();
    $evidencias = $evidenciasModel->getByDenunciaId($idDenuncia);
    
    // Formatear respuesta
    $response = [
        'denuncia' => [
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
                'telefono' => $denuncia['numeroCelular'],
                'direccion' => $denuncia['direccion']
            ]
        ],
        'seguimientos' => array_map(function($seg) {
            return [
                'id' => $seg['idSeguimiento'],
                'comentario' => $seg['comentario'],
                'fecha' => $seg['fechaActualizacion'],
                'estado' => $seg['nuevoEstado'],
                'responsable' => [
                    'nombres' => $seg['responsableNombres'] ?? null,
                    'apellidos' => $seg['responsableApellidos'] ?? null
                ]
            ];
        }, $seguimientos),
        'evidencias' => array_map(function($ev) {
            return [
                'id' => $ev['idEvidencia'],
                'tipo' => $ev['tipoEvidencia'] ?? 'archivo',
                'url' => $ev['rutaArchivo'] ?? '',
                'fecha' => $ev['fechaSubida'] ?? $ev['fechaCarga'] ?? null
            ];
        }, $evidencias ?? [])
    ];
    
    ApiResponse::success($response, 'Detalles de denuncia obtenidos exitosamente');
    
} catch (Exception $e) {
    error_log('Error en detalles de denuncia API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
