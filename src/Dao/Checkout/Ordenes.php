<?php

namespace Dao\Checkout;

use Dao\Table;

class Ordenes extends Table
{
    private static $expiredOrdersChecked = false;

    public static function getByPayPalOrderId(string $paypalOrderId)
    {
        return self::obtenerUnRegistro(
            "SELECT * FROM ordenes WHERE paypal_order_id = :paypalOrderId",
            ["paypalOrderId" => $paypalOrderId]
        );
    }

    public static function getOrdenConDetalle(int $ordencod, int $usercod): array
    {
        $orden = self::obtenerUnRegistro(
            "SELECT * FROM ordenes WHERE ordencod = :ordencod AND usercod = :usercod",
            ["ordencod" => $ordencod, "usercod" => $usercod]
        );
        if (!$orden) {
            return [];
        }
        $detalle = self::obtenerRegistros(
            "SELECT d.*,
                COALESCE(d.productName, p.productName) AS productName,
                COALESCE(d.productSalida, p.productSalida) AS productSalida,
                COALESCE(d.rutaorigen, r.rutaorigen) AS rutaorigen,
                COALESCE(d.rutadestino, r.rutadestino) AS rutadestino,
                COALESCE(d.srvnom, s.srvnom) AS srvnom
             FROM ordenes_detalle d
             INNER JOIN products p ON d.productId = p.productId
             LEFT JOIN rutas r ON p.rutacod = r.rutacod
             LEFT JOIN servicios s ON p.srvcod = s.srvcod
             WHERE d.ordencod = :ordencod
             ORDER BY d.ordendetcod",
            ["ordencod" => $ordencod]
        );
        $orden["detalle"] = $detalle;
        return $orden;
    }

    public static function getOrdenesByUsuario(int $usercod): array
    {
        self::expirePendingOrders();
        return self::obtenerRegistros(
            "SELECT o.*,
                (SELECT COUNT(*) FROM ordenes_detalle d WHERE d.ordencod = o.ordencod) AS total_items,
                (SELECT COALESCE(SUM(d.cantidad), 0) FROM ordenes_detalle d WHERE d.ordencod = o.ordencod) AS total_libras
             FROM ordenes o
             WHERE o.usercod = :usercod
             ORDER BY o.ordenfch DESC, o.ordencod DESC",
            ["usercod" => $usercod]
        );
    }

    /**
     * Se ejecuta dentro de la transaccion que bloquea y valida la carretilla.
     */
    public static function createPendingOrder(int $usercod, array $summary, $conn): array
    {
        $items = $summary["items"] ?? [];
        if (count($items) === 0) {
            throw new \UnexpectedValueException("Tu carretilla esta vacia.");
        }

        $checkoutUuid = bin2hex(random_bytes(16));
        $totalCents = (int) $summary["totalAmountCents"];
        self::executeNonQuery(
            "INSERT INTO ordenes
                (usercod, ordenfch, ordentotal, ordenmoneda, ordenest, checkout_uuid, expires_at)
             VALUES
                (:usercod, NOW(), :total, 'USD', 'PENDIENTE', :uuid,
                 DATE_ADD(NOW(), INTERVAL 30 MINUTE))",
            [
                "usercod" => $usercod,
                "total" => self::fromCents($totalCents),
                "uuid" => $checkoutUuid
            ],
            $conn
        );
        $ordencod = (int) $conn->lastInsertId();
        if ($ordencod <= 0) {
            throw new \RuntimeException("No se pudo crear la orden local.");
        }

        $detailSql = "INSERT INTO ordenes_detalle
            (ordencod, productId, cantidad, precio_unitario, subtotal,
             productName, productSalida, rutaorigen, rutadestino, srvnom)
            VALUES
            (:ordencod, :productId, :cantidad, :precio, :subtotal,
             :productName, :productSalida, :rutaorigen, :rutadestino, :srvnom)";
        foreach ($items as $item) {
            $pid = (int) $item["productId"];
            self::executeNonQuery($detailSql, [
                "ordencod" => $ordencod,
                "productId" => $pid,
                "cantidad" => (int) $item["crrctd"],
                "precio" => self::fromCents((int) $item["unitPriceCents"]),
                "subtotal" => self::fromCents((int) $item["subtotalCents"]),
                "productName" => (string) $item["productName"],
                "productSalida" => $item["productSalida"],
                "rutaorigen" => (string) ($item["rutaorigen"] ?? ""),
                "rutadestino" => (string) ($item["rutadestino"] ?? ""),
                "srvnom" => (string) ($item["srvnom"] ?? "")
            ], $conn);

            $stmt = $conn->prepare(
                "UPDATE carretilla SET checkout_uuid = :uuid
                 WHERE usercod = :usercod AND productId = :productId
                   AND checkout_uuid IS NULL"
            );
            $stmt->execute([
                "uuid" => $checkoutUuid,
                "usercod" => $usercod,
                "productId" => $pid
            ]);
            if ($stmt->rowCount() !== 1) {
                throw new \UnexpectedValueException(
                    "La carretilla ya tiene un pago en curso. Revisa tus ordenes."
                );
            }
        }

        $summary["ordencod"] = $ordencod;
        $summary["checkout_uuid"] = $checkoutUuid;
        $summary["ordenest"] = "PENDIENTE";
        return $summary;
    }

