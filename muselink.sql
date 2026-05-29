-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Servidor: sql309.infinityfree.com
-- Tiempo de generación: 20-05-2026 a las 02:05:06
-- Versión del servidor: 11.4.10-MariaDB
-- Versión de PHP: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `if0_41761921_if0_382xxx_muselink`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignaciones_instrumentos`
--

CREATE TABLE `asignaciones_instrumentos` (
  `id` int(11) NOT NULL,
  `instrumento_id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `fecha_asignacion` date NOT NULL,
  `fecha_devolucion_estimada` date DEFAULT NULL,
  `fecha_devolucion` date DEFAULT NULL,
  `estado_asignacion` enum('activo','devuelto','perdido','danado') DEFAULT 'activo',
  `observaciones` text DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencia`
--

CREATE TABLE `asistencia` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `clase_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `presente` tinyint(1) DEFAULT 0,
  `observacion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `catedras`
--

CREATE TABLE `catedras` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `catedras`
--

INSERT INTO `catedras` (`id`, `nombre`, `activo`) VALUES
(1, 'Instrumento Principal', 1),
(2, 'Lenguaje Musical', 1),
(3, 'Coro', 1),
(4, 'Ensamble', 1),
(5, 'Taller Complementario', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias_instrumentos`
--

CREATE TABLE `categorias_instrumentos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categorias_instrumentos`
--

INSERT INTO `categorias_instrumentos` (`id`, `nombre`, `descripcion`) VALUES
(1, '🎻 Cuerdas', 'Violines, Violas, Violonchelos, Contrabajos'),
(2, '🎷 Vientos Madera', 'Flautas, Clarinetes, Oboes, Fagots, Saxofones'),
(3, '🎺 Vientos Metal', 'Trompetas, Trombones, Trompas, Tubas'),
(4, '🥁 Percusión', 'Baterías, Tambores, Láminas, Accesorios'),
(5, '🎹 Teclados', 'Pianos, Órganos, Teclados electrónicos'),
(6, '🎸 Cuerdas Pulsadas', 'Guitarras, Cuatros, Mandolinas, Arpas'),
(7, '🎧 Equipos', 'Amplificadores, Micrófonos, Cables, Accesorios');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clases`
--

CREATE TABLE `clases` (
  `id` int(11) NOT NULL,
  `nombre_clase` varchar(100) NOT NULL,
  `nivel` enum('Iniciación','Intermedio','Avanzado','Superior') DEFAULT 'Iniciación',
  `tipo_clase` enum('individual','taller','seccional','ensayo','lenguaje_musical') NOT NULL,
  `profesor` varchar(100) NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `horario` varchar(100) DEFAULT NULL,
  `aula` varchar(50) DEFAULT NULL,
  `capacidad` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `clases`
--

INSERT INTO `clases` (`id`, `nombre_clase`, `nivel`, `tipo_clase`, `profesor`, `dia_semana`, `hora_inicio`, `hora_fin`, `horario`, `aula`, `capacidad`, `activo`) VALUES
(1, 'Clase de viola', 'Iniciación', 'individual', 'Reymar', 'Miércoles', '14:30:00', '15:30:00', '02:30-03:30pm', '5', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion_exportacion`
--

