-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 17-08-2025 a las 05:28:12
-- Versión del servidor: 9.1.0
-- Versión de PHP: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `basedatosdenunciasambientales`
--
CREATE DATABASE IF NOT EXISTS `basedatosdenunciasambientales` DEFAULT CHARACTER SET latin1 COLLATE latin1_swedish_ci;
USE `basedatosdenunciasambientales`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categoriasdenuncias`
--

DROP TABLE IF EXISTS `categoriasdenuncias`;
CREATE TABLE IF NOT EXISTS `categoriasdenuncias` (
  `idCategoria` int NOT NULL AUTO_INCREMENT,
  `nombreCategoria` varchar(100) NOT NULL,
  `estado` char(1) DEFAULT 'A',
  `idEntidadEncargada` int DEFAULT NULL,
  PRIMARY KEY (`idCategoria`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `categoriasdenuncias`
--

INSERT INTO `categoriasdenuncias` (`idCategoria`, `nombreCategoria`, `estado`, `idEntidadEncargada`) VALUES
(1, 'Ambiental', 'A', 4),
(2, 'Corrupción', 'A', 6),
(6, 'Categoria_Editada_Exitosamente', 'D', 1),
(7, 'Cat_Auto_1755375004848', 'D', 1),
(8, 'Cat_Auto_1755375023192', 'D', 1),
(9, 'Prueba', 'D', NULL);

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `denunciantes`
--

DROP TABLE IF EXISTS `denunciantes`;
CREATE TABLE IF NOT EXISTS `denunciantes` (
  `idDenunciante` int NOT NULL AUTO_INCREMENT,
  `nombreCompleto` varchar(100) NOT NULL,
  `cedula` varchar(10) NOT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `numeroCelular` varchar(10) NOT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `fechaRegistro` datetime DEFAULT CURRENT_TIMESTAMP,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idDenunciante`),
  UNIQUE KEY `cedula` (`cedula`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `denunciantes`
--

INSERT INTO `denunciantes` (`idDenunciante`, `nombreCompleto`, `cedula`, `correo`, `numeroCelular`, `direccion`, `fechaRegistro`, `estado`) VALUES
(3, 'Josue', '1718618992', 'admin@clinica.com', '0995191801', 'Pomasqui', '2025-07-15 22:14:55', 'A'),
(4, 'Juan Test Completo', '1234567890', 'juan@test.com', '0999999999', 'Dirección de prueba', '2025-08-17 00:51:53', 'D'),
(5, 'Usuario de Prueba Medoo', '0987654321', 'medoo1@test.com', '0987654321', 'Dirección de prueba', '2025-08-16 19:59:43', 'D');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `denuncias`
--

DROP TABLE IF EXISTS `denuncias`;
CREATE TABLE IF NOT EXISTS `denuncias` (
  `idDenuncia` int NOT NULL AUTO_INCREMENT,
  `codigoSeguimiento` varchar(50) NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `descripcion` text NOT NULL,
  `fechaPresentacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `estadoDenuncia` varchar(50) DEFAULT 'Pendiente',
  `idDenunciante` int NOT NULL,
  `idSubcategoria` int NOT NULL,
  `asignadoA` int DEFAULT NULL,
  `latitud` decimal(9,6) DEFAULT NULL,
  `longitud` decimal(9,6) DEFAULT NULL,
  `lugarDescripcion` varchar(255) DEFAULT NULL,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idDenuncia`),
  UNIQUE KEY `codigoSeguimiento` (`codigoSeguimiento`),
  KEY `idDenunciante` (`idDenunciante`),
  KEY `idSubcategoria` (`idSubcategoria`),
  KEY `asignadoA` (`asignadoA`)
) ENGINE=MyISAM AUTO_INCREMENT=39 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `denuncias`
--

