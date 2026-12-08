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

    private static function getReservedMap(
        ?int $excludeUserId = null,
        ?string $excludeAnonId = null,
        $conn = null,
        ?int $productId = null
    ): array {
        $reserved = [];
        $deltaAuth = \Utilities\Cart\CartFns::getAuthTimeDelta();
        $deltaAnon = \Utilities\Cart\CartFns::getUnAuthTimeDelta();

        $sqlAuth = "SELECT productId, SUM(crrctd) AS reserved
            FROM carretilla
            WHERE crrfching <= NOW()
              AND TIMESTAMPDIFF(SECOND, crrfching, NOW()) <= :delta";
        $paramsAuth = ["delta" => $deltaAuth];
        if ($excludeUserId !== null && $excludeUserId > 0) {
            $sqlAuth .= " AND usercod <> :excludeUser";
            $paramsAuth["excludeUser"] = $excludeUserId;
        }
        if ($productId !== null) {
            $sqlAuth .= " AND productId = :reservedProductId";
            $paramsAuth["reservedProductId"] = $productId;
        }
        $sqlAuth .= " GROUP BY productId";
        foreach (self::obtenerRegistros($sqlAuth, $paramsAuth, $conn) as $row) {
            $pid = (int) $row["productId"];
            $reserved[$pid] = ($reserved[$pid] ?? 0) + (int) $row["reserved"];
        }

        $sqlAnon = "SELECT productId, SUM(crrctd) AS reserved
            FROM carretillaanom
            WHERE crrfching <= NOW()
              AND TIMESTAMPDIFF(SECOND, crrfching, NOW()) <= :delta";
        $paramsAnon = ["delta" => $deltaAnon];
        if ($excludeAnonId !== null && $excludeAnonId !== "") {
            $sqlAnon .= " AND anoncod <> :excludeAnon";
            $paramsAnon["excludeAnon"] = $excludeAnonId;
        }
        if ($productId !== null) {
            $sqlAnon .= " AND productId = :reservedProductId";
            $paramsAnon["reservedProductId"] = $productId;
        }
        $sqlAnon .= " GROUP BY productId";
        foreach (self::obtenerRegistros($sqlAnon, $paramsAnon, $conn) as $row) {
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
        \Dao\Checkout\Ordenes::expirePendingOrders();
        $sql = "SELECT p.productId, p.productName, p.productDescription, p.productPrice,
                p.productImgUrl, p.productStock, p.productCapacidad, p.productSalida,
                p.rutacod, p.srvcod, r.rutaorigen, r.rutadestino, s.srvnom, s.srvdsc
            FROM products p
            INNER JOIN rutas r ON p.rutacod = r.rutacod AND r.rutaest = 'ACT'
            INNER JOIN servicios s ON p.srvcod = s.srvcod AND s.srvest = 'ACT'
            WHERE p.productStatus = 'ACT'
              AND p.productSalida IS NOT NULL
              AND p.productSalida > NOW()";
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
        \Dao\Checkout\Ordenes::expirePendingOrders();
        $prod = self::obtenerUnRegistro(
            "SELECT p.productStock, p.productStatus,
                    r.rutaest, s.srvest,
                    CASE WHEN p.productSalida > NOW() THEN 1 ELSE 0 END AS salidaFutura
             FROM products p
             LEFT JOIN rutas r ON p.rutacod = r.rutacod
             LEFT JOIN servicios s ON p.srvcod = s.srvcod
             WHERE p.productId = :productId",
            ["productId" => $productId]
        );
        if (!$prod || !self::isPurchasableProduct($prod)) {
            return 0;
        }
        $reservedMap = self::getReservedMap(
            $isLogged ? (int) $ownerId : null,
            !$isLogged ? (string) $ownerId : null,
            null,
            $productId
        );
        $reservedByOthers = $reservedMap[$productId] ?? 0;
        return max(0, (int) $prod["productStock"] - $reservedByOthers);
    }

    public static function getCartItems(bool $isLogged, $ownerId): array
    {
        \Dao\Checkout\Ordenes::expirePendingOrders();
        if ($isLogged) {
            $sql = "SELECT c.usercod, c.productId, c.crrctd, c.crrprc, c.crrfching,
                    c.checkout_uuid,
                    TIMESTAMPDIFF(SECOND, c.crrfching, NOW()) AS reservationAge,
                    p.productName, p.productDescription, p.productPrice, p.productImgUrl,
                    p.productStock, p.productCapacidad, p.productSalida, p.productStatus,
                    CASE WHEN p.productSalida > NOW() THEN 1 ELSE 0 END AS salidaFutura,
                    r.rutaorigen, r.rutadestino, r.rutaest, s.srvnom, s.srvest
                FROM carretilla c
                INNER JOIN products p ON c.productId = p.productId
                LEFT JOIN rutas r ON p.rutacod = r.rutacod
                LEFT JOIN servicios s ON p.srvcod = s.srvcod
                WHERE c.usercod = :ownerId
                ORDER BY p.productSalida ASC, p.productName ASC";
            $items = self::obtenerRegistros($sql, ["ownerId" => (int) $ownerId]);
        } else {
            $sql = "SELECT c.anoncod, c.productId, c.crrctd, c.crrprc, c.crrfching,
                    TIMESTAMPDIFF(SECOND, c.crrfching, NOW()) AS reservationAge,
                    p.productName, p.productDescription, p.productPrice, p.productImgUrl,
                    p.productStock, p.productCapacidad, p.productSalida, p.productStatus,
                    CASE WHEN p.productSalida > NOW() THEN 1 ELSE 0 END AS salidaFutura,
                    r.rutaorigen, r.rutadestino, r.rutaest, s.srvnom, s.srvest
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
        $delta = $isLogged
            ? \Utilities\Cart\CartFns::getAuthTimeDelta()
            : \Utilities\Cart\CartFns::getUnAuthTimeDelta();

        foreach ($items as &$item) {
            $pid = (int) $item["productId"];
            $qty = (int) $item["crrctd"];
            $unitPriceCents = self::toCents($item["productPrice"]);
            $subtotalCents = $unitPriceCents * $qty;
            $age = (int) $item["reservationAge"];

            $item["unitPriceCents"] = $unitPriceCents;
            $item["subtotalCents"] = $subtotalCents;
            $item["crrprc"] = self::fromCents($unitPriceCents);
            $item["subtotal"] = self::fromCents($subtotalCents);
            $item["reservaVigente"] = $age >= 0 && $age <= $delta;
            $item["pagoEnCurso"] = $isLogged && !empty($item["checkout_uuid"]);
            $item["salidaDisponible"] = self::isPurchasableProduct($item);
            $item["maxStock"] = $item["salidaDisponible"]
                ? max(0, (int) $item["productStock"] - ($reservedMap[$pid] ?? 0))
                : 0;
            $item["puedeComprar"] = $item["reservaVigente"] &&
                !$item["pagoEnCurso"] &&
                $item["maxStock"] > 0 &&
                $qty > 0 &&
                $qty <= $item["maxStock"];
        }
        unset($item);

        return $items;
    }

    public static function getCartSummary(bool $isLogged, $ownerId): array
    {
        return self::buildSummary(self::getCartItems($isLogged, $ownerId));
    }

    private static function buildSummary(array $items): array
    {
        $totalLibras = 0;
        $totalAmountCents = 0;
        $hasBlockingItems = false;
        foreach ($items as $item) {
            $totalLibras += (int) $item["crrctd"];
            $totalAmountCents += (int) $item["subtotalCents"];
            if (empty($item["puedeComprar"])) {
                $hasBlockingItems = true;
            }
        }
        return [
            "items" => $items,
            "totalItems" => count($items),
            "totalLibras" => $totalLibras,
            "totalAmountCents" => $totalAmountCents,
            "totalAmount" => self::fromCents($totalAmountCents),
            "hasBlockingItems" => $hasBlockingItems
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

        \Dao\Checkout\Ordenes::expirePendingOrders();
        $conn = self::getConn();
        try {
            $conn->beginTransaction();
            $prod = self::getProductForUpdate($productId, $conn);
            if (!$prod || !self::isPurchasableProduct($prod)) {
                throw new \UnexpectedValueException(
                    "La salida seleccionada no esta disponible o ya ocurrio."
                );
            }

            $existing = self::getCartItemForUpdate($isLogged, $ownerId, $productId, $conn);
            if ($existing && !empty($existing["checkout_uuid"])) {
                throw new \UnexpectedValueException(
                    "Este articulo tiene un pago en curso y no puede modificarse."
                );
            }
            $delta = $isLogged
                ? \Utilities\Cart\CartFns::getAuthTimeDelta()
                : \Utilities\Cart\CartFns::getUnAuthTimeDelta();
            $currentQty = !$replaceQty && self::isReservationCurrent($existing, $delta)
                ? (int) $existing["crrctd"]
                : 0;
            $newQty = $replaceQty ? $cantidad : ($currentQty + $cantidad);

            $reservedMap = self::getReservedMap(
                $isLogged ? (int) $ownerId : null,
                !$isLogged ? (string) $ownerId : null,
                $conn,
                $productId
            );
            $maxStock = max(
                0,
                (int) $prod["productStock"] - ($reservedMap[$productId] ?? 0)
            );
            if ($newQty > $maxStock) {
                throw new \UnexpectedValueException(
                    "Solo hay " . $maxStock . " lb disponibles para esta salida."
                );
            }

            self::upsertCartItem(
                $isLogged,
                $ownerId,
                $productId,
                $newQty,
                self::toCents($prod["productPrice"]),
                $conn
            );
            $conn->commit();

            return [
                "ok" => true,
                "msg" => "Carretilla actualizada correctamente.",
                "maxStock" => $maxStock
            ];
        } catch (\UnexpectedValueException $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            return ["ok" => false, "msg" => $ex->getMessage()];
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($ex->getMessage());
            return [
                "ok" => false,
                "msg" => "No se pudo actualizar la carretilla. Intenta nuevamente."
            ];
        }
    }

    /**
     * Bloquea y revalida todas las reservas antes de iniciar un pago.
     * Devuelve una instantanea coherente; no vuelve a leerla al capturar.
     */
    public static function getValidatedCartForCheckout(
        int $userId,
        ?callable $afterValidation = null
    ): array {
        \Dao\Checkout\Ordenes::expirePendingOrders();
        $conn = self::getConn();
        try {
            $conn->beginTransaction();
            $rows = self::obtenerRegistros(
                "SELECT productId FROM carretilla
                 WHERE usercod = :userId ORDER BY productId",
                ["userId" => $userId],
                $conn
            );
            if (count($rows) === 0) {
                throw new \UnexpectedValueException("Tu carretilla esta vacia.");
            }

            $items = [];
            foreach ($rows as $row) {
                $pid = (int) $row["productId"];
                $prod = self::getProductForUpdate($pid, $conn);
                $cartRow = self::getCartItemForUpdate(true, $userId, $pid, $conn);
                if (!$cartRow) {
                    throw new \UnexpectedValueException(
                        "La carretilla cambio durante la validacion. Revisala nuevamente."
                    );
                }
                if (!empty($cartRow["checkout_uuid"])) {
                    throw new \UnexpectedValueException(
                        "Ya tienes un pago en curso para esta carretilla. Revisa Mis Ordenes."
                    );
                }
                if (!self::isReservationCurrent(
                    $cartRow,
                    \Utilities\Cart\CartFns::getAuthTimeDelta()
                )) {
                    throw new \UnexpectedValueException(
                        "Una o mas reservas expiraron. Actualiza sus cantidades en la carretilla."
                    );
                }
                if (!$prod || !self::isPurchasableProduct($prod)) {
                    throw new \UnexpectedValueException(
                        "Una salida de la carretilla ya no esta disponible o ya ocurrio."
                    );
                }

                $reservedMap = self::getReservedMap($userId, null, $conn, $pid);
                $maxStock = max(
                    0,
                    (int) $prod["productStock"] - ($reservedMap[$pid] ?? 0)
                );
                $qty = (int) $cartRow["crrctd"];
                if ($qty <= 0 || $qty > $maxStock) {
                    throw new \UnexpectedValueException(
                        "Solo hay " . $maxStock . " lb disponibles para " .
                        $prod["productName"] . ". Ajusta la carretilla."
                    );
                }

                $unitPriceCents = self::toCents($prod["productPrice"]);
                self::executeNonQuery(
                    "UPDATE carretilla
                     SET crrprc = :price, crrfching = NOW()
                     WHERE usercod = :userId AND productId = :productId",
                    [
                        "price" => self::fromCents($unitPriceCents),
                        "userId" => $userId,
                        "productId" => $pid
                    ],
                    $conn
                );

                $item = array_merge($prod, $cartRow);
                $item["unitPriceCents"] = $unitPriceCents;
                $item["subtotalCents"] = $unitPriceCents * $qty;
                $item["crrprc"] = self::fromCents($unitPriceCents);
                $item["subtotal"] = self::fromCents($unitPriceCents * $qty);
                $item["maxStock"] = $maxStock;
                $item["reservaVigente"] = true;
                $item["puedeComprar"] = true;
                $items[] = $item;
            }

            $summary = self::buildSummary($items);
            if ($afterValidation !== null) {
                $summary = $afterValidation($summary, $conn);
            }
            $conn->commit();
            return $summary;
        } catch (\UnexpectedValueException $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($ex->getMessage());
            throw new \RuntimeException(
                "No se pudo validar la carretilla. Intenta nuevamente.",
                0,
                $ex
            );
        }
    }

    private static function getProductForUpdate(int $productId, $conn)
    {
        return self::obtenerUnRegistro(
            "SELECT p.productId, p.productName, p.productDescription,
                    p.productPrice, p.productImgUrl, p.productStock,
                    p.productCapacidad, p.productSalida, p.productStatus,
                    p.rutacod, p.srvcod, r.rutaorigen, r.rutadestino,
                    r.rutaest, s.srvnom, s.srvest,
                    CASE WHEN p.productSalida > NOW() THEN 1 ELSE 0 END AS salidaFutura
             FROM products p
             LEFT JOIN rutas r ON p.rutacod = r.rutacod
             LEFT JOIN servicios s ON p.srvcod = s.srvcod
             WHERE p.productId = :productId
             FOR UPDATE",
            ["productId" => $productId],
            $conn
        );
    }

    private static function isPurchasableProduct(array $product): bool
    {
        return ($product["productStatus"] ?? "") === "ACT" &&
            ($product["rutaest"] ?? "") === "ACT" &&
            ($product["srvest"] ?? "") === "ACT" &&
            (int) ($product["salidaFutura"] ?? 0) === 1;
    }

    private static function getCartItemForUpdate(
        bool $isLogged,
        $ownerId,
        int $productId,
        $conn
    ) {
        if ($isLogged) {
            return self::obtenerUnRegistro(
                "SELECT usercod, productId, crrctd, crrprc, crrfching, checkout_uuid,
                        TIMESTAMPDIFF(SECOND, crrfching, NOW()) AS reservationAge
                 FROM carretilla
                 WHERE usercod = :ownerId AND productId = :productId
                 FOR UPDATE",
                ["ownerId" => (int) $ownerId, "productId" => $productId],
                $conn
            );
        }

        return self::obtenerUnRegistro(
            "SELECT anoncod, productId, crrctd, crrprc, crrfching,
                    TIMESTAMPDIFF(SECOND, crrfching, NOW()) AS reservationAge
             FROM carretillaanom
             WHERE anoncod = :ownerId AND productId = :productId
             FOR UPDATE",
            ["ownerId" => (string) $ownerId, "productId" => $productId],
            $conn
        );
    }

    private static function isReservationCurrent($row, int $delta): bool
    {
        if (!$row || !isset($row["reservationAge"])) {
            return false;
        }
        $age = (int) $row["reservationAge"];
        return $age >= 0 && $age <= $delta;
    }

    private static function upsertCartItem(
        bool $isLogged,
        $ownerId,
        int $productId,
        int $quantity,
        int $unitPriceCents,
        $conn
    ): void {
        if ($quantity <= 0) {
            throw new \UnexpectedValueException("La cantidad debe ser mayor que cero.");
        }

        $table = $isLogged ? "carretilla" : "carretillaanom";
        $ownerColumn = $isLogged ? "usercod" : "anoncod";
        $owner = $isLogged ? (int) $ownerId : (string) $ownerId;
        $sql = "INSERT INTO " . $table .
            " (" . $ownerColumn . ", productId, crrctd, crrprc, crrfching)
             VALUES (:ownerId, :productId, :qty, :price, NOW())
             ON DUPLICATE KEY UPDATE
                crrctd = VALUES(crrctd),
                crrprc = VALUES(crrprc),
                crrfching = NOW()";
        self::executeNonQuery($sql, [
            "ownerId" => $owner,
            "productId" => $productId,
            "qty" => $quantity,
            "price" => self::fromCents($unitPriceCents)
        ], $conn);
    }

    private static function toCents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private static function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, ".", "");
    }

    public static function removeItem(
        bool $isLogged,
        $ownerId,
        int $productId,
        &$conn = null
    ): bool {
        if ($isLogged) {
            $pConn = $conn !== null ? $conn : self::getConn();
            $stmt = $pConn->prepare(
                "DELETE FROM carretilla
                 WHERE usercod = :ownerId AND productId = :productId
                   AND checkout_uuid IS NULL"
            );
            $stmt->execute([
                "ownerId" => (int) $ownerId,
                "productId" => $productId
            ]);
            return $stmt->rowCount() > 0;
        }
        return self::executeNonQuery(
            "DELETE FROM carretillaanom WHERE anoncod = :ownerId AND productId = :productId",
            ["ownerId" => (string) $ownerId, "productId" => $productId],
            $conn
        );
    }

    public static function clearCart(bool $isLogged, $ownerId, &$conn = null): bool
    {
        if ($isLogged) {
            $pConn = $conn !== null ? $conn : self::getConn();
            $stmt = $pConn->prepare(
                "DELETE FROM carretilla WHERE usercod = :ownerId AND checkout_uuid IS NULL"
            );
            $result = $stmt->execute(["ownerId" => (int) $ownerId]);
            $locked = self::obtenerUnRegistro(
                "SELECT COUNT(*) AS total FROM carretilla
                 WHERE usercod = :ownerId AND checkout_uuid IS NOT NULL",
                ["ownerId" => (int) $ownerId],
                $pConn
            );
            return $result && (int) $locked["total"] === 0;
        }
        return self::executeNonQuery(
            "DELETE FROM carretillaanom WHERE anoncod = :ownerId",
            ["ownerId" => (string) $ownerId],
            $conn
        );
    }

    public static function transferAnonToUser(string $anoncod, int $usercod): array
    {
        if ($anoncod === "" || $usercod <= 0) {
            return [];
        }

        $notices = [];
        \Dao\Checkout\Ordenes::expirePendingOrders();
        $conn = self::getConn();
        try {
            $conn->beginTransaction();
            $anonItems = self::obtenerRegistros(
                "SELECT productId FROM carretillaanom
                 WHERE anoncod = :anoncod ORDER BY productId",
                ["anoncod" => $anoncod],
                $conn
            );

            foreach ($anonItems as $item) {
                $pid = (int) $item["productId"];
                $prod = self::getProductForUpdate($pid, $conn);
                $source = self::getCartItemForUpdate(false, $anoncod, $pid, $conn);
                if (!$source) {
                    continue;
                }

                $qty = (int) $source["crrctd"];
                $productName = $prod["productName"] ?? ("Salida " . $pid);
                if (!$prod || !self::isPurchasableProduct($prod)) {
                    $notices[] = "No se transfirio " . $productName .
                        " porque la salida ya no esta disponible.";
                    continue;
                }
                if (!self::isReservationCurrent(
                    $source,
                    \Utilities\Cart\CartFns::getUnAuthTimeDelta()
                )) {
                    $notices[] = "La reserva anonima de " . $productName .
                        " habia expirado y no se transfirio.";
                    continue;
                }

                $target = self::getCartItemForUpdate(true, $usercod, $pid, $conn);
                if ($target && !empty($target["checkout_uuid"])) {
                    $notices[] = "No se transfirio " . $productName .
                        " porque ya tiene un pago en curso.";
                    continue;
                }
                $currentTargetQty = self::isReservationCurrent(
                    $target,
                    \Utilities\Cart\CartFns::getAuthTimeDelta()
                ) ? (int) $target["crrctd"] : 0;

                $reservedMap = self::getReservedMap($usercod, $anoncod, $conn, $pid);
                $maxStock = max(
                    0,
                    (int) $prod["productStock"] - ($reservedMap[$pid] ?? 0)
                );
                $desiredQty = $currentTargetQty + $qty;
                $targetQty = min($desiredQty, $maxStock);
                if ($targetQty < $currentTargetQty) {
                    $targetQty = $currentTargetQty;
                }
                $transferredQty = max(0, $targetQty - $currentTargetQty);

                if ($transferredQty > 0) {
                    self::upsertCartItem(
                        true,
                        $usercod,
                        $pid,
                        $targetQty,
                        self::toCents($prod["productPrice"]),
                        $conn
                    );
                }

                if ($transferredQty >= $qty) {
                    self::removeItem(false, $anoncod, $pid, $conn);
                } elseif ($transferredQty > 0) {
                    self::executeNonQuery(
                        "UPDATE carretillaanom SET crrctd = :remaining
                         WHERE anoncod = :anoncod AND productId = :productId",
                        [
                            "remaining" => $qty - $transferredQty,
                            "anoncod" => $anoncod,
                            "productId" => $pid
                        ],
                        $conn
                    );
                }

                if ($transferredQty < $qty) {
                    $notices[] = "De " . $productName . " se transfirieron " .
                        $transferredQty . " de " . $qty .
                        " lb por disponibilidad. El resto se conservo en la carretilla anonima.";
                }
            }

            $conn->commit();
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($ex->getMessage());
            return [
                "No se pudo transferir toda la carretilla anonima; " .
                "la operacion se revirtio para evitar perdidas."
            ];
        }

        return $notices;
    }
}
