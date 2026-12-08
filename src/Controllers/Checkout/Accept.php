<?php

namespace Controllers\Checkout;

use Controllers\PrivateNoLoggedException;
use Controllers\PublicController;
use Dao\Cart\Cart as DaoCart;
use Dao\Checkout\Ordenes as DaoOrdenes;
use Utilities\CheckoutAccess;
use Utilities\Context;
use Utilities\Html;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Security;
use Views\Renderer;

class Accept extends PublicController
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
        $token = trim((string) ($_GET["token"] ?? ""));
        $sessionToken = $_SESSION["paypal_checkout"]["order_id"] ?? ($_SESSION["orderid"] ?? "");

        $dataview = [
            "hasError" => false,
            "error" => "",
            "orden" => [],
            "hasOrden" => false,
            "detalle" => [],
            "orderjson" => ""
        ];

        try {
            if ($token === "") {
                throw new \Exception("No se recibio el token de confirmacion de PayPal.");
            }

            $existing = DaoOrdenes::getByPayPalOrderId($token);
            if ($existing && (int) $existing["usercod"] === $userId) {
                $orden = DaoOrdenes::getOrdenConDetalle((int) $existing["ordencod"], $userId);
                $dataview = $this->formatOrdenViewData($orden, $dataview);
                Renderer::render("paypal/accept", $dataview);
                return;
            }

            if ($sessionToken === "" || $token !== $sessionToken) {
                throw new \Exception("La sesion de pago no coincide o ya expiro.");
            }

            $summary = DaoCart::getCartSummary(true, $userId);
            if (empty($summary["items"])) {
                throw new \Exception("Tu carretilla esta vacia; no hay articulos para confirmar.");
            }

            $payPalRestApi = new PayPalRestApi(
                (string) Context::getContextByKey("PAYPAL_CLIENT_ID"),
                (string) Context::getContextByKey("PAYPAL_CLIENT_SECRET"),
                (string) Context::getContextByKey("PAYPAL_CLIENT_ENV")
            );

            $result = $payPalRestApi->captureOrder($token);

            if (($result->status ?? "") !== "COMPLETED") {
                throw new \Exception("PayPal no completo la captura del pago (estado: " . ($result->status ?? "DESCONOCIDO") . ").");
            }

            $captureId = (string) ($result->purchase_units[0]->payments->captures[0]->id ?? "");
            $payerEmail = (string) ($result->payer->email_address ?? "");
            $rawJson = json_encode($result, JSON_PRETTY_PRINT);

            $ordencod = DaoOrdenes::confirmarPagoPayPal(
                $userId,
                $summary["items"],
                $token,
                $captureId,
                $payerEmail,
                $rawJson ?: "{}"
            );

            unset($_SESSION["paypal_checkout"], $_SESSION["orderid"]);

            $orden = DaoOrdenes::getOrdenConDetalle($ordencod, $userId);
            $dataview = $this->formatOrdenViewData($orden, $dataview);
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            $dataview["hasError"] = true;
            $dataview["error"] = Html::esc($ex->getMessage());
        }

        Renderer::render("paypal/accept", $dataview);
    }

    private function formatOrdenViewData(array $orden, array $dataview): array
    {
        if (empty($orden)) {
            $dataview["hasError"] = true;
            $dataview["error"] = "No se encontro el detalle de la orden.";
            return $dataview;
        }

        $detalle = $orden["detalle"] ?? [];
        foreach ($detalle as &$item) {
            $item["productSalidaFmt"] = $item["productSalida"]
                ? date("d/m/Y H:i", strtotime($item["productSalida"]))
                : "Por confirmar";
            $item["precioFmt"] = number_format((float) $item["precio_unitario"], 2);
            $item["subtotalFmt"] = number_format((float) $item["subtotal"], 2);
        }
        unset($item);

        $detalle = Html::escFilas($detalle, [
            "productName",
            "rutaorigen",
            "rutadestino",
            "srvnom"
        ]);

        $dataview["hasOrden"] = true;
        $dataview["ordencod"] = (int) $orden["ordencod"];
        $dataview["ordenfch"] = Html::esc(date("d/m/Y H:i", strtotime($orden["ordenfch"])));
        $dataview["ordentotal"] = number_format((float) $orden["ordentotal"], 2);
        $dataview["ordenmoneda"] = Html::esc($orden["ordenmoneda"]);
        $dataview["ordenest"] = Html::esc($orden["ordenest"]);
        $dataview["paypal_order_id"] = Html::esc($orden["paypal_order_id"] ?? "");
        $dataview["paypal_capture_id"] = Html::esc($orden["paypal_capture_id"] ?? "");
        $dataview["paypal_payer_email"] = Html::esc($orden["paypal_payer_email"] ?? "");
        $dataview["detalle"] = $detalle;

        return $dataview;
    }
}
