<?php

namespace Dao\Checkout;

use Dao\Cart\Cart as DaoCart;
use Dao\Table;

class Ordenes extends Table
{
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
            "SELECT d.*, p.productName, p.productSalida, r.rutaorigen, r.rutadestino, s.srvnom
             FROM ordenes_detalle d
             INNER JOIN products p ON d.productId = p.productId
             LEFT JOIN rutas r ON p.rutacod = r.rutacod
             LEFT JOIN servicios s ON p.srvcod = s.srvcod
             WHERE d.ordencod = :ordencod",
            ["ordencod" => $ordencod]
        );
        $orden["detalle"] = $detalle;
        return $orden;
    }

    public static function getOrdenesByUsuario(int $usercod): array
    {
        $ordenes = self::obtenerRegistros(
            "SELECT o.*,
                (SELECT COUNT(*) FROM ordenes_detalle d WHERE d.ordencod = o.ordencod) AS total_items,
                (SELECT COALESCE(SUM(d.cantidad), 0) FROM ordenes_detalle d WHERE d.ordencod = o.ordencod) AS total_libras
             FROM ordenes o
             WHERE o.usercod = :usercod
             ORDER BY o.ordenfch DESC, o.ordencod DESC",
            ["usercod" => $usercod]
        );
        return $ordenes;
    }

    public static function confirmarPagoPayPal(
        int $usercod,
        array $cartItems,
        string $paypalOrderId,
        string $captureId,
        string $payerEmail,
        string $rawJson
    ): int {
        if (empty($cartItems)) {
            throw new \Exception("La carretilla esta vacia al confirmar el pago.");
        }

        $total = 0.0;
        foreach ($cartItems as $item) {
            $total += (float) $item["subtotal"];
        }
        $total = round($total, 2);

        $conn = self::getConn();
        try {
            $conn->beginTransaction();

            $sqlOrden = "INSERT INTO ordenes
                (usercod, ordenfch, ordentotal, ordenmoneda, ordenest, paypal_order_id, paypal_capture_id, paypal_payer_email, paypal_raw)
                VALUES
                (:usercod, NOW(), :ordentotal, 'USD', 'PAGADO', :paypalOrderId, :captureId, :payerEmail, :rawJson)";
            self::executeNonQuery($sqlOrden, [
                "usercod" => $usercod,
                "ordentotal" => number_format($total, 2, ".", ""),
                "paypalOrderId" => $paypalOrderId,
                "captureId" => $captureId,
                "payerEmail" => $payerEmail,
                "rawJson" => $rawJson
            ], $conn);

            $ordencod = (int) $conn->lastInsertId();
            if ($ordencod <= 0) {
                throw new \Exception("No se pudo registrar la orden.");
            }

            $sqlDet = "INSERT INTO ordenes_detalle (ordencod, productId, cantidad, precio_unitario, subtotal)
                       VALUES (:ordencod, :productId, :cantidad, :precio, :subtotal)";

            $stmtStock = $conn->prepare(
                "UPDATE products SET productStock = productStock - :qty
                 WHERE productId = :productId AND productStatus = 'ACT' AND productStock >= :qtyCheck"
            );

            foreach ($cartItems as $item) {
                $pid = (int) $item["productId"];
                $qty = (int) $item["crrctd"];
                $precio = number_format((float) $item["crrprc"], 2, ".", "");
                $subtotal = number_format((float) $item["subtotal"], 2, ".", "");

                $stmtStock->bindValue(":qty", $qty, \PDO::PARAM_INT);
                $stmtStock->bindValue(":productId", $pid, \PDO::PARAM_INT);
                $stmtStock->bindValue(":qtyCheck", $qty, \PDO::PARAM_INT);
                $stmtStock->execute();

                if ($stmtStock->rowCount() <= 0) {
                    throw new \Exception("Cupo insuficiente para la salida: " . ($item["productName"] ?? $pid));
                }

                self::executeNonQuery($sqlDet, [
                    "ordencod" => $ordencod,
                    "productId" => $pid,
                    "cantidad" => $qty,
                    "precio" => $precio,
                    "subtotal" => $subtotal
                ], $conn);
            }

            DaoCart::clearCart(true, $usercod, $conn);

            $conn->commit();
            return $ordencod;
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        }
    }
}
