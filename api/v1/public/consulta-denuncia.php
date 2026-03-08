<?php
/**
 * API pública para consultar denuncia por código de seguimiento
 * GET /api/v1/public/consulta-denuncia/{codigo}
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../../controllers/DenunciasConsultaController.php';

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
    // Obtener código del parámetro GET o URL
    $codigo = $_GET['codigo'] ?? null;
    
    if (!$codigo) {
        ApiResponse::error('Código de seguimiento requerido', 400);
    }
    
    // Consultar denuncia
    $controller = new DenunciasConsultaController();
    
    // Capturar la salida del controlador que puede hacer echo directo
    ob_start();
    $result = $controller->consultarPorCodigo($codigo);
    $output = ob_get_clean();
    
    // Si el controlador hizo echo directo, parsearlo
    if ($output && !$result) {
        $decodedOutput = json_decode($output, true);
        if ($decodedOutput) {
            if (isset($decodedOutput['success']) && $decodedOutput['success']) {
                // Reformatear la respuesta para usar ApiResponse
                $denuncia = $decodedOutput['denuncia'];
                $seguimientos = $decodedOutput['seguimientos'] ?? [];
                $evidencias = $decodedOutput['evidencias'] ?? [];
                
                $response = [
                    'denuncia' => [
                        'id' => $denuncia['idDenuncia'],
                        'codigo' => $denuncia['codigoSeguimiento'],
                        'titulo' => $denuncia['titulo'],
                        'descripcion' => $denuncia['descripcion'],
                        'fechaPresentacion' => $denuncia['fechaPresentacion'],
                        'estado' => $denuncia['estadoDenuncia'],
                        'ubicacion' => [
                            'descripcion' => $denuncia['lugarDescripcion'] ?? null,
                            'latitud' => $denuncia['latitud'] ?? null,
                            'longitud' => $denuncia['longitud'] ?? null
                        ],
                        'categoria' => $denuncia['nombreCategoria'] ?? null,
                        'subcategoria' => $denuncia['nombreSubcategoria'] ?? null,
                        'denunciante' => [
                            'nombre' => $denuncia['nombreCompleto'] ?? null,
                            'correo' => $denuncia['correo'] ?? null,
                            'telefono' => $denuncia['numeroCelular'] ?? null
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
                            'tipo' => $ev['tipoEvidencia'],
                            'url' => $ev['rutaArchivo'],
                            'fecha' => $ev['fechaCarga'] ?? $ev['fechaSubida'] ?? null
                        ];
                    }, $evidencias)
                ];
                
                ApiResponse::success($response, 'Denuncia encontrada');
            } else {
                ApiResponse::error($decodedOutput['message'] ?? 'Denuncia no encontrada', 404);
            }
        } else {
            ApiResponse::error('Error en el formato de respuesta', 500);
        }
    } else if ($result && $result['success']) {
        // Formatear respuesta para móvil
        $denuncia = $result['denuncia'];
        $seguimientos = $result['seguimientos'] ?? [];
        $evidencias = $result['evidencias'] ?? [];
        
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
                    'telefono' => $denuncia['numeroCelular']
                ],
                'responsable' => [
                    'nombres' => $denuncia['responsableNombres'] ?? null,
                    'apellidos' => $denuncia['responsableApellidos'] ?? null,
                    'entidad' => $denuncia['entidadEncargada'] ?? null,
                    'correo' => $denuncia['responsableCorreo'] ?? null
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
                    'tipo' => $ev['tipoEvidencia'],
                    'url' => $ev['rutaArchivo'],
                    'fecha' => $ev['fechaCarga']
                ];
            }, $evidencias)
        ];
        
        ApiResponse::success($response, 'Denuncia encontrada');
    } else {
        ApiResponse::error($result['message'], 404);
    }
    
} catch (Exception $e) {
    error_log('Error en consulta de denuncia API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
