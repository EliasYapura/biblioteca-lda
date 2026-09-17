-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 03, 2026 at 12:19 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `biblioteca_final`
--

-- --------------------------------------------------------

--
-- Table structure for table `auditoria_bajas`
--

CREATE TABLE `auditoria_bajas` (
  `id_auditoria` int(11) NOT NULL,
  `tabla_afectada` enum('socios','libros','ejemplares') NOT NULL,
  `id_registro` int(11) NOT NULL,
  `fecha_hora` datetime DEFAULT current_timestamp(),
  `id_usuario` int(11) NOT NULL,
  `motivo` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `auditoria_bajas`
--

INSERT INTO `auditoria_bajas` (`id_auditoria`, `tabla_afectada`, `id_registro`, `fecha_hora`, `id_usuario`, `motivo`) VALUES
(1, 'socios', 2, '2026-01-09 19:32:20', 1, 'Por que sí.'),
(2, 'libros', 2, '2026-01-11 17:24:31', 1, 'Libro obsoleto'),
(3, 'ejemplares', 11, '2026-01-11 17:33:55', 1, 'Libro deteriorado');

-- --------------------------------------------------------

--
-- Table structure for table `ejemplares`
--

CREATE TABLE `ejemplares` (
  `id_ejemplar` int(11) NOT NULL,
  `id_libro` int(11) NOT NULL,
  `codigo_ejemplar` varchar(50) NOT NULL,
  `observacion` text DEFAULT NULL,
  `estado` enum('disponible','prestado','reservado','en_sala','baja') DEFAULT 'disponible',
  `activo` tinyint(1) DEFAULT 1,
  `fecha_alta` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ejemplares`
--

INSERT INTO `ejemplares` (`id_ejemplar`, `id_libro`, `codigo_ejemplar`, `observacion`, `estado`, `activo`, `fecha_alta`) VALUES
(1, 1, 'LIB-001-EJ-001', 'Buen estado', 'disponible', 1, '2026-01-05 19:22:24'),
(2, 1, 'LIB-001-EJ-002', 'Buen estado', 'disponible', 1, '2026-01-05 19:22:24'),
(3, 1, 'LIB-001-EJ-003', 'Tapa deteriorada', 'disponible', 1, '2026-01-05 19:22:24'),
(4, 2, '978-0132350884-001', 'Nuevo ingreso', 'disponible', 1, '2026-01-11 17:07:02'),
(5, 2, '978-0132350884-002', 'Nuevo ingreso', 'disponible', 1, '2026-01-11 17:07:02'),
(6, 2, '978-0132350884-003', 'Nuevo ingreso', 'disponible', 1, '2026-01-11 17:07:02'),
(7, 2, '978-0132350884-004', 'Nuevo ingreso', 'disponible', 1, '2026-01-11 17:07:02'),
(8, 2, '978-0132350884-005', 'Nuevo ingreso', 'disponible', 1, '2026-01-11 17:07:02'),
(9, 1, '978-3-16-148410-0-6964047ca31f9', 'Ingreso automático por incremento de stock', 'prestado', 1, '2026-01-11 17:13:48'),
(10, 1, '978-3-16-148410-0-6964047ca3450', 'Ingreso automático por incremento de stock', 'prestado', 1, '2026-01-11 17:13:48'),
(11, 1, 'LIBRO-TEST-001', 'Estado actualizado - pequeño rayón en la tapa', 'baja', 0, '2026-01-11 17:33:15'),
(12, 1, 'TEST-DUP', 'Buen estado', 'disponible', 1, '2026-01-11 17:34:24'),
(13, 3, '978-844-81-0644-7-001', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:27:28'),
(14, 3, '978-844-81-0644-7-002', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:27:28'),
(15, 3, '978-844-81-0644-7-003', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:27:28'),
(16, 3, '978-844-81-0644-7-004', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:27:28'),
(17, 3, '978-844-81-0644-7-005', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:27:28'),
(18, 4, '978-841-20-3064-8-001', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:28:50'),
(19, 4, '978-841-20-3064-8-002', 'Nuevo ingreso', 'prestado', 1, '2026-01-17 19:28:50'),
(20, 4, '978-841-20-3064-8-003', 'Nuevo ingreso', 'prestado', 1, '2026-01-17 19:28:50'),
(21, 4, '978-841-20-3064-8-004', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:28:50'),
(22, 4, '978-841-20-3064-8-005', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:28:50'),
(23, 5, '978-847-82-9045-1-001', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:32:02'),
(24, 6, '978-607-32-0815-4-001', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:32:48'),
(25, 6, '978-607-32-0815-4-002', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:32:48'),
(26, 6, '978-607-32-0815-4-003', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:32:48'),
(27, 6, '978-607-32-0815-4-004', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:32:48'),
(28, 6, '978-607-32-0815-4-005', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:32:48'),
(29, 7, '978-013-03-2900-4-001', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:33:35'),
(30, 7, '978-013-03-2900-4-002', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:33:35'),
(31, 7, '978-013-03-2900-4-003', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:33:35'),
(32, 7, '978-013-03-2900-4-004', 'Nuevo ingreso', 'disponible', 1, '2026-01-17 19:33:35');

-- --------------------------------------------------------

--
-- Table structure for table `libros`
--

CREATE TABLE `libros` (
  `id_libro` int(11) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `isbn` varchar(20) NOT NULL,
  `autor` varchar(150) NOT NULL,
  `edicion` varchar(50) NOT NULL,
  `editorial` varchar(100) NOT NULL,
  `disciplina` varchar(100) NOT NULL,
  `cantidad_ejemplares` int(11) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_alta` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `libros`
--

INSERT INTO `libros` (`id_libro`, `titulo`, `isbn`, `autor`, `edicion`, `editorial`, `disciplina`, `cantidad_ejemplares`, `activo`, `fecha_alta`) VALUES
(1, 'Introducción a la Programación - Edición actualizada', '978-3-16-148410-0', 'Juan Pérez', '3ra Edición', 'Editorial Tech', 'Informática', 6, 1, '2026-01-05 19:22:24'),
(2, 'Clean Code: A Handbook of Agile Software Craftsmanship', '978-0132350884', 'Robert C. Martin', '1ra Edición', 'Prentice Hall', 'Informática', 5, 0, '2026-01-11 17:07:02'),
(3, 'Patrones de Diseño', '978-844-81-0644-7', 'Erich Gamma et al.', '1ra Edición', 'Addison-Wesley', 'Informática', 5, 1, '2026-01-17 19:27:28'),
(4, 'El Programador Pragmático', '978-841-20-3064-8', 'Andrew Hunt & David Thomas', '20 Aniversario', 'Ra-Ma', 'Informática', 5, 1, '2026-01-17 19:28:50'),
(5, 'Estructuras de Datos y Algoritmos', '978-847-82-9045-1', 'Alfred Aho et al.', '1ra Edición', 'Pearson', 'Informática', 1, 1, '2026-01-17 19:32:02'),
(6, 'Redes de Computadoras', '978-607-32-0815-4', 'Andrew S. Tanenbaum', '5ta Edición', 'Pearson', 'Informática', 5, 1, '2026-01-17 19:32:48'),
(7, 'Introducción a la Arquitectura de Sistemas', '978-013-03-2900-4', 'Mark Richards', '1ra Edición', 'O\'Reilly', 'Informática', 4, 1, '2026-01-17 19:33:35');

-- --------------------------------------------------------

--
-- Table structure for table `prestamos`
--

CREATE TABLE `prestamos` (
  `id_prestamo` int(11) NOT NULL,
  `id_socio` int(11) NOT NULL,
  `id_ejemplar` int(11) NOT NULL,
  `tipo` enum('normal','sala') DEFAULT 'normal',
  `fecha_retiro` datetime NOT NULL,
  `fecha_vencimiento` datetime NOT NULL,
  `fecha_devolucion` datetime DEFAULT NULL,
  `observacion_devolucion` text DEFAULT NULL,
  `renovado` tinyint(1) DEFAULT 0,
  `estado` enum('activo','devuelto','vencido') DEFAULT 'activo',
  `id_reserva` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prestamos`
--

INSERT INTO `prestamos` (`id_prestamo`, `id_socio`, `id_ejemplar`, `tipo`, `fecha_retiro`, `fecha_vencimiento`, `fecha_devolucion`, `observacion_devolucion`, `renovado`, `estado`, `id_reserva`, `fecha_creacion`) VALUES
(1, 7, 9, 'normal', '2026-01-16 02:35:07', '2026-01-27 18:00:00', '2026-01-17 23:42:02', 'Devuelto en buen estado', 0, 'devuelto', NULL, '2026-01-15 22:35:07'),
(2, 3, 10, 'sala', '2026-01-16 02:41:30', '2026-01-27 18:00:00', '2026-01-17 23:49:57', 'Ingreso automático por incremento de stock', 0, 'devuelto', NULL, '2026-01-15 22:41:30'),
(3, 1, 1, 'normal', '2026-01-16 02:48:21', '2025-01-01 18:00:00', '2026-01-17 23:47:39', 'Buen estado', 0, 'devuelto', NULL, '2026-01-15 22:48:21'),
(4, 7, 18, 'normal', '2026-01-17 23:34:42', '2026-01-27 18:00:00', '2026-01-17 23:50:07', 'Nuevo ingreso', 0, 'devuelto', NULL, '2026-01-17 19:34:42'),
(5, 7, 24, 'normal', '2026-01-17 23:35:24', '2026-01-27 18:00:00', '2026-01-17 23:57:42', 'Nuevo ingreso', 1, 'devuelto', NULL, '2026-01-17 19:35:24'),
(6, 3, 23, 'normal', '2026-01-17 23:40:43', '2025-01-01 18:00:00', '2026-01-17 23:57:52', 'Nuevo ingreso', 0, 'devuelto', NULL, '2026-01-17 19:40:43'),
(7, 12, 23, 'normal', '2026-01-18 00:28:52', '2026-01-27 18:00:00', '2026-01-17 20:55:22', 'Nuevo ingreso', 1, 'devuelto', NULL, '2026-01-17 20:28:52'),
(8, 7, 9, 'normal', '2026-01-18 00:39:56', '2026-01-27 18:00:00', '2026-01-17 20:55:15', 'Ingreso automático por incremento de stock', 0, 'devuelto', NULL, '2026-01-17 20:39:56'),
(9, 7, 18, 'normal', '2026-01-17 20:54:34', '2026-01-27 18:00:00', '2026-01-17 20:58:41', 'Nuevo ingreso', 1, 'devuelto', NULL, '2026-01-17 20:54:34'),
(10, 12, 9, 'normal', '2026-01-17 20:59:14', '2026-01-27 18:00:00', '2026-01-23 11:09:40', 'Ingreso automático por incremento de stock', 1, 'devuelto', NULL, '2026-01-17 20:59:14'),
(11, 11, 10, 'normal', '2026-01-18 22:56:04', '2026-01-27 18:00:00', '2026-01-23 11:09:32', 'Ingreso automático por incremento de stock', 1, 'devuelto', NULL, '2026-01-18 22:56:04'),
(12, 7, 18, 'normal', '2026-01-19 00:57:08', '2026-02-03 18:00:00', '2026-01-23 11:09:26', 'Nuevo ingreso', 1, 'devuelto', NULL, '2026-01-19 00:57:08'),
(13, 12, 9, 'normal', '2026-01-24 12:00:34', '2026-02-03 18:00:00', '2026-01-24 12:00:46', 'Ingreso automático por incremento de stock', 0, 'devuelto', NULL, '2026-01-24 12:00:34'),
(14, 12, 13, 'normal', '2026-01-28 18:07:27', '2026-01-30 18:00:00', '2026-01-28 18:07:38', 'Nuevo ingreso', 0, 'devuelto', 1, '2026-01-28 18:07:27'),
(15, 12, 9, 'normal', '2026-01-28 18:23:05', '2026-01-31 18:00:00', '2026-01-28 18:25:07', 'Ingreso automático por incremento de stock', 0, 'devuelto', 3, '2026-01-28 18:23:05'),
(16, 9, 24, 'normal', '2026-01-28 18:28:45', '2026-01-01 18:00:00', '2026-04-02 19:12:48', 'Nuevo ingreso', 0, 'devuelto', NULL, '2026-01-28 18:28:45'),
(17, 7, 19, 'normal', '2026-01-28 18:34:58', '2026-02-06 18:00:00', NULL, NULL, 0, 'activo', NULL, '2026-01-28 18:34:58'),
(18, 7, 9, 'normal', '2026-01-28 18:35:15', '2026-02-06 18:00:00', NULL, NULL, 0, 'activo', NULL, '2026-01-28 18:35:15'),
(19, 7, 13, 'normal', '2026-01-28 18:35:37', '2026-02-06 18:00:00', '2026-04-02 19:12:37', 'Nuevo ingreso', 0, 'devuelto', NULL, '2026-01-28 18:35:37'),
(20, 12, 18, 'normal', '2026-01-28 18:37:33', '2026-01-31 18:00:00', '2026-01-29 11:01:58', 'Nuevo ingreso', 0, 'devuelto', 4, '2026-01-28 18:37:33'),
(21, 12, 20, 'normal', '2026-02-28 11:52:45', '2026-03-07 18:00:00', NULL, NULL, 0, 'activo', NULL, '2026-03-06 11:46:05'),
(22, 12, 10, 'normal', '2026-03-06 11:47:55', '2026-03-17 18:00:00', NULL, NULL, 0, 'activo', NULL, '2026-03-06 11:47:55'),
(23, 12, 14, 'normal', '2026-03-06 11:48:14', '2026-03-17 18:00:00', '2026-04-02 19:12:26', 'Nuevo ingreso', 0, 'devuelto', NULL, '2026-03-06 11:48:14');

-- --------------------------------------------------------

--
-- Table structure for table `reservas`
--

CREATE TABLE `reservas` (
  `id_reserva` int(11) NOT NULL,
  `id_socio` int(11) NOT NULL,
  `id_ejemplar` int(11) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `fecha_retiro` datetime DEFAULT NULL,
  `fecha_cancelacion` datetime DEFAULT NULL,
  `motivo_cancelacion` text DEFAULT NULL,
  `estado` enum('pendiente','ejecutada','cancelada') DEFAULT 'pendiente',
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservas`
--

INSERT INTO `reservas` (`id_reserva`, `id_socio`, `id_ejemplar`, `fecha_inicio`, `fecha_fin`, `fecha_retiro`, `fecha_cancelacion`, `motivo_cancelacion`, `estado`, `fecha_creacion`) VALUES
(1, 12, 13, '2026-01-29', '2026-01-30', '2026-01-28 18:07:27', NULL, NULL, 'ejecutada', '2026-01-28 18:06:52'),
(2, 12, 9, '2026-01-29', '2026-01-31', NULL, '2026-01-28 18:08:19', 'Si', 'cancelada', '2026-01-28 18:08:10'),
(3, 12, 9, '2026-01-29', '2026-01-31', '2026-01-28 18:23:05', NULL, NULL, 'ejecutada', '2026-01-28 18:20:18'),
(4, 12, 18, '2026-01-29', '2026-01-31', '2026-01-28 18:37:33', NULL, NULL, 'ejecutada', '2026-01-28 18:27:09'),
(5, 12, 23, '2026-01-29', '2026-01-31', NULL, '2026-01-28 18:41:58', 'El socio solicitó la cancelación.', 'cancelada', '2026-01-28 18:41:43'),
(6, 12, 18, '2026-02-01', '2026-02-06', NULL, '2026-01-31 17:50:39', 'a', 'cancelada', '2026-01-31 17:50:13'),
(7, 12, 18, '2026-02-01', '2026-02-06', NULL, '2026-04-02 19:17:10', '2', 'cancelada', '2026-01-31 17:51:27'),
(8, 11, 21, '2026-04-03', '2026-04-14', NULL, '2026-04-02 19:17:02', '1', 'cancelada', '2026-04-02 19:16:21');

-- --------------------------------------------------------

--
-- Table structure for table `socios`
--

CREATE TABLE `socios` (
  `id_socio` int(11) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `dni` varchar(8) NOT NULL,
  `domicilio` varchar(200) NOT NULL,
  `localidad` varchar(100) NOT NULL,
  `provincia` varchar(100) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `tipo` enum('alumno','profesor') NOT NULL,
  `carreras_o_materias` text DEFAULT NULL,
  `dni_frente_imagen` varchar(255) DEFAULT NULL,
  `dni_dorso_imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `sancionado` tinyint(1) DEFAULT 0,
  `fecha_alta` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `socios`
--

INSERT INTO `socios` (`id_socio`, `apellido`, `nombres`, `dni`, `domicilio`, `localidad`, `provincia`, `telefono`, `correo`, `tipo`, `carreras_o_materias`, `dni_frente_imagen`, `dni_dorso_imagen`, `activo`, `sancionado`, `fecha_alta`) VALUES
(1, 'García', 'María Laura', '35123456', 'San Martín 456', 'Caleta Olivia', 'Santa Cruz', '2975123456', 'maria.garcia@email.com', 'alumno', 'Ingeniería en Sistemas', '35123456_dni_frente_1767997913.jpg', NULL, 1, 1, '2026-01-05 19:22:24'),
(3, 'García', 'Juan Carlos', '28456789', 'San Martín 456', 'Caleta Olicia', 'Santa Cruz', '1145678922', 'jc.garcia@email.com', 'profesor', 'Base de Datos', '28456789_dni_frente_1768526376.jpg', '28456789_dni_dorso_1768526376.jpg', 1, 1, '2026-01-15 22:19:36'),
(4, 'Martínez', 'Elena Sofía', '45123456', 'San Martín 456', 'Caleta Olivia', 'Santa Cruz', '2614889900', 'elena.mtz@gmail.com', 'alumno', 'Ingeniería en sistemas', '45123456_dni_frente_1768526743.jpg', '45123456_dni_dorso_1768526743.jpg', 1, 1, '2026-01-15 22:25:43'),
(5, 'Rodríguez', 'Lucas Manuel', '40987654', 'San Martín', 'Caleta Olivia', 'Santa Cruz', '3516778811', 'lucas.rodriguez@gmail.com', 'alumno', 'Analista en sistemas', '40987654_dni_frente_1768526858.jpg', '40987654_dni_dorso_1768526858.jpg', 1, 0, '2026-01-15 22:27:38'),
(6, 'López', 'María Victoria', '22344556', 'San Martín 456', 'Caleta Olivia', 'Santa Cruz', '3875123456', 'mv.lopez@gmail.com', 'profesor', 'Programación Orientada a Objetos', '22344556_dni_frente_1768526961.jpg', '22344556_dni_dorso_1768526961.jpg', 1, 0, '2026-01-15 22:29:21'),
(7, 'Fernández', 'Diego Ariel', '41667788', 'San Martín 456', 'Caleta Olivia', 'Santa Cruz', '2214556677', 'diego.fer@gmail.com', 'alumno', 'Ingeniería en Sistemas', '41667788_dni_frente_1768527120.jpg', '41667788_dni_dorso_1768527120.jpg', 1, 1, '2026-01-15 22:32:00'),
(8, 'Romero', 'Ana Beatriz', '43890123', 'San Martín 456', 'Caleta Olivia', 'Santa Cruz', '1156789012', 'ana.romero@gmail.com', 'alumno', 'Ingeniería en Sistemas', '43890123_dni_frente_1768528294.jpg', '43890123_dni_dorso_1768528294.jpg', 1, 0, '2026-01-15 22:51:34'),
(9, 'Vázquez', 'Gonzalo Javier', '43456112', 'San Martín 456', 'Caleta Olivia', 'Santa Cruz', '3414556677', 'vazquez.gonzalo@gmail.com', 'alumno', 'Ingeniería en Sistemas', '43456112_dni_frente_1768528496.jpg', '43456112_dni_dorso_1768528496.jpg', 1, 1, '2026-01-15 22:54:56'),
(10, 'Sánchez', 'Florencia Milagros', '42123789', 'San Martín', 'Caleta Olivia', 'Santa Cruz', '3816778899', 'flor.sanchez@gmail.com', 'alumno', 'Ingeniería en Sistemas', '42123789_dni_frente_1768528572.jpg', '42123789_dni_dorso_1768528572.jpg', 1, 0, '2026-01-15 22:56:12'),
(11, 'Díaz', 'Roberto Fabián', '25667890', 'San Martín 456', 'Caleta Olivia', 'Santa Cruz', '2994551122', 'r.diaz.consultora@gmail.com', 'alumno', 'Ingeniería en Sistemas', '25667890_dni_frente_1768528651.jpg', '25667890_dni_dorso_1768528651.jpg', 1, 0, '2026-01-15 22:57:31'),
(12, 'Castro', 'Sofía Valentina', '37445566', 'San Martín 456', 'Caleta Olivia', 'Santa Cruz', '2235889900', 'sofia.castro@gmail.com', 'alumno', 'Ingeniería en Sistemas', '37445566_dni_frente_1768528738.jpg', '37445566_dni_dorso_1768528738.jpg', 1, 1, '2026-01-15 22:58:58');

-- --------------------------------------------------------

--
-- Table structure for table `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('administrador','operador','socio') NOT NULL,
  `id_socio` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre_usuario`, `password_hash`, `rol`, `id_socio`, `activo`, `fecha_creacion`) VALUES
(1, 'admin', '$2y$10$8QO/YAQJz2hsn5dEmMZhsear4MP.tMAZgwUrtKuCRZaoQricHcmXu', 'administrador', NULL, 1, '2026-01-05 19:25:49'),
(2, 'operador', '$2y$10$99TdGwth.8hPISmJgoPAnOqK3TnmIO.ds8u6wP3oCf5VqDIiBRv/y', 'operador', NULL, 1, '2026-01-05 19:25:49'),
(3, 'maria.garcia', '$2y$10$XGew0024.gWhU.SgLqrAc.03zX972ND4CN1UG4DsC.N.aSbkzya9S', 'socio', 1, 1, '2026-02-26 22:31:30'),
(4, 'fernandez.ariel', '$2y$10$EZO0X59KpYtPS8ohnCvx3..VKrxjlEpXFQpcevRSPQyfDw8r7NXHK', 'socio', 7, 1, '2026-04-02 19:09:02'),
(5, 'diaz.fabian', '$2y$10$VGyKlQA40IRAhbDKBqlsgOXO/KabER1aCNnG8Eu1yv//rORhgUwJy', 'socio', 11, 1, '2026-04-02 19:13:38'),
(6, 'lopez.maria', '$2y$10$hIt9EYHGs2i05ZSbMMcIiucFIPO/8oC116rbCtNbeqxy9CoudEfdG', 'socio', 6, 1, '2026-04-02 19:14:12');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `auditoria_bajas`
--
ALTER TABLE `auditoria_bajas`
  ADD PRIMARY KEY (`id_auditoria`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `idx_tabla` (`tabla_afectada`),
  ADD KEY `idx_registro` (`id_registro`),
  ADD KEY `idx_fecha` (`fecha_hora`);

--
-- Indexes for table `ejemplares`
--
ALTER TABLE `ejemplares`
  ADD PRIMARY KEY (`id_ejemplar`),
  ADD UNIQUE KEY `codigo_ejemplar` (`codigo_ejemplar`),
  ADD KEY `idx_codigo` (`codigo_ejemplar`),
  ADD KEY `idx_libro` (`id_libro`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indexes for table `libros`
--
ALTER TABLE `libros`
  ADD PRIMARY KEY (`id_libro`),
  ADD UNIQUE KEY `isbn` (`isbn`),
  ADD KEY `idx_isbn` (`isbn`),
  ADD KEY `idx_titulo` (`titulo`),
  ADD KEY `idx_autor` (`autor`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indexes for table `prestamos`
--
ALTER TABLE `prestamos`
  ADD PRIMARY KEY (`id_prestamo`),
  ADD KEY `idx_socio` (`id_socio`),
  ADD KEY `idx_ejemplar` (`id_ejemplar`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_fecha_vencimiento` (`fecha_vencimiento`),
  ADD KEY `idx_fecha_retiro` (`fecha_retiro`);

--
-- Indexes for table `reservas`
--
ALTER TABLE `reservas`
  ADD PRIMARY KEY (`id_reserva`),
  ADD KEY `idx_socio` (`id_socio`),
  ADD KEY `idx_ejemplar` (`id_ejemplar`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_fecha_inicio` (`fecha_inicio`),
  ADD KEY `idx_fecha_fin` (`fecha_fin`);

--
-- Indexes for table `socios`
--
ALTER TABLE `socios`
  ADD PRIMARY KEY (`id_socio`),
  ADD UNIQUE KEY `dni` (`dni`),
  ADD KEY `idx_dni` (`dni`),
  ADD KEY `idx_apellido` (`apellido`),
  ADD KEY `idx_activo` (`activo`);

--
-- Indexes for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  ADD KEY `id_socio` (`id_socio`),
  ADD KEY `idx_usuario` (`nombre_usuario`),
  ADD KEY `idx_rol` (`rol`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `auditoria_bajas`
--
ALTER TABLE `auditoria_bajas`
  MODIFY `id_auditoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `ejemplares`
--
ALTER TABLE `ejemplares`
  MODIFY `id_ejemplar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `libros`
--
ALTER TABLE `libros`
  MODIFY `id_libro` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `prestamos`
--
ALTER TABLE `prestamos`
  MODIFY `id_prestamo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id_reserva` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `socios`
--
ALTER TABLE `socios`
  MODIFY `id_socio` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `auditoria_bajas`
--
ALTER TABLE `auditoria_bajas`
  ADD CONSTRAINT `auditoria_bajas_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Constraints for table `ejemplares`
--
ALTER TABLE `ejemplares`
  ADD CONSTRAINT `ejemplares_ibfk_1` FOREIGN KEY (`id_libro`) REFERENCES `libros` (`id_libro`) ON DELETE CASCADE;

--
-- Constraints for table `prestamos`
--
ALTER TABLE `prestamos`
  ADD CONSTRAINT `prestamos_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id_socio`) ON DELETE CASCADE,
  ADD CONSTRAINT `prestamos_ibfk_2` FOREIGN KEY (`id_ejemplar`) REFERENCES `ejemplares` (`id_ejemplar`) ON DELETE CASCADE;

--
-- Constraints for table `reservas`
--
ALTER TABLE `reservas`
  ADD CONSTRAINT `reservas_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id_socio`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservas_ibfk_2` FOREIGN KEY (`id_ejemplar`) REFERENCES `ejemplares` (`id_ejemplar`) ON DELETE CASCADE;

--
-- Constraints for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`id_socio`) REFERENCES `socios` (`id_socio`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
