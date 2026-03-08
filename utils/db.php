<?php
// utils/db.php
require_once __DIR__ . '/../vendor/autoload.php';
use Medoo\Medoo;

function getDB() {
    static $database = null;
    if ($database === null) {
        $database = new Medoo([
            'type' => 'mysql',
            'host' => '127.0.0.1',
            'database' => 'basedatosdenunciasambientales',
            'username' => 'root',
            'password' => '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'option' => [
                PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        ]);
    }
    return $database;
}

// Instancia global para compatibilidad
$db = getDB();
?>
