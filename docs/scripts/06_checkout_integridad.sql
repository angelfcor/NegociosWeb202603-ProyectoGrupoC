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
