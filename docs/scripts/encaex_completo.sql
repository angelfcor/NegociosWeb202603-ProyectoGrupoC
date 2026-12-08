-- =============================================================================
-- ENCAEX Cupos - instalacion completa de la base de datos
--
-- Este archivo es el consolidado de los scripts modulares de esta carpeta:
--     00+01+02+03+04+05+06
--       00_database.sql       crea la base de datos encaex
--       01_security.sql       tablas de seguridad (usuario, roles, funciones, bitacora)
--       02_carretillas.sql    tablas de products, carretilla y carretillaanom
--       03_encaex.sql         tablas de rutas y servicios + columnas de products
--       04_seed.sql           datos de prueba (roles, permisos, usuarios, negocio)
--       05_ordenes_paypal.sql tablas de ordenes (PayPal) y sus permisos
--       06_checkout_integridad.sql ordenes pendientes, snapshots e idempotencia
--
-- Si se modifica un script modular hay que regenerar este consolidado.
-- Codificacion: UTF-8 sin BOM.
-- Uso: mysql -u root -e 'source docs/scripts/encaex_completo.sql'
-- =============================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- 00_database.sql
-- ---------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `encaex` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `encaex`;

-- ---------------------------------------------------------------------------
-- 01_security.sql
-- ---------------------------------------------------------------------------
CREATE TABLE
    `usuario` (
        `usercod` bigint(10) NOT NULL AUTO_INCREMENT,
        `useremail` varchar(80) DEFAULT NULL,
        `username` varchar(80) DEFAULT NULL,
        `userpswd` varchar(128) DEFAULT NULL,
        `userfching` datetime DEFAULT NULL,
        `userpswdest` char(3) DEFAULT NULL,
        `userpswdexp` datetime DEFAULT NULL,
        `userest` char(3) DEFAULT NULL,
        `useractcod` varchar(128) DEFAULT NULL,
        `userpswdchg` varchar(128) DEFAULT NULL,
        `usertipo` char(3) DEFAULT NULL COMMENT 'Tipo de Usuario, Normal, Consultor o Cliente',
        PRIMARY KEY (`usercod`),
        UNIQUE KEY `useremail_UNIQUE` (`useremail`),
        KEY `usertipo` (
            `usertipo`,
            `useremail`,
            `usercod`,
            `userest`
        )
    ) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8;

