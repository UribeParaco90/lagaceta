-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 11-05-2026 a las 23:51:06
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
-- Base de datos: `lagaceta`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `articulos`
--

CREATE TABLE `articulos` (
  `id` int(11) NOT NULL,
  `titulo` varchar(300) NOT NULL,
  `contenido` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `categoria` varchar(50) NOT NULL,
  `estado` enum('borrador','publicado') NOT NULL DEFAULT 'borrador',
  `autor_id` int(11) NOT NULL,
  `publicado_en` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `articulos`
--

INSERT INTO `articulos` (`id`, `titulo`, `contenido`, `foto`, `categoria`, `estado`, `autor_id`, `publicado_en`, `creado_en`) VALUES
(1, 'EL COMIENZO DE LA CARRERA DEL EXITO', 'Esta historia comienza desde los inicios del 2024 con 4 jóvenes (Evelio Restrepo, Brandon García, Miguel Ángel Rojas) estudiantes del Hernán Villa Baena ubicado en el barrio Goretti del Municipio de Bello. \r\nEstos estudiantes habían participado en varias ferias de la ciencia de la institución, una de ellas fue las que los posiciono en su carrera como programadores. Habían desarrollado video juegos, uno de ellos el icónico Mario Bros. Lo que diferenciaba a este video juego, es que estaba hecho con una placa Microbit que esta tenia censores de movimiento (Para donde se movía la placa, se movía su personaje)  también, su \"lenguaje de programación\" que no era muy convencional (Scrath). Gracias este innovador proyecto, representaron a su institución en la feria de la ciencia municipal. No ganaron, pero se fueron felices de su logro, lo que un año después, por su compromiso y su conocimiento a la tecnología, se les otorgo un puesto en la técnica de programación de software en el Sena. Todo esto fue gracias a la coordinadora, a sus dos profesores de informática (Stiven Foronda y Julio Negrete) quienes en todo momento apoyaron a estos jóvenes. \r\n\r\nEn 2025, estos estudiantes, lograron construir uno de los mejores proyectos de su media técnica (Laborium) uno de los proyectos mas ambiciosos, y mas complejos en toda su ficha. Se graduaron con honores, y Evelio Restrepo recibió el premio al mejor bachiller media técnica. Hoy en día, es el desarrollador de este diario.', 'articulo_1778535670_6a024cf6225d3.jpg', 'Opinión', 'publicado', 4, '2026-05-11 16:29:04', '2026-05-11 16:29:04');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `rol` enum('admin','periodista') NOT NULL DEFAULT 'periodista',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `username`, `password`, `email`, `foto`, `rol`, `activo`, `creado_en`) VALUES
(1, 'Administrador', 'admin', '$2y$10$YvLgEfTwGs21Xmmj.JoyXOcJDRKHzJK.yCpy22dVVKH9aUCMBORt6', NULL, NULL, 'admin', 1, '2026-05-04 16:21:03'),
(2, 'María García', 'mgarcia', '$2y$10$YvLgEfTwGs21Xmmj.JoyXOcJDRKHzJK.yCpy22dVVKH9aUCMBORt6', 'mgarcia@lagaceta.co', NULL, 'periodista', 1, '2026-05-04 16:21:03'),
(3, 'Carlos Ruiz', 'cruiz', '$2y$10$YvLgEfTwGs21Xmmj.JoyXOcJDRKHzJK.yCpy22dVVKH9aUCMBORt6', 'cruiz@lagaceta.co', NULL, 'periodista', 1, '2026-05-04 16:21:03'),
(4, 'Evelio Restrepo Marín', '@evelio', '$2y$10$B.aza.rsZMRJAL4xo6gTd.Ti/.Oub4nS7Rr15iOQf.jCvHTPOXii2', 'eve007r@gmail.com', NULL, 'periodista', 1, '2026-05-11 15:37:04');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `articulos`
--
ALTER TABLE `articulos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `autor_id` (`autor_id`);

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
-- AUTO_INCREMENT de la tabla `articulos`
--
ALTER TABLE `articulos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `articulos`
--
ALTER TABLE `articulos`
  ADD CONSTRAINT `articulos_ibfk_1` FOREIGN KEY (`autor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
