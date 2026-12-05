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

-- Permisos de menu y checkout para cliente y administrador
INSERT IGNORE INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Menu_Catalogo', 'Menu: Salidas Disponibles', 'ACT', 'MNU'),
    ('Menu_Cart', 'Menu: Mi Carretilla', 'ACT', 'MNU'),
    ('Menu_Ordenes', 'Menu: Mis Ordenes', 'ACT', 'MNU'),
    ('Controllers\\Checkout\\Ordenes', 'Historial de ordenes del cliente', 'ACT', 'CTR');

INSERT IGNORE INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`, `fnexp`) VALUES
    ('cliente', 'Menu_Catalogo', 'ACT', NULL),
    ('cliente', 'Menu_Cart', 'ACT', NULL),
    ('cliente', 'Menu_Ordenes', 'ACT', NULL),
    ('cliente', 'Controllers\\Checkout\\Ordenes', 'ACT', NULL),
    ('administrador', 'Menu_Catalogo', 'ACT', NULL),
    ('administrador', 'Menu_Cart', 'ACT', NULL),
    ('administrador', 'Menu_Ordenes', 'ACT', NULL),
    ('administrador', 'Controllers\\Checkout\\Ordenes', 'ACT', NULL);
