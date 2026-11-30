-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 09-10-2026 a las 18:55:24
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `brima_lopez`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cupones_usados`
--

CREATE TABLE `cupones_usados` (
  `id` int(11) NOT NULL,
  `codigo` varchar(10) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `fecha_uso` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cupones_usados`
--

INSERT INTO `cupones_usados` (`id`, `codigo`, `paciente_id`, `fecha_uso`) VALUES
(1, '12332', 43, '2026-10-08 18:38:28');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pacientes_fisioterapia`
--

CREATE TABLE `pacientes_fisioterapia` (
  `id` int(11) NOT NULL,
  `fecha` date DEFAULT NULL,
  `hora` time DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `servicios` varchar(255) DEFAULT NULL,
  `nota_especial` text DEFAULT NULL,
  `precio_pagar` decimal(10,2) DEFAULT 0.00,
  `pago` decimal(10,2) DEFAULT 0.00,
  `asistio` enum('Sí','No','Pendiente') DEFAULT 'Pendiente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `servicio_id` int(11) DEFAULT NULL,
  `servicios_ids` text DEFAULT NULL,
  `servicio_descuento_id` int(11) DEFAULT NULL,
  `tipo_paciente` varchar(50) DEFAULT 'Normal',
  `dias_fijos` varchar(100) DEFAULT NULL,
  `estado_cita` varchar(50) DEFAULT 'Agendada',
  `cupon` varchar(10) DEFAULT NULL,
  `es_gratuito` tinyint(1) DEFAULT 0,
  `monto_descuento` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pacientes_fisioterapia`
--

