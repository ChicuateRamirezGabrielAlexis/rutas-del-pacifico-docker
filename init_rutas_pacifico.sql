-- MySQL dump 10.13  Distrib 8.2.0, for Linux (x86_64)
--
-- Host: localhost    Database: rutas_pacifico
-- ------------------------------------------------------
-- Server version	8.2.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `rutas_pacifico`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `rutas_pacifico` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `rutas_pacifico`;

--
-- Table structure for table `consultas_chat`
--

DROP TABLE IF EXISTS `consultas_chat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultas_chat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre_usuario` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tema` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mensaje` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('pendiente','atendido') COLLATE utf8mb4_unicode_ci DEFAULT 'pendiente',
  `creado_en` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_chat_estado_fecha` (`estado`,`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `consultas_chat`
--

LOCK TABLES `consultas_chat` WRITE;
/*!40000 ALTER TABLE `consultas_chat` DISABLE KEYS */;
/*!40000 ALTER TABLE `consultas_chat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contactos`
--

DROP TABLE IF EXISTS `contactos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contactos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sucursal_id` int DEFAULT NULL,
  `mensaje` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `creado_en` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contactos_fecha` (`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contactos`
--

LOCK TABLES `contactos` WRITE;
/*!40000 ALTER TABLE `contactos` DISABLE KEYS */;
/*!40000 ALTER TABLE `contactos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `miembros`
--

DROP TABLE IF EXISTS `miembros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `miembros` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `puesto` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `departamento` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sucursal_id` int NOT NULL,
  `correo` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `idx_miembros_sucursal_dep` (`sucursal_id`,`departamento`),
  CONSTRAINT `fk_miembro_sucursal` FOREIGN KEY (`sucursal_id`) REFERENCES `sucursales` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `miembros`
--

LOCK TABLES `miembros` WRITE;
/*!40000 ALTER TABLE `miembros` DISABLE KEYS */;
INSERT INTO `miembros` VALUES (1,'Carlos Mendoza','Director General','Dirección',1,'cmendoza@rutaspacifico.mx',1),(2,'Laura Salazar','Coordinadora de Operaciones','Operaciones',1,'lsalazar@rutaspacifico.mx',1),(3,'Jorge Lizárraga','Jefe de Almacén y Carga','Almacén',2,'jlizarraga@rutaspacifico.mx',1),(4,'Sofía Quintero','Supervisora de Rutas Regionales','Logística y Rutas',2,'squintero@rutaspacifico.mx',1),(5,'Miguel Beltrán','Líder de Atención a Clientes','Atención a Clientes',3,'mbeltran@rutaspacifico.mx',1),(6,'Elena Ríos','Especialista en Rastreo y Soporte','Atención a Clientes',1,'erios@rutaspacifico.mx',1);
/*!40000 ALTER TABLE `miembros` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservaciones`
--

DROP TABLE IF EXISTS `reservaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reservaciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `folio` varchar(25) NOT NULL,
  `ruta_id` int NOT NULL,
  `pasajero_nombre` varchar(120) NOT NULL,
  `pasajero_correo` varchar(120) NOT NULL,
  `fecha_viaje` date NOT NULL,
  `pasajeros` int NOT NULL DEFAULT '1',
  `total_mxn` decimal(10,2) NOT NULL,
  `creado_en` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `folio` (`folio`),
  KEY `fk_res_ruta` (`ruta_id`),
  CONSTRAINT `fk_res_ruta` FOREIGN KEY (`ruta_id`) REFERENCES `rutas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservaciones`
--

LOCK TABLES `reservaciones` WRITE;
/*!40000 ALTER TABLE `reservaciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `reservaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rutas`
--

DROP TABLE IF EXISTS `rutas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rutas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) NOT NULL,
  `origen` varchar(80) NOT NULL,
  `destino` varchar(80) NOT NULL,
  `categoria` enum('Ejecutivo','Primera Clase','Turismo','Express') NOT NULL,
  `horarios` varchar(120) NOT NULL,
  `duracion` varchar(40) NOT NULL,
  `tarifa_mxn` decimal(8,2) NOT NULL,
  `asientos_disponibles` int NOT NULL DEFAULT '32',
  `activa` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rutas`
--

LOCK TABLES `rutas` WRITE;
/*!40000 ALTER TABLE `rutas` DISABLE KEYS */;
INSERT INTO `rutas` VALUES (1,'RP-101','Mazatlán','Culiacán','Ejecutivo','06:30, 10:00, 14:30, 19:00','2h 40m',420.00,28,1),(2,'RP-105','Mazatlán','Guadalajara','Primera Clase','08:00, 21:30, 23:00','6h 15m',890.00,19,1),(3,'RP-204','Culiacán','Los Mochis','Express','07:00, 12:00, 17:30','2h 30m',390.00,34,1),(4,'RP-308','Mazatlán','Tepic','Turismo','09:00, 15:00, 20:00','3h 50m',510.00,24,1),(5,'RP-412','Los Mochis','Guadalajara','Ejecutivo','18:30, 21:00','11h 00m',1350.00,14,1);
/*!40000 ALTER TABLE `rutas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sucursales`
--

DROP TABLE IF EXISTS `sucursales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sucursales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciudad` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `horario` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mapa_url` text COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sucursales`
--

LOCK TABLES `sucursales` WRITE;
/*!40000 ALTER TABLE `sucursales` DISABLE KEYS */;
INSERT INTO `sucursales` VALUES (1,'Matriz Mazatlán','Av. Ejército Mexicano 1204, Col. Centro','Mazatlán, Sin.','Lun - Sáb: 8:00 AM - 7:00 PM','https://www.openstreetmap.org/export/embed.html?bbox=-106.4300%2C23.2000%2C-106.4000%2C23.2250&layer=mapnik'),(2,'Centro Operativo Culiacán','Blvd. Pedro Infante 2450, Desarrollo Urbano Tres Ríos','Culiacán, Sin.','Lun - Sáb: 8:00 AM - 7:00 PM','https://www.openstreetmap.org/export/embed.html?bbox=-107.4200%2C24.7900%2C-107.3900%2C24.8150&layer=mapnik'),(3,'Terminal Logística Los Mochis','Blvd. Rosendo G. Castro 890 Pte.','Los Mochis, Sin.','Lun - Vie: 8:30 AM - 6:00 PM','https://www.openstreetmap.org/export/embed.html?bbox=-109.0100%2C25.7800%2C-108.9800%2C25.8050&layer=mapnik');
/*!40000 ALTER TABLE `sucursales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `terminales`
--

DROP TABLE IF EXISTS `terminales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `terminales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `ciudad` varchar(80) NOT NULL,
  `estado` varchar(60) NOT NULL,
  `direccion` varchar(180) NOT NULL,
  `telefono` varchar(30) NOT NULL,
  `horario` varchar(90) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `terminales`
--

LOCK TABLES `terminales` WRITE;
/*!40000 ALTER TABLE `terminales` DISABLE KEYS */;
INSERT INTO `terminales` VALUES (1,'Terminal Central Pacífico Mazatlán','Mazatlán','Sinaloa','Av. Ejército Mexicano 2010, Col. Palos Prietos','669-981-4400','05:00 - 23:30 hrs'),(2,'Central Milenio Culiacán','Culiacán','Sinaloa','Blvd. Alfonso G. Calderón 3120, Desarrollo Urbano Tres Ríos','667-714-8800','05:00 - 23:30 hrs'),(3,'Terminal Ejecutiva Los Mochis','Los Mochis','Sinaloa','Blvd. Antonio Rosales 840 Sur, Centro','668-812-3500','05:30 - 22:30 hrs'),(4,'Módulo Zapopan / Guadalajara','Guadalajara','Jalisco','Av. Vallarta 5400, Col. Jardines Universidad','333-629-7100','06:00 - 23:00 hrs');
/*!40000 ALTER TABLE `terminales` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-03  6:54:51
