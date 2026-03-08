<?php
/**
 * Configuración de Email para el Sistema de Denuncias
 * 
 * INSTRUCCIONES DE CONFIGURACIÓN:
 * 1. Para usar con Gmail:
 *    - Activar verificación en 2 pasos en tu cuenta Google
 *    - Generar una "Contraseña de aplicación" específica
 *    - Usar esa contraseña de aplicación aquí (no tu contraseña normal)
 * 
 * 2. Para otros proveedores, ajustar los valores SMTP correspondientes
 */

return [
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'username' => 'jcalahorrano96@gmail.com',
        'password' => 'nfjq quvt xmqk isav',
        'encryption' => 'tls',
        'auth' => true
    ],
    
    'from' => [
        'email' => 'jcalahorrano96@gmail.com',
        'name' => 'Sistema de Denuncias Ambientales'
    ],
    
    'options' => [
        'charset' => 'UTF-8',
        'debug' => 0, // 0=off, 1=client, 2=server, 3=connection, 4=low level
        'timeout' => 30
    ]
];
?>