INSERT INTO `pacientes_fisioterapia` (`id`, `fecha`, `hora`, `nombre`, `telefono`, `servicios`, `nota_especial`, `precio_pagar`, `pago`, `asistio`, `created_at`, `servicio_id`, `servicios_ids`, `servicio_descuento_id`, `tipo_paciente`, `dias_fijos`, `estado_cita`, `cupon`, `es_gratuito`, `monto_descuento`) VALUES
(3, '2026-09-24', '17:00:00', 'Juanita Guadalupe Mejia Fuentes', '9103799553', 'valoracion funcional y seguimiento de diagnostico, Crioterapia, Electroterapia, Masoterapia', 'Se le cobraran 450 pesos por servicios de Crioterapia (70), electroterapia(130) masoterapia son 150 pero se le retira asi que son 0, por ultimo lesiones deportivas 200 ', 350.00, 500.00, 'Sí', '2026-09-25 18:23:00', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(4, '2026-09-28', '17:00:00', 'Juanita Guadalupe Mejia Fuentes', '1 9103799553', 'valoracion funcional y seguimiento de diagnostico, Termoterapia, Electroterapia, Masoterapia', '4 servicios, despues consultar cual seria el precio  acobrar', 350.00, 500.00, 'Sí', '2026-09-25 18:25:13', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(5, '2026-09-25', '17:00:00', 'Alfonso Villarreal', '8621103953', '', 'como servicios se le agregan electroterapia, ejercicios y fisioterapia neurologica, 350 seria el precio  cobrado por la terapeuta', 0.00, 350.00, 'Sí', '2026-09-25 18:28:12', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(10, '2026-09-28', '18:00:00', 'Martha Cecilia Vazquez Rodriguez', '8781228687', 'valoracion funcional y seguimiento de diagnostico', '', 150.00, 200.00, 'Sí', '2026-09-28 19:04:47', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(15, '2026-09-28', '16:00:00', 'Martha Cecilia Vazquez Rodriguez', '8781228687', 'Termoterapia, Electroterapia, Terapia manual (ejercicios)', 'SERVICIO GRATUITO', 400.00, 0.00, 'Sí', '2026-09-28 23:40:55', NULL, NULL, NULL, 'Normal', '', 'Agendada', NULL, 0, 0.00),
(16, '2026-09-29', '17:58:00', 'Nora flores', '', '', '350 por el taller de geriatrica', 350.00, 500.00, 'Sí', '2026-09-29 22:59:17', NULL, NULL, NULL, 'Geriatrico_Fijo', 'martes', 'Agendada', NULL, 0, 0.00),
(17, '2026-09-29', '18:01:00', 'Gloria', '', '', 'Taller geriatrica', 350.00, 350.00, 'Sí', '2026-09-29 23:02:08', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(18, '2026-09-30', '16:00:00', 'Juanita Guadalupe Mejia Fuentes', '9103799553', 'valoracion funcional y seguimiento de diagnostico, Termoterapia, Electroterapia, Terapia manual (ejercicios)', 'Se le quita el mas pesado, en este caso terapia manual, de 500 por los 3 servicios ahora son 350', 350.00, 500.00, 'Sí', '2026-09-30 18:44:21', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(19, '2026-10-05', '17:00:00', 'Juanita Guadalupe Mejia Fuentes', '9103799553', 'Electroterapia, Terapia manual (ejercicios)', 'Aqui me falto cobrar 75 pesos mas - de los dos servicios aparte la valoracion de 150 pasa a 75 pesos que me faltaron cobrar (debido a que solo son 2 servicios se cobra la mitad de la valoracion. Dado caso de que sean 3 servicios mas la valoracion, solo quitar uno de los 3 servicios mas caro y dejar la valoracion completa de 150)', 330.00, 400.00, 'Sí', '2026-09-30 22:10:30', NULL, NULL, NULL, 'Normal', '', 'Agendada', NULL, 0, 0.00),
(21, '2026-10-01', '18:00:00', 'Gloria', '', 'Taller Geriatria', '', 350.00, 350.00, 'Sí', '2026-10-01 22:30:22', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(22, '2026-10-01', '18:00:00', 'Nora flores', '', 'Taller Geriatria', 'terapia geriatrica', 350.00, 350.00, 'Sí', '2026-10-01 22:31:12', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(23, '2026-10-02', '16:00:00', 'Alfonso Villarreal', '', 'Taller Geriatria', '', 350.00, 500.00, 'Sí', '2026-10-02 20:44:38', NULL, NULL, NULL, 'Normal', NULL, 'Agendada', NULL, 0, 0.00),
(24, '2026-10-08', '17:00:00', 'Maria de los Angeles Patlan', '8621108420', 'valoracion funcional y seguimiento de diagnostico', 'Primera vez - jueves 8 oct', 150.00, 500.00, 'Sí', '2026-10-02 22:20:52', NULL, NULL, NULL, 'Normal', '', 'Agendada', NULL, 0, 0.00),
(25, '2026-10-06', '18:00:00', 'Nora flores', '8621107566', 'Taller Geriatria', 'Paciente fijo (martes y jueves 6 pm normalmente pero igual confirmar)', 350.00, 500.00, 'Sí', '2026-10-06 15:59:58', NULL, NULL, NULL, 'Geriatrico_Fijo', 'Martes, Jueves', 'Agendada', NULL, 0, 0.00),
(29, '2026-10-06', '18:00:00', 'Gloria', '8621015095', NULL, 'terapia geriatrica, martes y jueves 6 pm igual confirmar', 350.00, 400.00, 'Sí', '2026-10-06 16:48:41', NULL, NULL, NULL, 'Geriatrico_Fijo', 'Martes, Jueves', 'Agendada', NULL, 0, 0.00),
(30, '2026-10-06', '19:00:00', 'Martha Cecilia Vazquez Rodriguez', '8781228687', NULL, 'OJO servicio gratuito ', 550.00, 0.00, 'Sí', '2026-10-06 19:35:29', NULL, NULL, NULL, 'Normal', '', 'Agendada', NULL, 0, 0.00),
(31, '2026-10-07', '16:00:00', 'Martha Elena Rodriguez Martinez', '8621238547', NULL, '', 0.00, 0.00, 'Sí', '2026-10-07 18:31:06', NULL, NULL, NULL, 'Normal', '', 'Agendada', NULL, 0, 0.00),
(37, '2026-10-08', '18:00:00', 'Nora flores', '8621107566', NULL, 'Dia jueves 8 de octubre 2026', 350.00, 0.00, 'Pendiente', '2026-10-08 00:50:41', NULL, NULL, NULL, 'Geriatrico_Fijo', 'jueves', 'Agendada', NULL, 0, 0.00),
(38, '2026-10-08', '18:00:00', 'Gloria', '8621015095', NULL, 'Dia jueves 8 de octubre 2026', 350.00, 0.00, 'Pendiente', '2026-10-08 00:52:17', NULL, NULL, NULL, 'Geriatrico_Fijo', 'jueves', 'Agendada', NULL, 0, 0.00),
(39, '2026-10-08', '16:00:00', 'Paula Rodriguez', '8621239947', NULL, 'primera vez - hora y dia pendientes', 150.00, 0.00, 'Pendiente', '2026-10-08 00:59:06', NULL, NULL, NULL, 'Normal', '', 'Agendada', NULL, 0, 0.00),
(40, '2026-10-08', '16:00:00', 'Alfonso Villarreal', '8621103953', NULL, 'viernes - 4 pm - servicios pendientes', 350.00, 0.00, 'Pendiente', '2026-10-08 01:01:10', NULL, NULL, NULL, 'Normal', '', 'Agendada', NULL, 0, 0.00),
(41, '2026-10-09', '17:00:00', 'Juanita Guadalupe Mejia Fuentes', '9103799553', NULL, 'viernes 5 pm', 430.00, 0.00, 'Pendiente', '2026-10-08 01:04:00', NULL, NULL, 2, 'Normal', '', 'Agendada', NULL, 0, 70.00),
(43, '2026-10-08', '13:38:00', 'prueba cupones', '', NULL, 'cupon prueba', 0.00, 0.00, 'Sí', '2026-10-08 18:38:28', NULL, NULL, NULL, 'Normal', '', 'Agendada', '12332', 1, 0.00),
(44, '2026-10-12', '16:00:00', 'Maria de los Angeles Patlan', '', NULL, 'Para el dia lunes a las 4 - y confirmar con Paula Rodriguez tambien que esta agendadad para ese mismo dia (lunes 12)', 430.00, 0.00, 'Pendiente', '2026-10-08 22:51:57', NULL, NULL, 3, 'Normal', '', 'Agendada', NULL, 0, 70.00),
(45, '2026-10-09', '11:25:00', 'Prueba familiar', '', NULL, '', 275.00, 0.00, 'Pendiente', '2026-10-09 16:28:33', NULL, NULL, 12, 'Normal', '', 'Agendada', NULL, 0, 65.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `paciente_servicios`
--

CREATE TABLE `paciente_servicios` (
  `id` int(11) NOT NULL,
  `paciente_id` int(11) NOT NULL,
  `servicio_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `paciente_servicios`
--

INSERT INTO `paciente_servicios` (`id`, `paciente_id`, `servicio_id`) VALUES
(46, 18, 6),
(47, 18, 4),
(48, 18, 2),
(49, 18, 1),
(56, 21, 14),
(65, 23, 14),
(66, 22, 14),
(70, 10, 1),
(79, 4, 5),
(80, 4, 4),
(81, 4, 2),
(82, 4, 1),
(83, 3, 5),
(84, 3, 4),
(85, 3, 3),
(86, 3, 1),
(100, 29, 14),
(101, 25, 14),
(104, 19, 6),
(105, 19, 4),
(115, 15, 6),
(116, 15, 4),
(117, 15, 2),
(118, 30, 6),
(119, 30, 5),
(120, 30, 4),
(121, 30, 2),
(127, 31, 13),
(144, 38, 14),
(145, 37, 14),
(146, 39, 1),
(147, 41, 5),
(148, 41, 4),
(149, 41, 2),
(150, 41, 1),
(164, 43, 3),
(165, 43, 2),
(166, 43, 1),
(167, 16, 14),
(170, 24, 1),
(171, 44, 5),
(172, 44, 4),
(173, 44, 3),
(174, 44, 1),
(184, 45, 12),
(185, 45, 11),
(186, 45, 9);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicios_fisioterapia`
--

CREATE TABLE `servicios_fisioterapia` (
  `id` int(11) NOT NULL,
  `fisioterapia` varchar(150) NOT NULL,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `color` varchar(20) DEFAULT 'rosa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `servicios_fisioterapia`
--

INSERT INTO `servicios_fisioterapia` (`id`, `fisioterapia`, `precio`, `color`) VALUES
(1, 'valoracion funcional y seguimiento de diagnostico', 150.00, 'rojo'),
(2, 'Termoterapia', 70.00, 'rosa'),
(3, 'Crioterapia', 70.00, 'rosa'),
(4, 'Electroterapia', 130.00, 'rosa'),
(5, 'Masoterapia', 150.00, 'rosa'),
(6, 'Terapia manual (ejercicios)', 200.00, 'rosa'),
(7, 'Fisioterapia respiratoria (asma, EPOC)', 250.00, 'azul'),
(8, 'Fisioterapia Neurologica (ACV Paralisis facial)', 250.00, 'azul'),
(9, 'Masaje de descarga', 80.00, 'rosa'),
(10, 'Lesiones deportivas', 200.00, 'azul'),
(11, 'Estimulacion temprana', 130.00, 'rosa'),
(12, 'Desgaste progresivo (Fisio Geriatrica)', 130.00, 'azul'),
(13, 'pendiente', 0.00, 'rosa'),
(14, 'Taller Geriatria', 350.00, 'rosa');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `cupones_usados`
--
ALTER TABLE `cupones_usados`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_unico` (`codigo`),
  ADD KEY `paciente_id` (`paciente_id`);

--
-- Indices de la tabla `pacientes_fisioterapia`
--
ALTER TABLE `pacientes_fisioterapia`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `paciente_servicios`
--
ALTER TABLE `paciente_servicios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `paciente_id` (`paciente_id`),
  ADD KEY `servicio_id` (`servicio_id`);

--
-- Indices de la tabla `servicios_fisioterapia`
--
ALTER TABLE `servicios_fisioterapia`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `cupones_usados`
--
ALTER TABLE `cupones_usados`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `pacientes_fisioterapia`
--
ALTER TABLE `pacientes_fisioterapia`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT de la tabla `paciente_servicios`
--
ALTER TABLE `paciente_servicios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=187;

--
-- AUTO_INCREMENT de la tabla `servicios_fisioterapia`
--
ALTER TABLE `servicios_fisioterapia`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `cupones_usados`
--
ALTER TABLE `cupones_usados`
  ADD CONSTRAINT `cupones_usados_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes_fisioterapia` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `paciente_servicios`
--
ALTER TABLE `paciente_servicios`
  ADD CONSTRAINT `paciente_servicios_ibfk_1` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes_fisioterapia` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `paciente_servicios_ibfk_2` FOREIGN KEY (`servicio_id`) REFERENCES `servicios_fisioterapia` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
