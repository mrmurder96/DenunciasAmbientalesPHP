<?php
/**
 * AJAX endpoint para obtener estadísticas del dashboard
 */

// Incluir la configuración de base de datos
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__) . '/');
}
require_once BASE_PATH . 'utils/db.php';

// Headers para JSON y CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

try {
    $db = getDB();
    
    // Contar denuncias recibidas (activas)
    $denunciasRecibidas = $db->count('denuncias', [
        'estado' => 'A'
    ]);
    
    // Contar casos resueltos (usando estadoDenuncia)
    $casosResueltos = $db->count('denuncias', [
        'estado' => 'A',
        'estadoDenuncia' => ['Resuelto', 'Finalizado', 'Cerrado']
    ]);
    
    // Para estadísticas más creativas, podemos usar algunas fórmulas
    // Hectáreas protegidas (estimación basada en denuncias resueltas)
    $hectareasProtegidas = $casosResueltos * 2.5; // Estimación: cada denuncia resuelta protege aprox 2.5 hectáreas
    
    // Comunidades beneficiadas (estimación basada en denuncias por provincia/cantón)
    $comunidadesBeneficiadas = $db->query("
        SELECT COUNT(DISTINCT CONCAT(
            COALESCE(latitud, '0'), 
            ',', 
            COALESCE(longitud, '0')
        )) as total
        FROM denuncias 
        WHERE estado = 'A' 
        AND (latitud IS NOT NULL OR longitud IS NOT NULL)
    ")->fetchAll();
    
    $comunidades = isset($comunidadesBeneficiadas[0]['total']) ? intval($comunidadesBeneficiadas[0]['total']) : 0;
    // Si no hay datos de ubicación, usar una estimación
    if ($comunidades == 0) {
        $comunidades = ceil($denunciasRecibidas / 3); // Estimación: cada 3 denuncias = 1 comunidad
    }
    
    // Respuesta JSON
    $estadisticas = [
        'success' => true,
        'data' => [
            'denunciasRecibidas' => $denunciasRecibidas,
            'casosResueltos' => $casosResueltos,
            'hectareasProtegidas' => round($hectareasProtegidas, 1),
            'comunidadesBeneficiadas' => $comunidades
        ]
    ];
    
    echo json_encode($estadisticas);
    
} catch (Exception $e) {
    // En caso de error, devolver estadísticas por defecto
    $estadisticas = [
        'success' => false,
        'error' => 'Error al obtener estadísticas',
        'data' => [
            'denunciasRecibidas' => 0,
            'casosResueltos' => 0,
            'hectareasProtegidas' => 0,
            'comunidadesBeneficiadas' => 0
        ]
    ];
    
    echo json_encode($estadisticas);
}
?>