INSERT INTO `denuncias` (`idDenuncia`, `codigoSeguimiento`, `titulo`, `descripcion`, `fechaPresentacion`, `estadoDenuncia`, `idDenunciante`, `idSubcategoria`, `asignadoA`, `latitud`, `longitud`, `lugarDescripcion`, `estado`) VALUES
(38, 'DEN-20250817034539-9930', 'asdadasdasd', 'asasd', '2025-08-17 03:45:39', 'Pendiente', 5, 2, 4, -0.944781, -79.134521, 'asdasdasd', 'A'),
(33, 'DEN-20250817013245-5628', 'Un libro cualquiera', 'sda', '0000-00-00 00:00:00', 'Pendiente', 3, 1, 4, -1.493971, -79.057617, 'asdasd', 'A'),
(34, 'DEN-20250817013317-1819', 'asdasd', 'asdasdasd', '0000-00-00 00:00:00', 'Pendiente', 3, 1, 4, -0.703107, -78.980713, 'basurero', 'I'),
(35, 'DEN-20250817033700-8620', 'asdasd', 'asd', '0000-00-00 00:00:00', '0', 3, 1, 4, -1.559866, -78.618164, 'asdasdasd', 'I'),
(36, 'DEN-20250817034011-2725', 'asdadasdasd', 'asdasd', '2025-08-17 03:40:11', 'Pendiente', 3, 4, 6, -0.834931, -79.211426, 'asasdasd', 'I'),
(37, 'DEN-20250817034208-1330', 'asdadasdasd', 'asd', '2025-08-17 03:42:08', 'Pendiente', 3, 1, 4, -0.164795, -79.793701, 'asdasdasd', 'I'),
(32, 'DEN-0-2025', 'Cochinos Sucios Marranos', 'Destrucción de arboles', '2025-07-30 02:37:02', 'En Proceso', 3, 2, 4, -0.147124, -78.480309, 'Parque Luz', 'A');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `evidencias`
--

DROP TABLE IF EXISTS `evidencias`;
CREATE TABLE IF NOT EXISTS `evidencias` (
  `idEvidencia` int NOT NULL AUTO_INCREMENT,
  `idDenuncia` int NOT NULL,
  `tipoEvidencia` varchar(50) NOT NULL,
  `rutaArchivo` varchar(255) NOT NULL,
  `fechaCarga` datetime DEFAULT CURRENT_TIMESTAMP,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idEvidencia`),
  KEY `idDenuncia` (`idDenuncia`)
) ENGINE=MyISAM AUTO_INCREMENT=31 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `evidencias`
--

INSERT INTO `evidencias` (`idEvidencia`, `idDenuncia`, `tipoEvidencia`, `rutaArchivo`, `fechaCarga`, `estado`) VALUES
(22, 35, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a14e5c9cdeb_1755401820.png', '2025-08-17 03:37:00', 'A'),
(23, 35, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a14e5c9d46f_1755401820.png', '2025-08-17 03:37:00', 'A'),
(24, 35, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a14e5c9d8ee_1755401820.png', '2025-08-17 03:37:00', 'A'),
(25, 36, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a14f1b19262_1755402011.png', '2025-08-17 03:40:11', 'A'),
(21, 34, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a1315d1df20_1755394397.jpg', '2025-08-17 01:33:17', 'A'),
(20, 33, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a1313d12f65_1755394365.jpg', '2025-08-17 01:32:45', 'A'),
(18, 32, 'imagen', '/Integrador/public/IMG/evidencias/img_68775795e4427_Screenshot00004.jpg', '2025-07-16 07:41:09', 'a'),
(19, 32, 'imagen', '/Integrador/public/IMG/evidencias/img_68775871e0210_Screenshot00003.jpg', '2025-07-16 07:44:49', 'a'),
(26, 36, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a14f1b197fd_1755402011.png', '2025-08-17 03:40:11', 'A'),
(27, 37, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a14f903a5d6_1755402128.png', '2025-08-17 03:42:08', 'A'),
(28, 37, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a14f903aaa8_1755402128.png', '2025-08-17 03:42:08', 'A'),
(29, 38, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a1506310537_1755402339.png', '2025-08-17 03:45:39', 'A'),
(30, 38, 'imagen', '/Integrador/public/IMG/evidencias/imagen_68a1506310afd_1755402339.png', '2025-08-17 03:45:39', 'A');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `evidencias_log`
--

DROP TABLE IF EXISTS `evidencias_log`;
CREATE TABLE IF NOT EXISTS `evidencias_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL,
  `accion` enum('UPLOAD','DELETE','VIEW','ERROR') NOT NULL,
  `usuario` varchar(100) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `denunciaId` int DEFAULT NULL,
  `archivo` varchar(255) DEFAULT NULL,
  `detalles` text,
  PRIMARY KEY (`id`),
  KEY `idx_fecha` (`fecha`),
  KEY `idx_accion` (`accion`),
  KEY `idx_denuncia` (`denunciaId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `menu`
--

DROP TABLE IF EXISTS `menu`;
CREATE TABLE IF NOT EXISTS `menu` (
  `idMenu` int NOT NULL AUTO_INCREMENT,
  `nombreMenu` varchar(50) NOT NULL,
  `idMenuPadre` int DEFAULT NULL,
  `ordenVisualizacion` int NOT NULL,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idMenu`),
  KEY `idMenuPadre` (`idMenuPadre`)
) ENGINE=MyISAM AUTO_INCREMENT=28 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `menu`
--