    public static function associatePayPalOrder(
        int $ordencod,
        int $usercod,
        string $paypalOrderId
    ): void {
        $conn = self::getConn();
        $stmt = $conn->prepare(
            "UPDATE ordenes SET paypal_order_id = :paypalOrderId
             WHERE ordencod = :ordencod AND usercod = :usercod
               AND (paypal_order_id IS NULL OR paypal_order_id = :sameOrderId)"
        );
        $stmt->execute([
            "paypalOrderId" => $paypalOrderId,
            "sameOrderId" => $paypalOrderId,
            "ordencod" => $ordencod,
            "usercod" => $usercod
        ]);
        $actual = self::obtenerUnRegistro(
            "SELECT paypal_order_id FROM ordenes
             WHERE ordencod = :ordencod AND usercod = :usercod",
            ["ordencod" => $ordencod, "usercod" => $usercod]
        );
        if (!$actual || ($actual["paypal_order_id"] ?? "") !== $paypalOrderId) {
            throw new \UnexpectedValueException("La orden PayPal no coincide con la orden local.");
        }
    }

    public static function markPayPalCreated(
        int $ordencod,
        int $usercod,
        string $paypalOrderId
    ): void {
        $conn = self::getConn();
        $stmt = $conn->prepare(
            "UPDATE ordenes
             SET paypal_order_id = :paypalOrderId,
                 ordenest = 'PAYPAL_CREADO',
                 expires_at = DATE_ADD(NOW(), INTERVAL 30 MINUTE),
                 conciliacion_msg = NULL
             WHERE ordencod = :ordencod AND usercod = :usercod
               AND ordenest = 'PENDIENTE'"
        );
        $stmt->execute([
            "paypalOrderId" => $paypalOrderId,
            "ordencod" => $ordencod,
            "usercod" => $usercod
        ]);
        if ($stmt->rowCount() !== 1) {
            throw new \RuntimeException("No se pudo asociar la orden PayPal.");
        }
    }

    public static function markErrorAndRelease(
        int $ordencod,
        int $usercod,
        string $message
    ): bool {
        return self::changeStateAndRelease($ordencod, $usercod, "ERROR", $message);
    }

    public static function markCancelled(int $ordencod, int $usercod): bool
    {
        return self::changeStateAndRelease($ordencod, $usercod, "CANCELADO", null);
    }

    private static function changeStateAndRelease(
        int $ordencod,
        int $usercod,
        string $state,
        ?string $message
    ): bool {
        $conn = self::getConn();
        try {
            $conn->beginTransaction();
            $orden = self::obtenerUnRegistro(
                "SELECT * FROM ordenes
                 WHERE ordencod = :ordencod AND usercod = :usercod FOR UPDATE",
                ["ordencod" => $ordencod, "usercod" => $usercod],
                $conn
            );
            if (!$orden || in_array($orden["ordenest"], ["PAGADO", "EN_CONCILIACION"], true)) {
                $conn->rollBack();
                return false;
            }

            self::executeNonQuery(
                "UPDATE ordenes SET ordenest = :state,
                    expires_at = NULL, conciliacion_msg = :message
                 WHERE ordencod = :ordencod",
                [
                    "state" => $state,
                    "message" => $message !== null ? mb_substr($message, 0, 255) : null,
                    "ordencod" => $ordencod
                ],
                $conn
            );
            self::executeNonQuery(
                "UPDATE carretilla SET checkout_uuid = NULL
                 WHERE usercod = :usercod AND checkout_uuid = :uuid",
                ["usercod" => $usercod, "uuid" => $orden["checkout_uuid"]],
                $conn
            );
            $conn->commit();
            return true;
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        }
    }

