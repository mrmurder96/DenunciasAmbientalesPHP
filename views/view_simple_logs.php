<?php
echo "<h1>Test Logs AJAX Simple</h1>";

// Intentar leer logs de PHP
$log_files = [
    "C:\\wamp64\\logs\\php_error.log",
    "C:\\wamp64\\bin\\apache\\apache2.4.54\\logs\\error.log",
    "C:\\wamp64\\bin\\php\\php8.1.0\\logs\\php_error.log"
];

foreach ($log_files as $log_file) {
    if (file_exists($log_file)) {
        echo "<h2>Log: $log_file</h2>";
        $lines = file($log_file);
        $recent_lines = array_slice($lines, -20); // Últimas 20 líneas
        echo "<pre style='background: #f0f0f0; padding: 10px; max-height: 300px; overflow-y: scroll;'>";
        foreach ($recent_lines as $line) {
            if (strpos($line, 'ROLES_AJAX_SIMPLE') !== false) {
                echo htmlspecialchars($line);
            }
        }
        echo "</pre>";
        break;
    }
}

echo "<p><a href='javascript:location.reload()'>Recargar</a></p>";
?>