INSERT INTO `menu` (`idMenu`, `nombreMenu`, `idMenuPadre`, `ordenVisualizacion`, `estado`) VALUES
(1, 'Dashboard', NULL, 1, 'A'),
(2, 'Denuncias', NULL, 2, 'A'),
(3, 'Mapa de Denuncias', NULL, 3, 'A'),
(4, 'Usuarios', NULL, 4, 'A'),
(5, 'Categoria Denuncias', NULL, 5, 'A'),
(6, 'Denunciantes', NULL, 6, 'A'),
(7, 'Menu', NULL, 7, 'A'),
(8, 'Roles', NULL, 8, 'A'),
(9, 'Sub Categorias Denuncia', NULL, 9, 'A'),
(10, 'Seguimiento Denuncias', NULL, 10, 'A'),
(11, 'Registrar Denuncia', 2, 1, 'A'),
(12, 'Consultar Denuncias', 2, 2, 'A'),
(13, 'Listar Usuarios', 4, 1, 'A'),
(14, 'Crear Usuario', 4, 2, 'A'),
(15, 'Listar Categorias', 5, 1, 'A'),
(16, 'Crear Categoria', 5, 2, 'I'),
(17, 'Listar Denunciantes', 6, 1, 'A'),
(18, 'Listar Menus', 7, 1, 'A'),
(19, 'Crear Menu', 7, 2, 'I'),
(20, 'Listar Roles', 8, 1, 'A'),
(21, 'Crear Rol', 8, 2, 'I'),
(22, 'Listar Sub Categorias', 9, 1, 'A'),
(23, 'Crear Sub Categoria', 9, 2, 'I'),
(24, 'Listar Seguimiento', 10, 1, 'A'),
(26, 'Listar Reportes', 25, 0, 'A'),
(27, 'Reportería Avanzada', 25, 0, 'A');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `permisosrolmenu`
--