    public static function markNeedsReconciliation(
        int $ordencod,
        int $usercod,
        string $captureId,
        string $rawJson,
        string $message
    ): void {
        $params = [
            "captureId" => $captureId !== "" ? $captureId : null,
            "rawJson" => $rawJson,
            "message" => mb_substr($message, 0, 255),
            "ordencod" => $ordencod,
            "usercod" => $usercod
        ];
        try {
            self::executeNonQuery(
                "UPDATE ordenes
                 SET ordenest = 'EN_CONCILIACION',
                     paypal_capture_id = :captureId,
                     paypal_raw = :rawJson,
                     conciliacion_msg = :message,
                     expires_at = NULL
                 WHERE ordencod = :ordencod AND usercod = :usercod
                   AND ordenest <> 'PAGADO'",
                $params
            );
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            $params["captureId"] = null;
            self::executeNonQuery(
                "UPDATE ordenes
                 SET ordenest = 'EN_CONCILIACION',
                     paypal_capture_id = :captureId,
                     paypal_raw = :rawJson,
                     conciliacion_msg = :message,
                     expires_at = NULL
                 WHERE ordencod = :ordencod AND usercod = :usercod
                   AND ordenest <> 'PAGADO'",
                $params
            );
        }
    }

    public static function expirePendingOrders(): void
    {
        if (self::$expiredOrdersChecked) {
            return;
        }
        self::$expiredOrdersChecked = true;

        $conn = self::getConn();
        try {
            $conn->beginTransaction();
            self::executeNonQuery(
                "UPDATE ordenes SET ordenest = 'EXPIRADO'
                 WHERE ordenest IN ('PENDIENTE', 'PAYPAL_CREADO')
                   AND expires_at IS NOT NULL AND expires_at <= NOW()",
                [],
                $conn
            );
            self::executeNonQuery(
                "UPDATE carretilla c
                 INNER JOIN ordenes o ON c.checkout_uuid = o.checkout_uuid
                 SET c.checkout_uuid = NULL
                 WHERE o.ordenest IN ('EXPIRADO', 'CANCELADO', 'ERROR')",
                [],
                $conn
            );
            $conn->commit();
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            self::$expiredOrdersChecked = false;
            throw $ex;
        }
    }

    public static function validatePayPalCapture($result, array $orden): array
    {
        if (!is_object($result) || ($result->status ?? "") !== "COMPLETED") {
            throw new \UnexpectedValueException("PayPal no confirmo la captura.");
        }

        $unit = null;
        foreach ((array) ($result->purchase_units ?? []) as $candidate) {
            if (($candidate->reference_id ?? "") === $orden["checkout_uuid"]) {
                $unit = $candidate;
                break;
            }
        }
        if (!$unit || (string) ($unit->custom_id ?? "") !== (string) $orden["ordencod"]) {
            throw new \UnexpectedValueException("La referencia PayPal no coincide con la orden local.");
        }

        $expectedTotal = self::toCents($orden["ordentotal"]);
        $amount = $unit->amount ?? null;
        if (
            !$amount ||
            ($amount->currency_code ?? "") !== $orden["ordenmoneda"] ||
            self::toCents($amount->value ?? "0") !== $expectedTotal
        ) {
            throw new \UnexpectedValueException("El importe o la moneda PayPal no coinciden.");
        }

        $captures = (array) ($unit->payments->captures ?? []);
        $capture = $captures[0] ?? null;
        if (
            !$capture ||
            ($capture->status ?? "") !== "COMPLETED" ||
            empty($capture->id) ||
            ($capture->amount->currency_code ?? "") !== $orden["ordenmoneda"] ||
            self::toCents($capture->amount->value ?? "0") !== $expectedTotal
        ) {
            throw new \UnexpectedValueException("La captura PayPal no es valida.");
        }

        $expectedItems = [];
        foreach ($orden["detalle"] as $item) {
            $expectedItems["SAL-" . $item["productId"]] = $item;
        }
        $paypalItems = (array) ($unit->items ?? []);
        if (count($paypalItems) !== count($expectedItems)) {
            throw new \UnexpectedValueException("Los articulos PayPal no coinciden con la orden.");
        }
        foreach ($paypalItems as $paypalItem) {
            $sku = (string) ($paypalItem->sku ?? "");
            if (!isset($expectedItems[$sku])) {
                throw new \UnexpectedValueException("PayPal devolvio un articulo no esperado.");
            }
            $expected = $expectedItems[$sku];
            if (
                (int) ($paypalItem->quantity ?? 0) !== (int) $expected["cantidad"] ||
                ($paypalItem->unit_amount->currency_code ?? "") !== $orden["ordenmoneda"] ||
                self::toCents($paypalItem->unit_amount->value ?? "0") !==
                    self::toCents($expected["precio_unitario"])
            ) {
                throw new \UnexpectedValueException("Cantidades o precios PayPal no coinciden.");
            }
            unset($expectedItems[$sku]);
        }
        if (count($expectedItems) !== 0) {
            throw new \UnexpectedValueException("Faltan articulos en la respuesta PayPal.");
        }

        return [
            "captureId" => (string) $capture->id,
            "payerEmail" => (string) ($result->payer->email_address ?? ""),
            "rawJson" => json_encode($result, JSON_PRETTY_PRINT) ?: "{}"
        ];
    }

