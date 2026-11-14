-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 14-11-2026 a las 03:20:44
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `monster_dogs`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ajustes_saldos`
--

CREATE TABLE `ajustes_saldos` (
  `id_ajuste` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo_saldo` enum('Efectivo administrador','Cuenta bancaria','Datáfono pendiente') NOT NULL,
  `saldo_anterior` decimal(12,2) NOT NULL,
  `saldo_nuevo` decimal(12,2) NOT NULL,
  `diferencia` decimal(12,2) NOT NULL,
  `justificacion` text NOT NULL,
  `fecha_ajuste` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ajustes_saldos`
--

INSERT INTO `ajustes_saldos` (`id_ajuste`, `id_usuario`, `tipo_saldo`, `saldo_anterior`, `saldo_nuevo`, `diferencia`, `justificacion`, `fecha_ajuste`) VALUES
(1, 1, 'Efectivo administrador', -1000.00, 100000.00, 101000.00, 'ingreso de pago pendiente prueba', '2026-11-09 13:34:30'),
(2, 1, 'Efectivo administrador', 240000.00, 1000.00, -239000.00, 'retiro de ganacias', '2026-11-10 14:30:56'),
(3, 1, 'Cuenta bancaria', 181400.00, 10000.00, -171400.00, 'Retiro de ganacias', '2026-11-10 14:31:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cajas`
--

