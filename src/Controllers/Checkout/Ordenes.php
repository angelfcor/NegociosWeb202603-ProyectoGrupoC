<?php

namespace Controllers\Checkout;

use Controllers\PrivateNoLoggedException;
use Controllers\PublicController;
use Dao\Checkout\Ordenes as DaoOrdenes;
use Utilities\CheckoutAccess;
use Utilities\Html;
use Utilities\Security;
use Views\Renderer;

class Ordenes extends PublicController
{
    public function run(): void
    {
        if (!Security::hasActiveSession()) {
            throw new PrivateNoLoggedException();
        }

        if (CheckoutAccess::bloquearSiNoPuedeReservar()) {
            return;
        }

        $userId = (int) Security::getUserId();
        $selectedOrdenCod = intval($_GET["ordencod"] ?? 0);

        $ordenes = DaoOrdenes::getOrdenesByUsuario($userId);
        foreach ($ordenes as &$o) {
            $o["ordenfchFmt"] = date("d/m/Y H:i", strtotime($o["ordenfch"]));
            $o["ordentotalFmt"] = number_format((float) $o["ordentotal"], 2);
        }
        unset($o);
        $ordenes = Html::escFilas($ordenes, [
            "ordenest",
            "ordenmoneda",
            "paypal_order_id",
            "paypal_capture_id"
        ]);

        $detalleOrden = [];
        $hasDetalle = false;
        if ($selectedOrdenCod > 0) {
            $ordenFull = DaoOrdenes::getOrdenConDetalle($selectedOrdenCod, $userId);
            if (!empty($ordenFull)) {
                $hasDetalle = true;
                $detalle = $ordenFull["detalle"] ?? [];
                foreach ($detalle as &$d) {
                    $d["productSalidaFmt"] = $d["productSalida"]
                        ? date("d/m/Y H:i", strtotime($d["productSalida"]))
                        : "Por confirmar";
                    $d["precioFmt"] = number_format((float) $d["precio_unitario"], 2);
                    $d["subtotalFmt"] = number_format((float) $d["subtotal"], 2);
                }
                unset($d);
                $detalle = Html::escFilas($detalle, [
                    "productName",
                    "rutaorigen",
                    "rutadestino",
                    "srvnom"
                ]);
                $detalleOrden = [
                    "ordencod" => (int) $ordenFull["ordencod"],
                    "ordenfchFmt" => Html::esc(date("d/m/Y H:i", strtotime($ordenFull["ordenfch"]))),
                    "ordentotalFmt" => number_format((float) $ordenFull["ordentotal"], 2),
                    "ordenmoneda" => Html::esc($ordenFull["ordenmoneda"]),
                    "ordenest" => Html::esc($ordenFull["ordenest"]),
                    "paypal_order_id" => Html::esc($ordenFull["paypal_order_id"] ?? ""),
                    "paypal_capture_id" => Html::esc($ordenFull["paypal_capture_id"] ?? ""),
                    "paypal_payer_email" => Html::esc($ordenFull["paypal_payer_email"] ?? ""),
                    "detalle" => $detalle
                ];
            }
        }

        $viewData = [
            "ordenes" => $ordenes,
            "hasOrdenes" => count($ordenes) > 0,
            "hasDetalle" => $hasDetalle,
            "selectedOrdenCod" => $detalleOrden["ordencod"] ?? 0,
            "selectedOrdenFch" => $detalleOrden["ordenfchFmt"] ?? "",
            "selectedOrdenTotal" => $detalleOrden["ordentotalFmt"] ?? "0.00",
            "selectedOrdenMoneda" => $detalleOrden["ordenmoneda"] ?? "USD",
            "selectedOrdenEst" => $detalleOrden["ordenest"] ?? "",
            "selectedPaypalOrderId" => $detalleOrden["paypal_order_id"] ?? "",
            "selectedPaypalCaptureId" => $detalleOrden["paypal_capture_id"] ?? "",
            "selectedPaypalPayerEmail" => $detalleOrden["paypal_payer_email"] ?? "",
            "selectedCanVerify" => !empty($detalleOrden) &&
                in_array($ordenFull["ordenest"], ["PAYPAL_CREADO", "EN_CONCILIACION"], true) &&
                !empty($ordenFull["paypal_order_id"]),
            "selectedVerifyUrl" => !empty($detalleOrden) && !empty($ordenFull["paypal_order_id"])
                ? Html::esc("index.php?page=Checkout_Accept&ordencod=" . $ordenFull["ordencod"] .
                    "&token=" . urlencode($ordenFull["paypal_order_id"]))
                : "",
            "detalleItems" => $detalleOrden["detalle"] ?? []
        ];

        Renderer::render("checkout/ordenes", $viewData);
    }
}