CREATE TABLE `configuracion_exportacion` (
  `id` int(11) NOT NULL,
  `nucleo` varchar(200) NOT NULL,
  `director` varchar(200) DEFAULT NULL,
  `firma_digital` text DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `configuracion_exportacion`
--

INSERT INTO `configuracion_exportacion` (`id`, `nucleo`, `director`, `firma_digital`, `logo`, `fecha_registro`) VALUES
(1, 'Santa Teresa del Tuy', 'Por asignar', NULL, NULL, '2026-05-01 16:25:54');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estudiantes`
--

CREATE TABLE `estudiantes` (
  `id` int(11) NOT NULL,
  `nombre_apellido` varchar(150) NOT NULL,
  `ci` varchar(20) DEFAULT NULL,
  `tipo_documento` enum('V','E','P') DEFAULT 'V',
  `email` varchar(100) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `genero` enum('Masculino','Femenino') DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `agrupacion` enum('Iniciacion 4 años','Iniciacion 5 años','Iniciacion 6 años','Coro Infantil','Flauta Dulce','Cuatro','Guitarra','Mandolina','Mandola','Bandola','Arpa','Maraca','Contrabajo Llanero','Violin','Viola','Violonchelo','Contrabajo','Flauta Transversa','Oboe','Clarinete','Fagot','Saxo','Trompeta','Corno','Trombon','Tuba','Percusion','Piano','Arpa Clasica','Coral') NOT NULL,
  `id_representante` int(11) DEFAULT NULL,
  `id_rep_legal` int(11) DEFAULT NULL,
  `id_madre` int(11) DEFAULT NULL,
  `id_padre` int(11) DEFAULT NULL,
  `id_legal` int(11) DEFAULT NULL,
  `rep_principal` enum('Madre','Padre','Legal') DEFAULT 'Madre',
  `foto` varchar(255) DEFAULT NULL,
  `documentos` text DEFAULT NULL,
  `condiciones_medicas` text DEFAULT NULL,
  `estado` enum('activo','inactivo','egresado','retirado') DEFAULT 'activo',
  `fecha_egreso` date DEFAULT NULL,
  `motivo_egreso` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `estudiantes`
--

INSERT INTO `estudiantes` (`id`, `nombre_apellido`, `ci`, `tipo_documento`, `email`, `fecha_nacimiento`, `genero`, `direccion`, `agrupacion`, `id_representante`, `id_rep_legal`, `id_madre`, `id_padre`, `id_legal`, `rep_principal`, `foto`, `documentos`, `condiciones_medicas`, `estado`, `fecha_egreso`, `motivo_egreso`) VALUES
(1, 'veronica  chacon', '28653022', 'V', 'chaconveroica509@gimail.com', '2002-09-25', 'Femenino', 'cartanal', 'Guitarra', NULL, NULL, 1, NULL, NULL, 'Madre', NULL, NULL, 'no', 'activo', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `evaluaciones`
--

CREATE TABLE `evaluaciones` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `clase_id` int(11) DEFAULT NULL,
  `tipo_evaluacion` enum('clase_individual','recital','lenguaje_musical') NOT NULL,
  `nota` decimal(5,2) NOT NULL,
  `fecha_evaluacion` date NOT NULL,
  `observaciones` text DEFAULT NULL,
  `periodo` varchar(20) DEFAULT NULL,
  `lapso` enum('1er Lapso','2do Lapso','3er Lapso') DEFAULT '1er Lapso',
  `anio_escolar` varchar(20) DEFAULT '2024-2025'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `evaluaciones`
--

INSERT INTO `evaluaciones` (`id`, `estudiante_id`, `clase_id`, `tipo_evaluacion`, `nota`, `fecha_evaluacion`, `observaciones`, `periodo`, `lapso`, `anio_escolar`) VALUES
(1, 1, 1, 'clase_individual', '8.00', '2026-05-19', 'Calificación por letras: F', NULL, '1er Lapso', '2026-2027');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horarios`
--

CREATE TABLE `horarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `horarios`
--

INSERT INTO `horarios` (`id`, `nombre`, `hora_inicio`, `hora_fin`) VALUES
(1, '08:00 - 09:00 AM', NULL, NULL),
(2, '09:00 - 10:00 AM', NULL, NULL),
(3, '10:00 - 11:00 AM', NULL, NULL),
(4, '11:00 - 12:00 PM', NULL, NULL),
(5, '01:00 - 02:00 PM', NULL, NULL),
(6, '02:00 - 03:00 PM', NULL, NULL),
(7, '03:00 - 04:00 PM', NULL, NULL),
(8, '04:00 - 05:00 PM', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inscripciones_clases`
--

CREATE TABLE `inscripciones_clases` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) NOT NULL,
  `clase_id` int(11) NOT NULL,
  `fecha_inscripcion` date NOT NULL,
  `estado` enum('activo','inactivo','completado') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `instrumentos`
--