CREATE TABLE `cajas` (
  `id_caja` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_apertura` datetime NOT NULL,
  `monto_inicial` decimal(10,2) NOT NULL,
  `estado` enum('Abierta','Cerrada') NOT NULL DEFAULT 'Abierta'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cajas`
--

INSERT INTO `cajas` (`id_caja`, `id_usuario`, `fecha_apertura`, `monto_inicial`, `estado`) VALUES
(1, 3, '2026-11-09 01:16:39', 25000.00, 'Cerrada'),
(2, 3, '2026-11-09 12:31:55', 25000.00, 'Cerrada'),
(3, 1, '2026-11-09 15:05:47', 25000.00, 'Cerrada'),
(4, 1, '2026-11-10 14:22:44', 25000.00, 'Cerrada'),
(5, 1, '2026-11-10 15:17:31', 26000.00, 'Abierta');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias_gastos`
--

CREATE TABLE `categorias_gastos` (
  `id_categoria` int(11) NOT NULL,
  `nombre_categoria` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categorias_gastos`
--

INSERT INTO `categorias_gastos` (`id_categoria`, `nombre_categoria`, `descripcion`, `estado`) VALUES
(1, 'Proveedores', 'Compras de productos e insumos', 'Activo'),
(2, 'Alimentación', 'Compras de alimentos', 'Activo'),
(3, 'Servicios públicos', 'Electricidad, agua e internet', 'Activo'),
(4, 'Transporte', 'Gastos de transporte', 'Activo'),
(5, 'Mantenimiento', 'Reparaciones y mantenimiento', 'Activo'),
(6, 'Salarios', 'Pagos al personal', 'Activo'),
(7, 'Alquiler', 'Pago del alquiler', 'Activo'),
(8, 'Limpieza', 'Productos de limpieza', 'Activo'),
(9, 'Otros', 'Otros gastos del restaurante', 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cierres_caja`
--

CREATE TABLE `cierres_caja` (
  `id_cierre` int(11) NOT NULL,
  `id_caja` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_cierre` datetime NOT NULL,
  `efectivo_esperado` decimal(10,2) NOT NULL,
  `efectivo_contado` decimal(10,2) NOT NULL,
  `diferencia` decimal(10,2) NOT NULL,
  `observacion_diferencia` text DEFAULT NULL,
  `ventas_efectivo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gastos_efectivo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ventas_sinpe` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gastos_sinpe` decimal(10,2) NOT NULL DEFAULT 0.00,
  `neto_sinpe` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ventas_datafono` decimal(10,2) NOT NULL DEFAULT 0.00,
  `comision_datafono` decimal(10,2) NOT NULL DEFAULT 0.00,
  `neto_datafono` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gastos_bancarios` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fondo_reservado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `efectivo_retirado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `saldo_acumulado` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cierres_caja`
--

INSERT INTO `cierres_caja` (`id_cierre`, `id_caja`, `id_usuario`, `fecha_cierre`, `efectivo_esperado`, `efectivo_contado`, `diferencia`, `observacion_diferencia`, `ventas_efectivo`, `gastos_efectivo`, `ventas_sinpe`, `gastos_sinpe`, `neto_sinpe`, `ventas_datafono`, `comision_datafono`, `neto_datafono`, `gastos_bancarios`, `fondo_reservado`, `efectivo_retirado`, `saldo_acumulado`) VALUES
(1, 1, 3, '2026-11-09 12:31:19', 45000.00, 45000.00, 0.00, '', 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0),
(2, 2, 3, '2026-11-09 12:40:22', 35000.00, 40000.00, 5000.00, 'sobro 5mil', 25000.00, 15000.00, 20000.00, 0.00, 20000.00, 60000.00, 1800.00, 58200.00, 0.00, 0.00, 0.00, 0),
(3, 3, 1, '2026-11-09 15:13:38', 125000.00, 125000.00, 0.00, '', 100000.00, 0.00, 45000.00, 0.00, 45000.00, 120000.00, 3600.00, 116400.00, 0.00, 25000.00, 100000.00, 1),
(4, 4, 1, '2026-11-10 14:29:39', 75000.00, 75000.00, 0.00, '', 50000.00, 0.00, 20000.00, 0.00, 20000.00, 30000.00, 900.00, 29100.00, 0.00, 25000.00, 50000.00, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `depositos_datafono`
--

CREATE TABLE `depositos_datafono` (
  `id_deposito` int(11) NOT NULL,
  `id_venta` int(11) NOT NULL,
  `monto_bruto` decimal(10,2) NOT NULL,
  `comision` decimal(10,2) NOT NULL,
  `monto_neto` decimal(10,2) NOT NULL,
  `monto_recibido` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_registro` datetime NOT NULL,
  `fecha_deposito` datetime DEFAULT NULL,
  `estado` enum('Pendiente','Parcial','Recibido') NOT NULL DEFAULT 'Pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `depositos_datafono`
--

INSERT INTO `depositos_datafono` (`id_deposito`, `id_venta`, `monto_bruto`, `comision`, `monto_neto`, `monto_recibido`, `fecha_registro`, `fecha_deposito`, `estado`) VALUES
(1, 3, 120000.00, 3600.00, 116400.00, 116400.00, '2026-11-09 15:13:38', '2026-11-09 15:14:23', 'Recibido'),
(2, 4, 30000.00, 900.00, 29100.00, 29100.00, '2026-11-10 14:29:39', '2026-11-10 14:31:38', 'Recibido');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `gastos`
--

CREATE TABLE `gastos` (
  `id_gasto` int(11) NOT NULL,
  `id_caja` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `fecha_gasto` datetime NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `medio_pago` enum('Efectivo','SINPE Móvil','Transferencia bancaria') NOT NULL,
  `origen_dinero` enum('Caja operativa','Efectivo administrador','SINPE Móvil','Cuenta bancaria') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `gastos`
--

INSERT INTO `gastos` (`id_gasto`, `id_caja`, `id_usuario`, `id_categoria`, `fecha_gasto`, `descripcion`, `monto`, `medio_pago`, `origen_dinero`) VALUES
(1, 1, 3, 3, '2026-11-09 11:41:53', 'Gasto de agua', 5000.00, 'Efectivo', 'Cuenta bancaria'),
(2, 2, 3, 5, '2026-11-09 12:38:23', 'limpieza', 15000.00, 'Efectivo', 'Caja operativa'),
(3, NULL, 3, 9, '2026-11-09 13:26:52', 'Prueba de gasto', 1000.00, 'Efectivo', 'Efectivo administrador'),
(4, NULL, 1, 3, '2026-11-10 14:24:26', 'Pago de Luz', 10000.00, 'Efectivo', 'Efectivo administrador');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `saldos_financieros`
--

CREATE TABLE `saldos_financieros` (
  `id_saldo` int(11) NOT NULL,
  `efectivo_administrador` decimal(12,2) NOT NULL DEFAULT 0.00,
  `saldo_bancario` decimal(12,2) NOT NULL DEFAULT 0.00,
  `datafono_pendiente` decimal(12,2) NOT NULL DEFAULT 0.00,
  `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `saldos_financieros`
--

INSERT INTO `saldos_financieros` (`id_saldo`, `efectivo_administrador`, `saldo_bancario`, `datafono_pendiente`, `fecha_actualizacion`) VALUES
(1, 1000.00, 39100.00, 0.00, '2026-11-10 14:31:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `contrasena_hash` varchar(255) NOT NULL,
  `rol` enum('administrador','empleado') NOT NULL,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `usuario`, `contrasena_hash`, `rol`, `estado`) VALUES
(1, 'Administrador', 'admin', '$2y$10$i9hFchkovRk6usPDxvrYA.TvHMG/j2LXL6qYq6rIoK8cuC6CvZRDS', 'administrador', 'Activo'),
(2, 'Elian Picado', 'Elian21', '$2y$10$.nh7LoEY/OUEGG2rFtUn8.tZvQsaNG1S9G5Wyuf3WNS75OpIDhN4S', 'administrador', 'Inactivo'),
(3, 'empleado 1', 'empleado1', '$2y$10$r3rXU3tl0lqwU94eunW4UuGrC3JLQY1A2RsodPebFwMeoxguf9kKi', 'empleado', 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id_venta` int(11) NOT NULL,
  `id_caja` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_venta` datetime NOT NULL,
  `efectivo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sinpe_movil` decimal(10,2) NOT NULL DEFAULT 0.00,
  `datafono` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id_venta`, `id_caja`, `id_usuario`, `fecha_venta`, `efectivo`, `sinpe_movil`, `datafono`) VALUES
(1, 1, 3, '2026-11-09 01:24:47', 20000.00, 30000.00, 65000.00),
(2, 2, 3, '2026-11-09 12:37:03', 25000.00, 20000.00, 60000.00),
(3, 3, 1, '2026-11-09 15:06:14', 100000.00, 45000.00, 120000.00),
(4, 4, 1, '2026-11-10 14:23:26', 50000.00, 20000.00, 30000.00);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `ajustes_saldos`
--
ALTER TABLE `ajustes_saldos`
  ADD PRIMARY KEY (`id_ajuste`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `cajas`
--
ALTER TABLE `cajas`
  ADD PRIMARY KEY (`id_caja`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `categorias_gastos`
--
ALTER TABLE `categorias_gastos`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `nombre_categoria` (`nombre_categoria`);

--
-- Indices de la tabla `cierres_caja`
--
ALTER TABLE `cierres_caja`
  ADD PRIMARY KEY (`id_cierre`),
  ADD UNIQUE KEY `id_caja` (`id_caja`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `depositos_datafono`
--
ALTER TABLE `depositos_datafono`
  ADD PRIMARY KEY (`id_deposito`),
  ADD UNIQUE KEY `uq_deposito_id_venta` (`id_venta`);

--
-- Indices de la tabla `gastos`
--
ALTER TABLE `gastos`
  ADD PRIMARY KEY (`id_gasto`),
  ADD KEY `id_caja` (`id_caja`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `id_categoria` (`id_categoria`);

--
-- Indices de la tabla `saldos_financieros`
--
ALTER TABLE `saldos_financieros`
  ADD PRIMARY KEY (`id_saldo`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `id_caja` (`id_caja`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `ajustes_saldos`
--
ALTER TABLE `ajustes_saldos`
  MODIFY `id_ajuste` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `cajas`
--
ALTER TABLE `cajas`
  MODIFY `id_caja` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `categorias_gastos`
--
ALTER TABLE `categorias_gastos`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `cierres_caja`
--
ALTER TABLE `cierres_caja`
  MODIFY `id_cierre` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `depositos_datafono`
--
ALTER TABLE `depositos_datafono`
  MODIFY `id_deposito` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `gastos`
--
ALTER TABLE `gastos`
  MODIFY `id_gasto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `saldos_financieros`
--
ALTER TABLE `saldos_financieros`
  MODIFY `id_saldo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `ajustes_saldos`
--
ALTER TABLE `ajustes_saldos`
  ADD CONSTRAINT `ajustes_saldos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `cajas`
--
ALTER TABLE `cajas`
  ADD CONSTRAINT `cajas_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `cierres_caja`
--
ALTER TABLE `cierres_caja`
  ADD CONSTRAINT `cierres_caja_ibfk_1` FOREIGN KEY (`id_caja`) REFERENCES `cajas` (`id_caja`),
  ADD CONSTRAINT `cierres_caja_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `depositos_datafono`
--
ALTER TABLE `depositos_datafono`
  ADD CONSTRAINT `depositos_datafono_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`);

--
-- Filtros para la tabla `gastos`
--
ALTER TABLE `gastos`
  ADD CONSTRAINT `gastos_ibfk_1` FOREIGN KEY (`id_caja`) REFERENCES `cajas` (`id_caja`),
  ADD CONSTRAINT `gastos_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `gastos_ibfk_3` FOREIGN KEY (`id_categoria`) REFERENCES `categorias_gastos` (`id_categoria`);

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`id_caja`) REFERENCES `cajas` (`id_caja`),
  ADD CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
