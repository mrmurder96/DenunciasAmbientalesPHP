<?php
session_start();

echo "<h1>Información de Sesión</h1>";
echo "<h2>Estado de la sesión:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['usuario'])) {
    echo "<p>✅ Usuario logueado: " . $_SESSION['usuario']['nombreUsuario'] . "</p>";
    echo "<p>✅ ID Rol: " . $_SESSION['usuario']['idRol'] . "</p>";
    if ($_SESSION['usuario']['idRol'] == 1) {
        echo "<p>✅ Es administrador</p>";
    } else {
        echo "<p>❌ No es administrador</p>";
    }
} else {
    echo "<p>❌ No hay usuario logueado</p>";
}

echo "<h2>Cookies:</h2>";
echo "<pre>";
print_r($_COOKIE);
echo "</pre>";

echo "<h2>Session ID:</h2>";
echo "<p>" . session_id() . "</p>";
?>
