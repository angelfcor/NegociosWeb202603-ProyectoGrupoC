<?php

namespace Dao\Cart;

class Cart extends \Dao\Table
{
    public static function getProductosDisponibles()
    {
        $sqlAllProductosActivos = "SELECT * from products where productStatus in ('ACT');";
        $productosDisponibles = self::obtenerRegistros($sqlAllProductosActivos, array());

        $deltaAutorizada = \Utilities\Cart\CartFns::getAuthTimeDelta();
        $sqlCarretillaAutorizada = "select productId, sum(crrctd) as reserved
            from carretilla where TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta
            group by productId;";
        $prodsCarretillaAutorizada = self::obtenerRegistros(
            $sqlCarretillaAutorizada,
            array("delta" => $deltaAutorizada)
        );
        $deltaNAutorizada = \Utilities\Cart\CartFns::getUnAuthTimeDelta();
        $sqlCarretillaNAutorizada = "select productId, sum(crrctd) as reserved
            from carretillaanom where TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta
            group by productId;";
        $prodsCarretillaNAutorizada = self::obtenerRegistros(
            $sqlCarretillaNAutorizada,
            array("delta" => $deltaNAutorizada)
        );
        $productosCurados = array();
        foreach ($productosDisponibles as $producto) {
            if (!isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]] = $producto;
            }
        }
        foreach ($prodsCarretillaAutorizada as $producto) {
            if (isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]]["productStock"] -= $producto["reserved"];
            }
        }
        foreach ($prodsCarretillaNAutorizada as $producto) {
            if (isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]]["productStock"] -= $producto["reserved"];
            }
        }
        return $productosCurados;
    }

    public static function getProductoDisponible($productId)
    {
        $sqlAllProductosActivos = "SELECT * from products where productStatus in ('ACT') and productId=:productId;";
        $productosDisponibles = self::obtenerRegistros($sqlAllProductosActivos, array("productId" => $productId));

        $deltaAutorizada = \Utilities\Cart\CartFns::getAuthTimeDelta();
        $sqlCarretillaAutorizada = "select productId, sum(crrctd) as reserved
            from carretilla where productId=:productId and TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta
            group by productId;";
        $prodsCarretillaAutorizada = self::obtenerRegistros(
            $sqlCarretillaAutorizada,
            array("productId" => $productId, "delta" => $deltaAutorizada)
        );
        $deltaNAutorizada = \Utilities\Cart\CartFns::getUnAuthTimeDelta();
        $sqlCarretillaNAutorizada = "select productId, sum(crrctd) as reserved
            from carretillaanom where productId = :productId and TIME_TO_SEC(TIMEDIFF(now(), crrfching)) <= :delta
            group by productId;";
        $prodsCarretillaNAutorizada = self::obtenerRegistros(
            $sqlCarretillaNAutorizada,
            array("productId" => $productId, "delta" => $deltaNAutorizada)
        );
        $productosCurados = array();
        foreach ($productosDisponibles as $producto) {
            if (!isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]] = $producto;
            }
        }
        foreach ($prodsCarretillaAutorizada as $producto) {
            if (isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]]["productStock"] -= $producto["reserved"];
            }
        }
        foreach ($prodsCarretillaNAutorizada as $producto) {
            if (isset($productosCurados[$producto["productId"]])) {
                $productosCurados[$producto["productId"]]["productStock"] -= $producto["reserved"];
            }
        }
        return $productosCurados;
    }

    public static function getProducto($productId)
    {
        $sqlAllProductosActivos = "SELECT * from products where productId=:productId;";
        return self::obtenerRegistros($sqlAllProductosActivos, array("productId" => $productId));
    }

    private static function getReservedMap(?int $excludeUserId = null, ?string $excludeAnonId = null): array
    {
        $reserved = [];
        $deltaAuth = \Utilities\Cart\CartFns::getAuthTimeDelta();
        $deltaAnon = \Utilities\Cart\CartFns::getUnAuthTimeDelta();

        $sqlAuth = "SELECT productId, SUM(crrctd) AS reserved
            FROM carretilla
            WHERE TIMESTAMPDIFF(SECOND, crrfching, NOW()) <= :delta";
        $paramsAuth = ["delta" => $deltaAuth];
        if ($excludeUserId !== null && $excludeUserId > 0) {
            $sqlAuth .= " AND usercod <> :excludeUser";
            $paramsAuth["excludeUser"] = $excludeUserId;
        }
        $sqlAuth .= " GROUP BY productId";
        foreach (self::obtenerRegistros($sqlAuth, $paramsAuth) as $row) {
            $pid = (int) $row["productId"];
            $reserved[$pid] = ($reserved[$pid] ?? 0) + (int) $row["reserved"];
        }

        $sqlAnon = "SELECT productId, SUM(crrctd) AS reserved
            FROM carretillaanom
            WHERE TIMESTAMPDIFF(SECOND, crrfching, NOW()) <= :delta";
        $paramsAnon = ["delta" => $deltaAnon];
        if ($excludeAnonId !== null && $excludeAnonId !== "") {
            $sqlAnon .= " AND anoncod <> :excludeAnon";
            $paramsAnon["excludeAnon"] = $excludeAnonId;
        }
        $sqlAnon .= " GROUP BY productId";
        foreach (self::obtenerRegistros($sqlAnon, $paramsAnon) as $row) {
            $pid = (int) $row["productId"];
            $reserved[$pid] = ($reserved[$pid] ?? 0) + (int) $row["reserved"];
        }

        return $reserved;
    }

    public static function getSalidasDisponibles(
        string $partialName = "",
        int $rutacod = 0,
        int $srvcod = 0
    ): array {
        $sql = "SELECT p.productId, p.productName, p.productDescription, p.productPrice,
                p.productImgUrl, p.productStock, p.productCapacidad, p.productSalida,
                p.rutacod, p.srvcod, r.rutaorigen, r.rutadestino, s.srvnom, s.srvdsc
            FROM products p
            LEFT JOIN rutas r ON p.rutacod = r.rutacod
            LEFT JOIN servicios s ON p.srvcod = s.srvcod
            WHERE p.productStatus = 'ACT'";
        $params = [];

        if ($partialName !== "") {
            $sql .= " AND (p.productName LIKE :partial OR p.productDescription LIKE :partialDesc OR r.rutaorigen LIKE :partialOri OR r.rutadestino LIKE :partialDest OR s.srvnom LIKE :partialSrv)";
            $like = "%" . $partialName . "%";
            $params["partial"] = $like;
            $params["partialDesc"] = $like;
            $params["partialOri"] = $like;
            $params["partialDest"] = $like;
            $params["partialSrv"] = $like;
        }
        if ($rutacod > 0) {
            $sql .= " AND p.rutacod = :rutacod";
            $params["rutacod"] = $rutacod;
        }
        if ($srvcod > 0) {
            $sql .= " AND p.srvcod = :srvcod";
            $params["srvcod"] = $srvcod;
        }
        $sql .= " ORDER BY p.productSalida ASC, p.productName ASC";

        $rows = self::obtenerRegistros($sql, $params);
        $reservedMap = self::getReservedMap();

        foreach ($rows as &$row) {
            $pid = (int) $row["productId"];
            $stock = (int) $row["productStock"];
            $reserved = $reservedMap[$pid] ?? 0;
            $row["availableStock"] = max(0, $stock - $reserved);
        }
        unset($row);

        return $rows;
    }

    public static function getAvailableStockForOwner(int $productId, bool $isLogged, $ownerId): int
    {
        $prod = self::obtenerUnRegistro(
            "SELECT productStock, productStatus FROM products WHERE productId = :productId",
            ["productId" => $productId]
        );
        if (!$prod || $prod["productStatus"] !== "ACT") {
            return 0;
        }
        $reservedMap = self::getReservedMap(
            $isLogged ? (int) $ownerId : null,
            !$isLogged ? (string) $ownerId : null
        );
        $reservedByOthers = $reservedMap[$productId] ?? 0;
        return max(0, (int) $prod["productStock"] - $reservedByOthers);
    }

    public static function getCartItems(bool $isLogged, $ownerId): array
    {
        if ($isLogged) {
            $sql = "SELECT c.usercod, c.productId, c.crrctd, c.crrprc, c.crrfching,
                    p.productName, p.productDescription, p.productPrice, p.productImgUrl,
                    p.productStock, p.productCapacidad, p.productSalida, p.productStatus,
                    r.rutaorigen, r.rutadestino, s.srvnom
                FROM carretilla c
                INNER JOIN products p ON c.productId = p.productId
                LEFT JOIN rutas r ON p.rutacod = r.rutacod
                LEFT JOIN servicios s ON p.srvcod = s.srvcod
                WHERE c.usercod = :ownerId
                ORDER BY p.productSalida ASC, p.productName ASC";
            $items = self::obtenerRegistros($sql, ["ownerId" => (int) $ownerId]);
        } else {
            $sql = "SELECT c.anoncod, c.productId, c.crrctd, c.crrprc, c.crrfching,
                    p.productName, p.productDescription, p.productPrice, p.productImgUrl,
                    p.productStock, p.productCapacidad, p.productSalida, p.productStatus,
                    r.rutaorigen, r.rutadestino, s.srvnom
                FROM carretillaanom c
                INNER JOIN products p ON c.productId = p.productId
                LEFT JOIN rutas r ON p.rutacod = r.rutacod
                LEFT JOIN servicios s ON p.srvcod = s.srvcod
                WHERE c.anoncod = :ownerId
                ORDER BY p.productSalida ASC, p.productName ASC";
            $items = self::obtenerRegistros($sql, ["ownerId" => (string) $ownerId]);
        }

        $reservedMap = self::getReservedMap(
            $isLogged ? (int) $ownerId : null,
            !$isLogged ? (string) $ownerId : null
        );

        foreach ($items as &$item) {
            $pid = (int) $item["productId"];
            $qty = (int) $item["crrctd"];
            $price = (float) $item["productPrice"];
            $item["crrprc"] = number_format($price, 2, ".", "");
            $item["subtotal"] = number_format($qty * $price, 2, ".", "");
            $item["maxStock"] = ($item["productStatus"] === "ACT")
                ? max(0, (int) $item["productStock"] - ($reservedMap[$pid] ?? 0))
                : 0;
        }
        unset($item);

        return $items;
    }

    public static function getCartSummary(bool $isLogged, $ownerId): array
    {
        $items = self::getCartItems($isLogged, $ownerId);
        $totalLibras = 0;
        $totalAmount = 0.0;
        foreach ($items as $item) {
            $totalLibras += (int) $item["crrctd"];
            $totalAmount += (float) $item["subtotal"];
        }
        return [
            "items" => $items,
            "totalItems" => count($items),
            "totalLibras" => $totalLibras,
            "totalAmount" => number_format(round($totalAmount, 2), 2, ".", "")
        ];
    }

    public static function addOrUpdateItem(
        bool $isLogged,
        $ownerId,
        int $productId,
        int $cantidad,
        bool $replaceQty = false
    ): array {
        if ($productId <= 0) {
            return ["ok" => false, "msg" => "Salida invalida."];
        }
        if ($replaceQty && $cantidad <= 0) {
            self::removeItem($isLogged, $ownerId, $productId);
            return ["ok" => true, "msg" => "Salida eliminada de la carretilla."];
        }
        if ($cantidad <= 0) {
            return ["ok" => false, "msg" => "La cantidad de libras debe ser mayor que cero."];
        }

        $prod = self::obtenerUnRegistro(
            "SELECT productId, productPrice, productStock, productStatus FROM products WHERE productId = :productId",
            ["productId" => $productId]
        );
        if (!$prod || $prod["productStatus"] !== "ACT") {
            return ["ok" => false, "msg" => "La salida seleccionada no esta disponible."];
        }

        $currentQty = 0;
        if ($isLogged) {
            $existing = self::obtenerUnRegistro(
                "SELECT crrctd FROM carretilla WHERE usercod = :ownerId AND productId = :productId",
                ["ownerId" => (int) $ownerId, "productId" => $productId]
            );
        } else {
            $existing = self::obtenerUnRegistro(
                "SELECT crrctd FROM carretillaanom WHERE anoncod = :ownerId AND productId = :productId",
                ["ownerId" => (string) $ownerId, "productId" => $productId]
            );
        }
        if ($existing) {
            $currentQty = (int) $existing["crrctd"];
        }

        $newQty = $replaceQty ? $cantidad : ($currentQty + $cantidad);
        $maxStock = self::getAvailableStockForOwner($productId, $isLogged, $ownerId);
        if ($newQty > $maxStock) {
            return [
                "ok" => false,
                "msg" => "Solo hay " . $maxStock . " lb disponibles para esta salida."
            ];
        }

        $price = number_format((float) $prod["productPrice"], 2, ".", "");
        if ($isLogged) {
            $sql = "INSERT INTO carretilla (usercod, productId, crrctd, crrprc, crrfching)
                    VALUES (:ownerId, :productId, :qty, :price, NOW())
                    ON DUPLICATE KEY UPDATE crrctd = VALUES(crrctd), crrprc = VALUES(crrprc), crrfching = NOW()";
            self::executeNonQuery($sql, [
                "ownerId" => (int) $ownerId,
                "productId" => $productId,
                "qty" => $newQty,
                "price" => $price
            ]);
        } else {
            $sql = "INSERT INTO carretillaanom (anoncod, productId, crrctd, crrprc, crrfching)
                    VALUES (:ownerId, :productId, :qty, :price, NOW())
                    ON DUPLICATE KEY UPDATE crrctd = VALUES(crrctd), crrprc = VALUES(crrprc), crrfching = NOW()";
            self::executeNonQuery($sql, [
                "ownerId" => (string) $ownerId,
                "productId" => $productId,
                "qty" => $newQty,
                "price" => $price
            ]);
        }

        return ["ok" => true, "msg" => "Carretilla actualizada correctamente."];
    }

    public static function removeItem(bool $isLogged, $ownerId, int $productId): bool
    {
        if ($isLogged) {
            return self::executeNonQuery(
                "DELETE FROM carretilla WHERE usercod = :ownerId AND productId = :productId",
                ["ownerId" => (int) $ownerId, "productId" => $productId]
            );
        }
        return self::executeNonQuery(
            "DELETE FROM carretillaanom WHERE anoncod = :ownerId AND productId = :productId",
            ["ownerId" => (string) $ownerId, "productId" => $productId]
        );
    }

    public static function clearCart(bool $isLogged, $ownerId, &$conn = null): bool
    {
        if ($isLogged) {
            return self::executeNonQuery(
                "DELETE FROM carretilla WHERE usercod = :ownerId",
                ["ownerId" => (int) $ownerId],
                $conn
            );
        }
        return self::executeNonQuery(
            "DELETE FROM carretillaanom WHERE anoncod = :ownerId",
            ["ownerId" => (string) $ownerId],
            $conn
        );
    }

    public static function transferAnonToUser(string $anoncod, int $usercod): void
    {
        if ($anoncod === "" || $usercod <= 0) {
            return;
        }
        $anonItems = self::obtenerRegistros(
            "SELECT productId, crrctd FROM carretillaanom WHERE anoncod = :anoncod",
            ["anoncod" => $anoncod]
        );
        foreach ($anonItems as $item) {
            $pid = (int) $item["productId"];
            $qty = (int) $item["crrctd"];
            if ($qty > 0) {
                $maxStock = self::getAvailableStockForOwner($pid, true, $usercod);
                $existing = self::obtenerUnRegistro(
                    "SELECT crrctd FROM carretilla WHERE usercod = :usercod AND productId = :productId",
                    ["usercod" => $usercod, "productId" => $pid]
                );
                $currentQty = $existing ? (int) $existing["crrctd"] : 0;
                $targetQty = min($maxStock, $currentQty + $qty);
                if ($targetQty > 0) {
                    self::addOrUpdateItem(true, $usercod, $pid, $targetQty, true);
                }
            }
        }
        self::clearCart(false, $anoncod);
    }
}