    public static function finalizarPago(
        int $ordencod,
        int $usercod,
        string $captureId,
        string $payerEmail,
        string $rawJson
    ): int {
        $conn = self::getConn();
        try {
            $conn->beginTransaction();
            $orden = self::obtenerUnRegistro(
                "SELECT * FROM ordenes
                 WHERE ordencod = :ordencod AND usercod = :usercod FOR UPDATE",
                ["ordencod" => $ordencod, "usercod" => $usercod],
                $conn
            );
            if (!$orden) {
                throw new \RuntimeException("La orden local no existe.");
            }
            if ($orden["ordenest"] === "PAGADO") {
                $conn->commit();
                return $ordencod;
            }
            if (!in_array(
                $orden["ordenest"],
                ["PENDIENTE", "PAYPAL_CREADO", "EN_CONCILIACION"],
                true
            )) {
                throw new \RuntimeException("La orden no esta activa para confirmar.");
            }

            $detalles = self::obtenerRegistros(
                "SELECT * FROM ordenes_detalle
                 WHERE ordencod = :ordencod ORDER BY productId FOR UPDATE",
                ["ordencod" => $ordencod],
                $conn
            );
            if (count($detalles) === 0) {
                throw new \RuntimeException("La orden no tiene detalle.");
            }

            $stmtStock = $conn->prepare(
                "UPDATE products SET productStock = productStock - :qty
                 WHERE productId = :productId AND productStatus = 'ACT'
                   AND productSalida > NOW() AND productStock >= :qtyCheck"
            );
            foreach ($detalles as $item) {
                $pid = (int) $item["productId"];
                $qty = (int) $item["cantidad"];
                $product = self::obtenerUnRegistro(
                    "SELECT p.productId, r.rutaest, s.srvest
                     FROM products p
                     LEFT JOIN rutas r ON p.rutacod = r.rutacod
                     LEFT JOIN servicios s ON p.srvcod = s.srvcod
                     WHERE p.productId = :productId FOR UPDATE",
                    ["productId" => $pid],
                    $conn
                );
                if (
                    !$product ||
                    $product["rutaest"] !== "ACT" ||
                    $product["srvest"] !== "ACT" ||
                    $qty <= 0
                ) {
                    throw new \RuntimeException("Una salida dejo de estar disponible.");
                }

                $stmtStock->bindValue(":qty", $qty, \PDO::PARAM_INT);
                $stmtStock->bindValue(":productId", $pid, \PDO::PARAM_INT);
                $stmtStock->bindValue(":qtyCheck", $qty, \PDO::PARAM_INT);
                $stmtStock->execute();
                if ($stmtStock->rowCount() !== 1) {
                    throw new \RuntimeException("No queda capacidad suficiente para una salida.");
                }
            }

            self::executeNonQuery(
                "UPDATE ordenes SET ordenest = 'PAGADO',
                    paypal_capture_id = :captureId,
                    paypal_payer_email = :payerEmail,
                    paypal_raw = :rawJson,
                    expires_at = NULL,
                    conciliacion_msg = NULL
                 WHERE ordencod = :ordencod",
                [
                    "captureId" => $captureId,
                    "payerEmail" => $payerEmail,
                    "rawJson" => $rawJson,
                    "ordencod" => $ordencod
                ],
                $conn
            );
            self::executeNonQuery(
                "DELETE FROM carretilla
                 WHERE usercod = :usercod AND checkout_uuid = :uuid",
                ["usercod" => $usercod, "uuid" => $orden["checkout_uuid"]],
                $conn
            );

            $conn->commit();
            return $ordencod;
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        }
    }

    private static function toCents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private static function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, ".", "");
    }
}