CREATE TABLE
    `roles` (
        `rolescod` varchar(128) NOT NULL,
        `rolesdsc` varchar(45) DEFAULT NULL,
        `rolesest` char(3) DEFAULT NULL,
        PRIMARY KEY (`rolescod`)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE
    `roles_usuarios` (
        `usercod` bigint(10) NOT NULL,
        `rolescod` varchar(128) NOT NULL,
        `roleuserest` char(3) DEFAULT NULL,
        `roleuserfch` datetime DEFAULT NULL,
        `roleuserexp` datetime DEFAULT NULL,
        PRIMARY KEY (`usercod`, `rolescod`),
        KEY `rol_usuario_key_idx` (`rolescod`),
        CONSTRAINT `rol_usuario_key` FOREIGN KEY (`rolescod`) REFERENCES `roles` (`rolescod`) ON DELETE NO ACTION ON UPDATE NO ACTION,
        CONSTRAINT `usuario_rol_key` FOREIGN KEY (`usercod`) REFERENCES `usuario` (`usercod`) ON DELETE NO ACTION ON UPDATE NO ACTION
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE
    `funciones` (
        `fncod` varchar(255) NOT NULL,
        `fndsc` varchar(255) DEFAULT NULL,
        `fnest` char(3) DEFAULT NULL,
        `fntyp` char(3) DEFAULT NULL,
        PRIMARY KEY (`fncod`)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE
    `funciones_roles` (
        `rolescod` varchar(128) NOT NULL,
        `fncod` varchar(255) NOT NULL,
        `fnrolest` char(3) DEFAULT NULL,
        `fnexp` datetime DEFAULT NULL,
        PRIMARY KEY (`rolescod`, `fncod`),
        KEY `rol_funcion_key_idx` (`fncod`),
        CONSTRAINT `funcion_rol_key` FOREIGN KEY (`rolescod`) REFERENCES `roles` (`rolescod`) ON DELETE NO ACTION ON UPDATE NO ACTION,
        CONSTRAINT `rol_funcion_key` FOREIGN KEY (`fncod`) REFERENCES `funciones` (`fncod`) ON DELETE NO ACTION ON UPDATE NO ACTION
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8;

CREATE TABLE
    `bitacora` (
        `bitacoracod` int(11) NOT NULL AUTO_INCREMENT,
        `bitacorafch` datetime DEFAULT NULL,
        `bitprograma` varchar(255) DEFAULT NULL,
        `bitdescripcion` varchar(255) DEFAULT NULL,
        `bitobservacion` mediumtext,
        `bitTipo` char(3) DEFAULT NULL,
        `bitusuario` bigint(18) DEFAULT NULL,
        PRIMARY KEY (`bitacoracod`)
    ) ENGINE = InnoDB AUTO_INCREMENT = 10 DEFAULT CHARSET = utf8;

-- ---------------------------------------------------------------------------
-- 02_carretillas.sql
-- ---------------------------------------------------------------------------
-- ENCAEX: corregido en carretillaanom -> (1) productId es int(11) como products (la FK con bigint fallaba),
-- (2) el nombre es 'anom' porque asi lo consulta src/Dao/Cart/Cart.php.
CREATE TABLE
    `products` (
        `productId` int(11) NOT NULL AUTO_INCREMENT,
        `productName` varchar(255) NOT NULL,
        `productDescription` text NOT NULL,
        `productPrice` decimal(10, 2) NOT NULL,
        `productImgUrl` varchar(255) NOT NULL,
        `productStock` int(11) NOT NULL DEFAULT 0,
        `productStatus` char(3) NOT NULL,
        PRIMARY KEY (`productId`)
    ) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4;

CREATE TABLE
    `carretilla` (
        `usercod` BIGINT(10) NOT NULL,
        `productId` int(11) NOT NULL,
        `crrctd` INT(5) NOT NULL,
        `crrprc` DECIMAL(12, 2) NOT NULL,
        `crrfching` DATETIME NOT NULL,
        PRIMARY KEY (`usercod`, `productId`),
        INDEX `productId_idx` (`productId` ASC),
        CONSTRAINT `carretilla_user_key` FOREIGN KEY (`usercod`) REFERENCES `usuario` (`usercod`) ON DELETE NO ACTION ON UPDATE NO ACTION,
        CONSTRAINT `carretilla_prd_key` FOREIGN KEY (`productId`) REFERENCES `products` (`productId`) ON DELETE NO ACTION ON UPDATE NO ACTION
    );

CREATE TABLE
    `carretillaanom` (
        `anoncod` varchar(128) NOT NULL,
        `productId` int(11) NOT NULL,
        `crrctd` int(5) NOT NULL,
        `crrprc` decimal(12, 2) NOT NULL,
        `crrfching` datetime NOT NULL,
        PRIMARY KEY (`anoncod`, `productId`),
        KEY `productId_idx` (`productId`),
        CONSTRAINT `carretillaanom_prd_key` FOREIGN KEY (`productId`) REFERENCES `products` (`productId`) ON DELETE NO ACTION ON UPDATE NO ACTION
    );

-- ---------------------------------------------------------------------------
-- 03_encaex.sql
-- ---------------------------------------------------------------------------
USE `encaex`;

-- Rutas: origen y destino de una salida. Ej.: Miami -> San Pedro Sula.
CREATE TABLE
    `rutas` (
        `rutacod` int(11) NOT NULL AUTO_INCREMENT,
        `rutaorigen` varchar(80) NOT NULL,
        `rutadestino` varchar(80) NOT NULL,
        `rutaest` char(3) NOT NULL DEFAULT 'ACT',
        `rutafch` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`rutacod`),
        UNIQUE KEY `ruta_origen_destino_UNIQUE` (`rutaorigen`, `rutadestino`)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Servicios: tipo de servicio que se vende (One Box, Carga consolidada...).
CREATE TABLE
    `servicios` (
        `srvcod` int(11) NOT NULL AUTO_INCREMENT,
        `srvnom` varchar(80) NOT NULL,
        `srvdsc` varchar(255) DEFAULT NULL,
        `srvest` char(3) NOT NULL DEFAULT 'ACT',
        PRIMARY KEY (`srvcod`),
        UNIQUE KEY `srvnom_UNIQUE` (`srvnom`)
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- DECISION DE DISENO: una "salida" ES una fila de `products`.
--   productStock     = libras disponibles (cupo restante)   <- la "capacidad limitada"
--   productCapacidad = libras totales de la salida
--   productPrice     = precio por libra
ALTER TABLE `products`
    ADD COLUMN `productCapacidad` int(11) NOT NULL DEFAULT 0 AFTER `productStock`,
    ADD COLUMN `productSalida` datetime NULL AFTER `productCapacidad`,
    ADD COLUMN `rutacod` int(11) NULL AFTER `productSalida`,
    ADD COLUMN `srvcod` int(11) NULL AFTER `rutacod`,
    ADD KEY `products_ruta_idx` (`rutacod`),
    ADD KEY `products_srv_idx` (`srvcod`),
    ADD CONSTRAINT `products_ruta_key` FOREIGN KEY (`rutacod`) REFERENCES `rutas` (`rutacod`) ON DELETE NO ACTION ON UPDATE NO ACTION,
    ADD CONSTRAINT `products_srv_key` FOREIGN KEY (`srvcod`) REFERENCES `servicios` (`srvcod`) ON DELETE NO ACTION ON UPDATE NO ACTION;

-- ---------------------------------------------------------------------------
-- 04_seed.sql
-- ---------------------------------------------------------------------------
-- ENCAEX Cupos: datos de prueba. TODOS LOS DATOS SON INVENTADOS (precios, capacidades, fechas).
SET NAMES utf8mb4;
USE `encaex`;

-- ---------------------------------------------------------------------------
-- Seguridad (RBAC): roles -> funciones -> usuarios
-- ---------------------------------------------------------------------------
INSERT INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`) VALUES
    ('administrador', 'Administra rutas, servicios y salidas', 'ACT'),
    ('cliente', 'Cliente que reserva cupos', 'ACT');

-- fncod de un controlador = nombre completo de su clase (con namespace). Tipo CTR.
-- fncod de un item del menu = el "id" en nav.config.json. Tipo MNU.
-- Cada modulo nuevo agrega aqui sus funciones (ver CONTRIBUTING.md).
--
-- CONVENCION POR MODULO (7 filas): <Modulo>List, <Modulo>Form, INS, DSP, UPD, DEL y Menu_<Modulo>.
-- Las 4 de INS/DSP/UPD/DEL controlan los botones "Nuevo", "Ver", "Editar" y "Eliminar"
-- de la lista. Si falta alguna, ese boton no aparece (ver Controllers\<Modulo>\<Modulo>List.php).
INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Controllers\\Rutas\\RutasList', 'Lista de rutas', 'ACT', 'CTR'),
    ('Controllers\\Rutas\\RutasForm', 'Formulario de rutas', 'ACT', 'CTR'),
    ('Controllers\\Rutas\\INS', 'Crear ruta', 'ACT', 'CTR'),
    ('Controllers\\Rutas\\DSP', 'Ver ruta', 'ACT', 'CTR'),
    ('Controllers\\Rutas\\UPD', 'Editar ruta', 'ACT', 'CTR'),
    ('Controllers\\Rutas\\DEL', 'Eliminar ruta', 'ACT', 'CTR'),
    ('Menu_Rutas', 'Menu: Rutas', 'ACT', 'MNU');

INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`) VALUES
    ('administrador', 'Controllers\\Rutas\\RutasList', 'ACT', NULL),
    ('administrador', 'Controllers\\Rutas\\RutasForm', 'ACT', NULL),
    ('administrador', 'Controllers\\Rutas\\INS', 'ACT', NULL),
    ('administrador', 'Controllers\\Rutas\\DSP', 'ACT', NULL),
    ('administrador', 'Controllers\\Rutas\\UPD', 'ACT', NULL),
    ('administrador', 'Controllers\\Rutas\\DEL', 'ACT', NULL),
    ('administrador', 'Menu_Rutas', 'ACT', NULL);

-- ---------------------------------------------------------------------------
-- Permisos del modulo de Servicios
-- ---------------------------------------------------------------------------
INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Controllers\\Servicios\\ServiciosList', 'Lista de servicios', 'ACT', 'CTR'),
    ('Controllers\\Servicios\\ServiciosForm', 'Formulario de servicios', 'ACT', 'CTR'),
    ('Controllers\\Servicios\\INS', 'Crear servicio', 'ACT', 'CTR'),
    ('Controllers\\Servicios\\DSP', 'Ver servicio', 'ACT', 'CTR'),
    ('Controllers\\Servicios\\UPD', 'Editar servicio', 'ACT', 'CTR'),
    ('Controllers\\Servicios\\DEL', 'Eliminar servicio', 'ACT', 'CTR'),
    ('Menu_Servicios', 'Menu: Servicios', 'ACT', 'MNU');

INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`) VALUES
    ('administrador', 'Controllers\\Servicios\\ServiciosList', 'ACT', NULL),
    ('administrador', 'Controllers\\Servicios\\ServiciosForm', 'ACT', NULL),
    ('administrador', 'Controllers\\Servicios\\INS', 'ACT', NULL),
    ('administrador', 'Controllers\\Servicios\\DSP', 'ACT', NULL),
    ('administrador', 'Controllers\\Servicios\\UPD', 'ACT', NULL),
    ('administrador', 'Controllers\\Servicios\\DEL', 'ACT', NULL),
    ('administrador', 'Menu_Servicios', 'ACT', NULL);

-- ---------------------------------------------------------------------------
-- Permisos del modulo de Salidas (el CRUD se hace sobre la tabla products)
-- ---------------------------------------------------------------------------
INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Controllers\\Productos\\ProductosList', 'Lista de salidas', 'ACT', 'CTR'),
    ('Controllers\\Productos\\ProductosForm', 'Formulario de salidas', 'ACT', 'CTR'),
    ('Controllers\\Productos\\INS', 'Crear salida', 'ACT', 'CTR'),
    ('Controllers\\Productos\\DSP', 'Ver salida', 'ACT', 'CTR'),
    ('Controllers\\Productos\\UPD', 'Editar salida', 'ACT', 'CTR'),
    ('Controllers\\Productos\\DEL', 'Eliminar salida', 'ACT', 'CTR'),
    ('Menu_Productos', 'Menu: Salidas', 'ACT', 'MNU');

INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`) VALUES
    ('administrador', 'Controllers\\Productos\\ProductosList', 'ACT', NULL),
    ('administrador', 'Controllers\\Productos\\ProductosForm', 'ACT', NULL),
    ('administrador', 'Controllers\\Productos\\INS', 'ACT', NULL),
    ('administrador', 'Controllers\\Productos\\DSP', 'ACT', NULL),
    ('administrador', 'Controllers\\Productos\\UPD', 'ACT', NULL),
    ('administrador', 'Controllers\\Productos\\DEL', 'ACT', NULL),
    ('administrador', 'Menu_Productos', 'ACT', NULL);

-- ---------------------------------------------------------------------------
-- Permisos del area de reservas (ROL CLIENTE).
-- El administrador no tiene carretilla ni ordenes: su rol es gestionar rutas,
-- servicios y salidas (los CRUD). El catalogo le queda disponible en modo
-- consulta: puede abrirlo por URL, pero sin agregar libras ni pagar.
-- ---------------------------------------------------------------------------
INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Menu_Catalogo', 'Menu: Salidas Disponibles', 'ACT', 'MNU'),
    ('Menu_Cart', 'Menu: Mi Carretilla', 'ACT', 'MNU'),
    ('Menu_Ordenes', 'Menu: Mis Ordenes', 'ACT', 'MNU'),
    ('Controllers\\Checkout\\Ordenes', 'Historial de ordenes del cliente', 'ACT', 'CTR');

INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`) VALUES
    ('cliente', 'Menu_Catalogo', 'ACT', NULL),
    ('cliente', 'Menu_Cart', 'ACT', NULL),
    ('cliente', 'Menu_Ordenes', 'ACT', NULL),
    ('cliente', 'Controllers\\Checkout\\Ordenes', 'ACT', NULL);

-- Usuarios de prueba. Las contrasenas dependen de PWD_HASH=ChangeThisSecretAsap en parameters.env.
--   admin@encaex.test    /  Admin#2026x
--   cliente@encaex.test  /  Cliente#2026x
INSERT INTO `usuario`
    (`useremail`, `username`, `userpswd`, `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`, `userpswdchg`, `usertipo`)
VALUES
    ('admin@encaex.test', 'Admin ENCAEX', '$2y$10$4cGwfEhUTmo5ki.dIWHhy.ZJszYhDALg37eLWXLWr7dnkBDSQKJ4O', NOW(), 'ACT', '2030-01-01', 'ACT', 'seed-admin', NOW(), 'ADM'),
    ('cliente@encaex.test', 'Cliente Demo', '$2y$10$RczY2H3z7dgv9UZbz1qeU.kIe09KFvjPOeqRmjM.H4ZCi2./eFlei', NOW(), 'ACT', '2030-01-01', 'ACT', 'seed-cliente', NOW(), 'PBL');

INSERT INTO `roles_usuarios` (`usercod`, `rolescod`, `roleuserest`, `roleuserfch`, `roleuserexp`)
SELECT `usercod`, 'administrador', 'ACT', NOW(), NULL FROM `usuario` WHERE `useremail` = 'admin@encaex.test';
INSERT INTO `roles_usuarios` (`usercod`, `rolescod`, `roleuserest`, `roleuserfch`, `roleuserexp`)
SELECT `usercod`, 'cliente', 'ACT', NOW(), NULL FROM `usuario` WHERE `useremail` = 'cliente@encaex.test';

-- ---------------------------------------------------------------------------
-- Negocio: rutas, servicios y salidas (salida = fila de products)
-- ---------------------------------------------------------------------------
INSERT INTO `rutas` (`rutacod`, `rutaorigen`, `rutadestino`, `rutaest`) VALUES
    (1, 'Miami', 'San Pedro Sula', 'ACT'),
    (2, 'Miami', 'Tegucigalpa', 'ACT'),
    (3, 'San Pedro Sula', 'Tegucigalpa', 'ACT');

INSERT INTO `servicios` (`srvcod`, `srvnom`, `srvdsc`, `srvest`) VALUES
    (1, 'One Box', 'Reempaque: tus compras en linea consolidadas en una sola caja.', 'ACT'),
    (2, 'Carga consolidada', 'Carga comercial consolidada con apoyo en el proceso aduanal.', 'ACT'),
    (3, 'Distribucion nacional', 'Carga puerta a puerta entre ciudades de Honduras.', 'ACT');

-- 12 salidas = 3 servicios/rutas x 4 fechas futuras, generadas al importar.
-- productStock = libras disponibles; productCapacidad = libras totales; productPrice = USD por libra.
INSERT INTO `products`
    (`productName`, `productDescription`, `productPrice`, `productImgUrl`, `productStock`, `productCapacidad`, `productSalida`, `rutacod`, `srvcod`, `productStatus`)
VALUES
    ('One Box · Miami → San Pedro Sula', 'Salida semanal de One Box.', 2.50, 'public/imgs/hero/1.jpg', 520, 800, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL 18 HOUR), 1, 1, 'ACT'),
    ('One Box · Miami → San Pedro Sula', 'Salida semanal de One Box.', 2.50, 'public/imgs/hero/1.jpg', 800, 800, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 14 DAY), INTERVAL 18 HOUR), 1, 1, 'ACT'),
    ('One Box · Miami → San Pedro Sula', 'Salida semanal de One Box.', 2.50, 'public/imgs/hero/1.jpg', 800, 800, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 21 DAY), INTERVAL 18 HOUR), 1, 1, 'ACT'),
    ('One Box · Miami → San Pedro Sula', 'Salida semanal de One Box.', 2.50, 'public/imgs/hero/1.jpg', 800, 800, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 28 DAY), INTERVAL 18 HOUR), 1, 1, 'ACT'),
    ('Carga consolidada · Miami → Tegucigalpa', 'Salida semanal de carga consolidada.', 1.90, 'public/imgs/hero/2.jpg', 0, 2000, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL 20 HOUR), 2, 2, 'ACT'),
    ('Carga consolidada · Miami → Tegucigalpa', 'Salida semanal de carga consolidada.', 1.90, 'public/imgs/hero/2.jpg', 1350, 2000, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 14 DAY), INTERVAL 20 HOUR), 2, 2, 'ACT'),
    ('Carga consolidada · Miami → Tegucigalpa', 'Salida semanal de carga consolidada.', 1.90, 'public/imgs/hero/2.jpg', 2000, 2000, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 21 DAY), INTERVAL 20 HOUR), 2, 2, 'ACT'),
    ('Carga consolidada · Miami → Tegucigalpa', 'Salida semanal de carga consolidada.', 1.90, 'public/imgs/hero/2.jpg', 2000, 2000, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 28 DAY), INTERVAL 20 HOUR), 2, 2, 'ACT'),
    ('Distribucion nacional · San Pedro Sula → Tegucigalpa', 'Salida de carga nacional.', 0.85, 'public/imgs/hero/3.jpg', 1100, 1500, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 7 DAY), INTERVAL 7 HOUR), 3, 3, 'ACT'),
    ('Distribucion nacional · San Pedro Sula → Tegucigalpa', 'Salida de carga nacional.', 0.85, 'public/imgs/hero/3.jpg', 1500, 1500, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 14 DAY), INTERVAL 7 HOUR), 3, 3, 'ACT'),
    ('Distribucion nacional · San Pedro Sula → Tegucigalpa', 'Salida de carga nacional.', 0.85, 'public/imgs/hero/3.jpg', 1500, 1500, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 21 DAY), INTERVAL 7 HOUR), 3, 3, 'ACT'),
    ('Distribucion nacional · San Pedro Sula → Tegucigalpa', 'Salida de carga nacional.', 0.85, 'public/imgs/hero/3.jpg', 1500, 1500, DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 28 DAY), INTERVAL 7 HOUR), 3, 3, 'ACT');

-- ---------------------------------------------------------------------------
-- 05_ordenes_paypal.sql
-- ---------------------------------------------------------------------------
USE `encaex`;

-- Ordenes de reserva de cupo pagadas con PayPal
CREATE TABLE IF NOT EXISTS `ordenes` (
    `ordencod` bigint(12) NOT NULL AUTO_INCREMENT,
    `usercod` bigint(10) NOT NULL,
    `ordenfch` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `ordentotal` decimal(12, 2) NOT NULL,
    `ordenmoneda` varchar(10) NOT NULL DEFAULT 'USD',
    `ordenest` varchar(20) NOT NULL DEFAULT 'PENDIENTE',
    `paypal_order_id` varchar(128) DEFAULT NULL,
    `paypal_capture_id` varchar(128) DEFAULT NULL,
    `paypal_payer_email` varchar(120) DEFAULT NULL,
    `paypal_raw` mediumtext DEFAULT NULL,
    PRIMARY KEY (`ordencod`),
    UNIQUE KEY `paypal_order_id_UNIQUE` (`paypal_order_id`),
    KEY `ordenes_user_idx` (`usercod`),
    CONSTRAINT `ordenes_user_key` FOREIGN KEY (`usercod`) REFERENCES `usuario` (`usercod`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `ordenes_detalle` (
    `ordendetcod` bigint(12) NOT NULL AUTO_INCREMENT,
    `ordencod` bigint(12) NOT NULL,
    `productId` int(11) NOT NULL,
    `cantidad` int(11) NOT NULL,
    `precio_unitario` decimal(12, 2) NOT NULL,
    `subtotal` decimal(12, 2) NOT NULL,
    PRIMARY KEY (`ordendetcod`),
    KEY `ordendet_orden_idx` (`ordencod`),
    KEY `ordendet_prod_idx` (`productId`),
    CONSTRAINT `ordendet_orden_key` FOREIGN KEY (`ordencod`) REFERENCES `ordenes` (`ordencod`) ON DELETE CASCADE ON UPDATE NO ACTION,
    CONSTRAINT `ordendet_prod_key` FOREIGN KEY (`productId`) REFERENCES `products` (`productId`) ON DELETE NO ACTION ON UPDATE NO ACTION
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Permisos de menu y checkout del ROL CLIENTE.
-- El administrador no reserva cupos: el area de carretilla, pago y ordenes es del cliente.
INSERT IGNORE INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Menu_Catalogo', 'Menu: Salidas Disponibles', 'ACT', 'MNU'),
    ('Menu_Cart', 'Menu: Mi Carretilla', 'ACT', 'MNU'),
    ('Menu_Ordenes', 'Menu: Mis Ordenes', 'ACT', 'MNU'),
    ('Controllers\\Checkout\\Ordenes', 'Historial de ordenes del cliente', 'ACT', 'CTR');

INSERT IGNORE INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`) VALUES
    ('cliente', 'Menu_Catalogo', 'ACT', NULL),
    ('cliente', 'Menu_Cart', 'ACT', NULL),
    ('cliente', 'Menu_Ordenes', 'ACT', NULL),
    ('cliente', 'Controllers\\Checkout\\Ordenes', 'ACT', NULL);

-- ---------------------------------------------------------------------------
-- 06_checkout_integridad.sql
-- ---------------------------------------------------------------------------
SET NAMES utf8mb4;
USE `encaex`;

-- Checkout durable: instantanea de carretilla, idempotencia y conciliacion.
ALTER TABLE `ordenes`
    ADD COLUMN `checkout_uuid` varchar(32) DEFAULT NULL AFTER `ordenest`,
    ADD COLUMN `expires_at` datetime DEFAULT NULL AFTER `checkout_uuid`,
    ADD COLUMN `conciliacion_msg` varchar(255) DEFAULT NULL AFTER `paypal_raw`,
    ADD UNIQUE KEY `ordenes_checkout_uuid_UNIQUE` (`checkout_uuid`),
    ADD UNIQUE KEY `paypal_capture_id_UNIQUE` (`paypal_capture_id`),
    ADD KEY `ordenes_estado_expira_idx` (`ordenest`, `expires_at`);

ALTER TABLE `ordenes_detalle`
    ADD COLUMN `productName` varchar(255) DEFAULT NULL AFTER `productId`,
    ADD COLUMN `productSalida` datetime DEFAULT NULL AFTER `productName`,
    ADD COLUMN `rutaorigen` varchar(255) DEFAULT NULL AFTER `productSalida`,
    ADD COLUMN `rutadestino` varchar(255) DEFAULT NULL AFTER `rutaorigen`,
    ADD COLUMN `srvnom` varchar(255) DEFAULT NULL AFTER `rutadestino`;

-- Las ordenes antiguas conservan una instantanea aunque luego cambie el catalogo.
UPDATE `ordenes_detalle` d
INNER JOIN `products` p ON d.productId = p.productId
LEFT JOIN `rutas` r ON p.rutacod = r.rutacod
LEFT JOIN `servicios` s ON p.srvcod = s.srvcod
SET d.productName = p.productName,
    d.productSalida = p.productSalida,
    d.rutaorigen = r.rutaorigen,
    d.rutadestino = r.rutadestino,
    d.srvnom = s.srvnom;

-- Una fila autenticada solo puede pertenecer a un checkout activo.
ALTER TABLE `carretilla`
    ADD COLUMN `checkout_uuid` varchar(32) DEFAULT NULL AFTER `crrfching`,
    ADD KEY `carretilla_checkout_idx` (`checkout_uuid`),
    ADD KEY `carretilla_fecha_idx` (`crrfching`);

ALTER TABLE `carretilla` ENGINE = InnoDB;
ALTER TABLE `carretillaanom` ENGINE = InnoDB;
ALTER TABLE `carretillaanom`
    ADD KEY `carretillaanom_fecha_idx` (`crrfching`);