CREATE TABLE `instrumentos` (
  `id` int(11) NOT NULL,
  `numero_inventario` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `modelo` varchar(100) DEFAULT NULL,
  `serial` varchar(100) DEFAULT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `estado` enum('disponible','asignado','en_mantenimiento','dado_baja') DEFAULT 'disponible',
  `fecha_adquisicion` date DEFAULT NULL,
  `costo` decimal(10,2) DEFAULT NULL,
  `proveedor` varchar(200) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `usuario_nombre` varchar(50) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `tabla_afectada` varchar(50) DEFAULT NULL,
  `registro_id` int(11) DEFAULT NULL,
  `detalles` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `logs`
--

INSERT INTO `logs` (`id`, `usuario_id`, `usuario_nombre`, `accion`, `tabla_afectada`, `registro_id`, `detalles`, `ip_address`, `fecha`) VALUES
(35, 4, 'master', 'Eliminó datos de prueba', 'sistema', 0, NULL, '38.183.184.93', '2026-05-08 23:33:48'),
(36, 4, 'master', 'Restableció contadores AUTO_INCREMENT', 'sistema', 0, NULL, '38.183.184.93', '2026-05-08 23:33:52'),
(37, 4, 'master', 'Eliminó estudiantes no activos', 'sistema', 0, NULL, '38.183.184.93', '2026-05-08 23:34:09'),
(38, 1, 'admin', 'creó un nuevo estudiante: veronica  chacon  (ID: 1)', 'estudiantes', 1, NULL, '186.167.231.21', '2026-05-19 15:51:22'),
(39, 1, 'admin', 'creó la clase: Clase de viola', 'clases', 1, NULL, '186.167.231.21', '2026-05-19 16:02:52'),
(40, 1, 'admin', 'registró nota para estudiante ID: 1', 'evaluaciones', 1, NULL, '186.167.231.21', '2026-05-19 16:10:21');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs_intentos`
--

CREATE TABLE `logs_intentos` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `fecha_intento` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `niveles`
--

CREATE TABLE `niveles` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `niveles`
--

INSERT INTO `niveles` (`id`, `nombre`, `orden`) VALUES
(1, 'Iniciación', 1),
(2, 'Intermedio', 2),
(3, 'Avanzado', 3),
(4, 'Superior', 4);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `programas`
--

CREATE TABLE `programas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `orden` int(11) DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `programas`
--

INSERT INTO `programas` (`id`, `nombre`, `activo`, `orden`) VALUES
(1, 'Iniciación', 1, 0),
(2, 'Alma Llanera', 1, 1),
(3, 'Coral', 1, 2),
(4, 'Orquestal', 1, 3);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `representantes`
--

CREATE TABLE `representantes` (
  `id` int(11) NOT NULL,
  `nombre_apellido` varchar(150) NOT NULL,
  `ci` varchar(20) DEFAULT NULL,
  `telf_movil` varchar(20) DEFAULT NULL,
  `telf_fijo` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `direccion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `representantes`
--

INSERT INTO `representantes` (`id`, `nombre_apellido`, `ci`, `telf_movil`, `telf_fijo`, `email`, `fecha_nacimiento`, `direccion`) VALUES
(1, 'maria', '2589652', '6458985', '568652', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `nombre_completo` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expira` datetime DEFAULT NULL,
  `intentos_fallidos` int(11) DEFAULT 0,
  `bloqueado_hasta` datetime DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('directora','coordinadora','secretaria','control_seguimiento','super_master','admin_bienes') NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `permisos` text DEFAULT '[]'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `username`, `nombre_completo`, `email`, `reset_token`, `reset_expira`, `intentos_fallidos`, `bloqueado_hasta`, `password`, `rol`, `activo`, `created_at`, `permisos`) VALUES
(1, 'admin', 'YEMABELK ARIAS', 'admin@muselink.com', NULL, NULL, 0, NULL, '$2y$10$VbXRu5GoRblfybPqgEuWS.H0.Z9Vnb8KXBEqi0Nf8z7jkgozZyHPa', 'directora', 1, '2026-04-27 00:23:15', '[\"estudiantes_crear\",\"estudiantes_editar\",\"estudiantes_retirar\",\"clases_gestionar\",\"instrumentos_asignar\",\"instrumentos_gestionar\",\"notas_cargar\",\"asistencia_registrar\",\"reportes_ver\",\"exportar_datos\",\"usuarios_gestionar\"]'),
(4, 'master', 'Soporte Master', 'master@muselink.com', NULL, NULL, 0, NULL, '$2y$10$cuBJdBRaHuZTW6h3yOuIZecsjXTeD7R0mdvBaiAlHAjAB.94xAtU6', 'super_master', 1, '2026-04-28 00:13:04', '[\"estudiantes_crear\",\"estudiantes_editar\",\"estudiantes_retirar\",\"notas_cargar\",\"asistencia_registrar\",\"reportes_ver\",\"exportar_datos\",\"usuarios_gestionar\",\"mantenimiento\"]'),
(5, 'admin_bienes', 'Administrador de Bienes', 'admin_bienes@muselink.com', NULL, NULL, 0, NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin_bienes', 1, '2026-05-08 23:10:27', '[\"instrumentos_asignar\",\"instrumentos_gestionar\"]');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `asignaciones_instrumentos`
--
ALTER TABLE `asignaciones_instrumentos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `instrumento_id` (`instrumento_id`),
  ADD KEY `estudiante_id` (`estudiante_id`);

--
-- Indices de la tabla `asistencia`
--
ALTER TABLE `asistencia`
  ADD PRIMARY KEY (`id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `clase_id` (`clase_id`);

--
-- Indices de la tabla `catedras`
--
ALTER TABLE `catedras`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `categorias_instrumentos`
--
ALTER TABLE `categorias_instrumentos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `clases`
--
ALTER TABLE `clases`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `configuracion_exportacion`
--
ALTER TABLE `configuracion_exportacion`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `estudiantes`
--
ALTER TABLE `estudiantes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ci` (`ci`),
  ADD KEY `id_representante` (`id_representante`),
  ADD KEY `id_rep_legal` (`id_rep_legal`);

--
-- Indices de la tabla `evaluaciones`
--
ALTER TABLE `evaluaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `evaluaciones_ibfk_2` (`clase_id`);

--
-- Indices de la tabla `horarios`
--
ALTER TABLE `horarios`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `inscripciones_clases`
--
ALTER TABLE `inscripciones_clases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `clase_id` (`clase_id`);

--
-- Indices de la tabla `instrumentos`
--
ALTER TABLE `instrumentos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_inventario` (`numero_inventario`),
  ADD KEY `categoria_id` (`categoria_id`);

--
-- Indices de la tabla `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `logs_intentos`
--
ALTER TABLE `logs_intentos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `niveles`
--
ALTER TABLE `niveles`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `programas`
--
ALTER TABLE `programas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `representantes`
--
ALTER TABLE `representantes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ci` (`ci`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `asignaciones_instrumentos`
--
ALTER TABLE `asignaciones_instrumentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `asistencia`
--
ALTER TABLE `asistencia`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `catedras`
--
ALTER TABLE `catedras`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `categorias_instrumentos`
--
ALTER TABLE `categorias_instrumentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `clases`
--
ALTER TABLE `clases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `configuracion_exportacion`
--
ALTER TABLE `configuracion_exportacion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `estudiantes`
--
ALTER TABLE `estudiantes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `evaluaciones`
--
ALTER TABLE `evaluaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `horarios`
--
ALTER TABLE `horarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `inscripciones_clases`
--
ALTER TABLE `inscripciones_clases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `instrumentos`
--
ALTER TABLE `instrumentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT de la tabla `logs_intentos`
--
ALTER TABLE `logs_intentos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `niveles`
--
ALTER TABLE `niveles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `programas`
--
ALTER TABLE `programas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `representantes`
--
ALTER TABLE `representantes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asignaciones_instrumentos`
--
ALTER TABLE `asignaciones_instrumentos`
  ADD CONSTRAINT `asignaciones_instrumentos_ibfk_1` FOREIGN KEY (`instrumento_id`) REFERENCES `instrumentos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `asignaciones_instrumentos_ibfk_2` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `asistencia`
--
ALTER TABLE `asistencia`
  ADD CONSTRAINT `asistencia_ibfk_1` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `asistencia_ibfk_2` FOREIGN KEY (`clase_id`) REFERENCES `clases` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `estudiantes`
--
ALTER TABLE `estudiantes`
  ADD CONSTRAINT `estudiantes_ibfk_1` FOREIGN KEY (`id_representante`) REFERENCES `representantes` (`id`),
  ADD CONSTRAINT `estudiantes_ibfk_2` FOREIGN KEY (`id_rep_legal`) REFERENCES `representantes` (`id`);

--
-- Filtros para la tabla `evaluaciones`
--
ALTER TABLE `evaluaciones`
  ADD CONSTRAINT `evaluaciones_ibfk_1` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluaciones_ibfk_2` FOREIGN KEY (`clase_id`) REFERENCES `clases` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `inscripciones_clases`
--
ALTER TABLE `inscripciones_clases`
  ADD CONSTRAINT `inscripciones_clases_ibfk_1` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inscripciones_clases_ibfk_2` FOREIGN KEY (`clase_id`) REFERENCES `clases` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `instrumentos`
--
ALTER TABLE `instrumentos`
  ADD CONSTRAINT `instrumentos_ibfk_1` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_instrumentos` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