DROP TABLE IF EXISTS `permisosrolmenu`;
CREATE TABLE IF NOT EXISTS `permisosrolmenu` (
  `idPermiso` int NOT NULL AUTO_INCREMENT,
  `idRol` int NOT NULL,
  `idMenu` int NOT NULL,
  `puedeCrear` tinyint(1) DEFAULT '0',
  `puedeLeer` tinyint(1) DEFAULT '0',
  `puedeActualizar` tinyint(1) DEFAULT '0',
  `puedeEliminar` tinyint(1) DEFAULT '0',
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idPermiso`),
  KEY `idRol` (`idRol`),
  KEY `idMenu` (`idMenu`)
) ENGINE=MyISAM AUTO_INCREMENT=66 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `permisosrolmenu`
--

INSERT INTO `permisosrolmenu` (`idPermiso`, `idRol`, `idMenu`, `puedeCrear`, `puedeLeer`, `puedeActualizar`, `puedeEliminar`, `estado`) VALUES
(23, 1, 10, 1, 1, 1, 1, 'A'),
(22, 1, 9, 1, 1, 1, 1, 'A'),
(21, 1, 8, 1, 1, 1, 1, 'A'),
(20, 1, 7, 1, 1, 1, 1, 'A'),
(19, 1, 6, 1, 1, 1, 1, 'A'),
(18, 1, 5, 1, 1, 1, 1, 'A'),
(15, 1, 2, 1, 1, 1, 1, 'A'),
(14, 1, 1, 1, 1, 1, 1, 'A'),
(9, 3, 1, 0, 1, 0, 0, 'A'),
(10, 3, 3, 1, 1, 0, 0, 'A'),
(17, 1, 4, 1, 1, 1, 1, 'A'),
(16, 1, 3, 1, 1, 1, 1, 'A'),
(24, 1, 11, 1, 1, 1, 1, 'A'),
(25, 1, 12, 1, 1, 1, 1, 'A'),
(26, 1, 13, 1, 1, 1, 1, 'A'),
(27, 1, 14, 1, 1, 1, 1, 'A'),
(28, 1, 15, 1, 1, 1, 1, 'A'),
(29, 2, 1, 0, 1, 0, 0, 'A'),
(30, 2, 2, 1, 1, 1, 0, 'A'),
(31, 2, 3, 0, 1, 0, 0, 'A'),
(33, 2, 10, 0, 1, 1, 0, 'A'),
(34, 2, 11, 1, 1, 1, 0, 'A'),
(35, 2, 12, 0, 1, 1, 0, 'A'),
(45, 1, 27, 0, 1, 0, 0, 'A'),
(43, 1, 26, 0, 0, 0, 0, 'A'),
(46, 2, 27, 0, 1, 0, 0, 'A'),
(65, 1, 23, 1, 1, 1, 1, 'A'),
(64, 1, 22, 1, 1, 1, 1, 'A'),
(63, 1, 21, 1, 1, 1, 1, 'A'),
(62, 1, 20, 1, 1, 1, 1, 'A'),
(61, 1, 19, 1, 1, 1, 1, 'A'),
(60, 1, 18, 1, 1, 1, 1, 'A'),
(59, 1, 17, 1, 1, 1, 1, 'A'),
(57, 1, 24, 1, 1, 1, 1, 'A'),
(58, 2, 24, 1, 1, 1, 0, 'A');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `recuperacion_contrasena`
--

DROP TABLE IF EXISTS `recuperacion_contrasena`;
CREATE TABLE IF NOT EXISTS `recuperacion_contrasena` (
  `id` int NOT NULL AUTO_INCREMENT,
  `idUsuario` int NOT NULL,
  `token` varchar(255) NOT NULL,
  `fechaCreacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `fechaExpiracion` datetime NOT NULL,
  `usado` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idUsuario` (`idUsuario`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `recuperacion_contrasena`
--

INSERT INTO `recuperacion_contrasena` (`id`, `idUsuario`, `token`, `fechaCreacion`, `fechaExpiracion`, `usado`) VALUES
(4, 3, '3a2e14f425ca4b6dc44e79cd690df318f4ddcbf7995f729ab55c99c304659ad9', '2025-07-16 09:39:04', '2025-07-16 15:39:04', 1),
(3, 3, '05f009d7ef9343a14f56f44c7adaae9da52e1d95273de368a8392f2dad6c4251', '2025-07-15 00:06:26', '2025-07-15 06:06:26', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes`
--

DROP TABLE IF EXISTS `reportes`;
CREATE TABLE IF NOT EXISTS `reportes` (
  `idReporte` int NOT NULL AUTO_INCREMENT,
  `nombreReporte` varchar(100) NOT NULL,
  `generadoPor` int DEFAULT NULL,
  `fechaGeneracion` datetime DEFAULT CURRENT_TIMESTAMP,
  `datosReporte` text,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idReporte`),
  KEY `generadoPor` (`generadoPor`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `idRol` int NOT NULL AUTO_INCREMENT,
  `nombreRol` varchar(50) NOT NULL,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idRol`),
  UNIQUE KEY `nombreRol` (`nombreRol`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`idRol`, `nombreRol`, `estado`) VALUES
(1, 'Administrador', 'A'),
(2, 'EntidadEncargada', 'A');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `seguimientodenuncias`
--

DROP TABLE IF EXISTS `seguimientodenuncias`;
CREATE TABLE IF NOT EXISTS `seguimientodenuncias` (
  `idSeguimiento` int NOT NULL AUTO_INCREMENT,
  `idDenuncia` int NOT NULL,
  `comentario` text,
  `fechaActualizacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `actualizadoPor` int DEFAULT NULL,
  `nuevoEstado` varchar(50) DEFAULT NULL,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idSeguimiento`),
  KEY `idDenuncia` (`idDenuncia`),
  KEY `actualizadoPor` (`actualizadoPor`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `seguimientodenuncias`
--

INSERT INTO `seguimientodenuncias` (`idSeguimiento`, `idDenuncia`, `comentario`, `fechaActualizacion`, `actualizadoPor`, `nuevoEstado`, `estado`) VALUES
(1, 31, 'Procesado', '2025-08-16 15:53:24', 3, 'En Proceso', 'A'),
(2, 31, 'Se esta validando', '2025-08-16 15:54:28', 3, 'En Revisión', 'A'),
(3, 31, 'Se confirmo y arreglo', '2025-08-16 15:54:54', 3, 'Resuelto', 'A'),
(4, 32, 'Se esta analizando la denuncia', '2025-08-16 18:22:05', 3, 'En Proceso', 'A');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `subcategoriasdenuncias`
--

DROP TABLE IF EXISTS `subcategoriasdenuncias`;
CREATE TABLE IF NOT EXISTS `subcategoriasdenuncias` (
  `idSubcategoria` int NOT NULL AUTO_INCREMENT,
  `idCategoria` int NOT NULL,
  `nombreSubcategoria` varchar(100) NOT NULL,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idSubcategoria`),
  KEY `idCategoria` (`idCategoria`)
) ENGINE=MyISAM AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `subcategoriasdenuncias`
--

INSERT INTO `subcategoriasdenuncias` (`idSubcategoria`, `idCategoria`, `nombreSubcategoria`, `estado`) VALUES
(1, 1, 'Contaminación del Agua', 'A'),
(2, 1, 'Deforestación', 'A'),
(3, 1, 'Contaminación del Aire', 'A'),
(4, 2, 'Soborno', 'A'),
(5, 2, 'Malversación de Fondos', 'A'),
(6, 2, 'Abuso de Autoridad', 'A');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE IF NOT EXISTS `usuarios` (
  `idUsuario` int NOT NULL AUTO_INCREMENT,
  `nombreUsuario` varchar(50) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `googleId` varchar(255) DEFAULT NULL,
  `idRol` int NOT NULL,
  `cedula` varchar(10) NOT NULL,
  `nombres` varchar(50) NOT NULL,
  `apellidos` varchar(50) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `telefonoCelular` varchar(10) NOT NULL,
  `telefonoFijo` varchar(10) DEFAULT NULL,
  `direccion` varchar(255) NOT NULL,
  `provincia` varchar(50) NOT NULL,
  `canton` varchar(50) NOT NULL,
  `parroquia` varchar(50) NOT NULL,
  `genero` enum('Masculino','Femenino','Otro') NOT NULL,
  `fechaNacimiento` date NOT NULL,
  `estadoCivil` enum('Soltero','Casado','Divorciado','Viudo','UnionLibre') NOT NULL,
  `nacionalidad` varchar(50) NOT NULL DEFAULT 'Ecuatoriana',
  `cargo` varchar(50) NOT NULL,
  `institucion` varchar(100) NOT NULL,
  `fechaCreacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `primerInicioSesion` tinyint(1) DEFAULT '1',
  `ultimoAcceso` datetime DEFAULT NULL,
  `estado` char(1) DEFAULT 'A',
  `fotoPerfil` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`idUsuario`),
  UNIQUE KEY `nombreUsuario` (`nombreUsuario`),
  UNIQUE KEY `cedula` (`cedula`),
  UNIQUE KEY `correo` (`correo`),
  UNIQUE KEY `googleId` (`googleId`),
  KEY `idRol` (`idRol`)
) ENGINE=MyISAM AUTO_INCREMENT=21 DEFAULT CHARSET=latin1;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`idUsuario`, `nombreUsuario`, `contrasena`, `googleId`, `idRol`, `cedula`, `nombres`, `apellidos`, `correo`, `telefonoCelular`, `telefonoFijo`, `direccion`, `provincia`, `canton`, `parroquia`, `genero`, `fechaNacimiento`, `estadoCivil`, `nacionalidad`, `cargo`, `institucion`, `fechaCreacion`, `primerInicioSesion`, `ultimoAcceso`, `estado`, `fotoPerfil`) VALUES
(5, 'Farid', '$2y$10$rzDiO6jW8nSeDYxWcu4XgOXa7VaYj63gP7x9lEjz3KOYPhON/vrQu', NULL, 1, '1748518595', 'David', 'Romero', 'prueba@prueba.com', '0978456251', '022355126', 'Pomasqui', 'azuay', 'Quito', 'Quito', '', '2025-05-06', 'Soltero', 'Ecuatoriana', 'Gerente', 'Salchipapas SA', '2025-05-08 21:34:42', 0, NULL, 'I', NULL),
(4, 'entidad1', '$2y$10$Re0v5Nvbdto7JG3fOmTVPO.Qxk.azfss9bZV1zz9.UrNoeaayMOP6', NULL, 2, '1712345679', 'Maria', 'Perez', 'entidad1@denuncias.com', '0991234569', '022345679', 'AvAmazonesYNacionesUnidas', 'Pichincha', 'Quito', 'Inaquito', 'Masculino', '1980-05-15', 'Casado', 'Ecuatoriana', 'AdministradorGeneral', 'MinisterioDelAmbiente', '2025-05-07 20:17:26', 0, NULL, 'I', NULL),
(3, 'admin1', '$2y$10$XKG.vKLOlYegAM2Df2ou5eJsWi9oUGRMEr5wMNpdtsKvITS9uk3ZC', NULL, 1, '1712345678', 'Carlos', 'Perez', 'hidalgo96@hotmail.it', '0991234567', '022345678', 'AvAmazonesYNacionesUnidas', 'Pichincha', 'Quito', 'Inaquito', 'Masculino', '1980-05-15', 'Casado', 'Ecuatoriana', 'AdministradorGeneral', 'MinisterioDelAmbiente', '2025-05-07 20:17:26', 0, NULL, 'A', NULL),
(6, 'entidad2', '$2y$10$XKG.vKLOlYegAM2Df2ou5eJsWi9oUGRMEr5wMNpdtsKvITS9uk3ZC', NULL, 2, '1712785679', 'Juan', 'Lopez', 'entidad2@denuncias.com', '0991234569', '022345679', 'AvAmazonesYNacionesUnidas', 'Pichincha', 'Quito', 'Inaquito', 'Masculino', '1980-05-15', 'Casado', 'Ecuatoriana', 'AdministradorGeneral', 'MinisterioAntiCorrupcion', '2025-05-07 20:17:26', 0, NULL, 'A', NULL),
(7, 'jperez', '$2y$10$CKzkwG0xyEKht9ExnucSU.5etCJj/TNvBsP2K1MIErrBZCYRqmvnK', NULL, 2, '1234567890', 'Juan', 'Pérez', 'juan.perez@email.com', '0987654321', '02457789', 'Av. Principal 123', 'azuay', 'Quito', 'Centro', '', '1985-05-15', 'Soltero', 'Ecuatoriana', 'asd', 'asd', '2025-07-29 00:59:40', 1, NULL, 'A', NULL),
(8, 'mgarcia', '$2y$10$97NggqOAYBbBhkg4G0l0IuK/JrDPJkNg/KOGLcI6ZJUi8YGJiV/VG', NULL, 2, '0987654321', 'María', 'García', 'maria.garcia@email.com', '0912345678', '02355789', 'Calle Secundaria 456', 'azuay', 'Guayaquil', 'Norte', '', '1990-08-20', 'Soltero', 'Ecuatoriana', 'Gerente', 'No especificada', '2025-07-29 00:59:40', 1, NULL, 'A', NULL),
(20, 'prueba5', '$2y$10$lfl.TdFKLarhJGU/OQC9TOFL.JDV9BMgV64wvivHooXIm5LcBkgRS', NULL, 1, '1726203985', 'Farid', 'Delgado', 'mrganja96@hotmail.com', '3001234567', '02457789', 'Pomasqui', 'chimborazo', 'alausi', 'cumanda', '', '2025-08-01', 'Soltero', 'Ecuatoriana', 'Gerente', 'Salchipapas SA', '2025-08-17 04:53:26', 1, NULL, 'A', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuariosgoogle`
--

DROP TABLE IF EXISTS `usuariosgoogle`;
CREATE TABLE IF NOT EXISTS `usuariosgoogle` (
  `idGoogle` int NOT NULL AUTO_INCREMENT,
  `googleId` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `fechaCreacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `idUsuario` int DEFAULT NULL,
  `estado` char(1) DEFAULT 'A',
  PRIMARY KEY (`idGoogle`),
  UNIQUE KEY `googleId` (`googleId`),
  UNIQUE KEY `email` (`email`),
  KEY `idUsuario` (`idUsuario`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vistaconsultadenuncias`
-- (Véase abajo para la vista actual)
--
DROP VIEW IF EXISTS `vistaconsultadenuncias`;
CREATE TABLE IF NOT EXISTS `vistaconsultadenuncias` (
`idDenuncia` int
,`codigoSeguimiento` varchar(50)
,`titulo` varchar(100)
,`descripcion` text
,`fechaPresentacion` datetime
,`estadoDenuncia` varchar(50)
,`estado` varchar(8)
,`denunciante` varchar(100)
,`nombreCategoria` varchar(100)
,`nombreSubcategoria` varchar(100)
,`latitud` decimal(9,6)
,`longitud` decimal(9,6)
,`lugarDescripcion` varchar(255)
,`entidadEncargada` varchar(100)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vistaconsultadenuncias`
--
DROP TABLE IF EXISTS `vistaconsultadenuncias`;

DROP VIEW IF EXISTS `vistaconsultadenuncias`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vistaconsultadenuncias`  AS SELECT `d`.`idDenuncia` AS `idDenuncia`, `d`.`codigoSeguimiento` AS `codigoSeguimiento`, `d`.`titulo` AS `titulo`, `d`.`descripcion` AS `descripcion`, `d`.`fechaPresentacion` AS `fechaPresentacion`, coalesce(nullif(`d`.`estadoDenuncia`,''),'Pendiente') AS `estadoDenuncia`, (case `d`.`estado` when 'A' then 'Activo' when 'I' then 'Inactivo' else `d`.`estado` end) AS `estado`, `den`.`nombreCompleto` AS `denunciante`, `cat`.`nombreCategoria` AS `nombreCategoria`, `sub`.`nombreSubcategoria` AS `nombreSubcategoria`, `d`.`latitud` AS `latitud`, `d`.`longitud` AS `longitud`, `d`.`lugarDescripcion` AS `lugarDescripcion`, coalesce(nullif(`u`.`institucion`,''),'Sin asignar') AS `entidadEncargada` FROM ((((`denuncias` `d` join `denunciantes` `den` on((`d`.`idDenunciante` = `den`.`idDenunciante`))) join `subcategoriasdenuncias` `sub` on((`d`.`idSubcategoria` = `sub`.`idSubcategoria`))) join `categoriasdenuncias` `cat` on((`sub`.`idCategoria` = `cat`.`idCategoria`))) left join `usuarios` `u` on((`d`.`asignadoA` = `u`.`idUsuario`))) WHERE ((`d`.`estado` = 'A') AND (`den`.`estado` = 'A') AND (`sub`.`estado` = 'A') AND (`cat`.`estado` = 'A')) ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
