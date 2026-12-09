<?php

namespace Controllers\Checkout;

use Controllers\PrivateNoLoggedException;
use Controllers\PublicController;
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
        $dataview = [
            "hasError" => false,
            "error" => "",
            "orden" => [],
            "hasOrden" => false,
            "detalle" => [],
            "orderjson" => ""
        ];
        $paypalResult = null;
        $needsReconciliation = false;
        $orden = [];

        try {
            if ($token === "") {
                throw new \UnexpectedValueException("No se recibio el token de PayPal.");
            }

            DaoOrdenes::expirePendingOrders();
            $existing = DaoOrdenes::getByPayPalOrderId($token);
            if ($existing) {
                if ((int) $existing["usercod"] !== $userId) {
                    throw new \UnexpectedValueException("La orden no pertenece al usuario autenticado.");
                }
                $orden = DaoOrdenes::getOrdenConDetalle((int) $existing["ordencod"], $userId);
            } else {
                $session = $_SESSION["paypal_checkout"] ?? [];
                if (
                    empty($session) ||
                    (int) ($session["usercod"] ?? 0) !== $userId ||
                    ($session["order_id"] ?? "") !== $token
                ) {
                    throw new \UnexpectedValueException("La sesion de pago no coincide o ya expiro.");
                }
                $orden = DaoOrdenes::getOrdenConDetalle((int) $session["ordencod"], $userId);
                if (
                    !$orden ||
                    ($session["checkout_uuid"] ?? "") !== $orden["checkout_uuid"]
                ) {
                    throw new \UnexpectedValueException("La orden local no coincide con la sesion.");
                }
            }

            if (!$orden) {
                throw new \UnexpectedValueException("No se encontro la orden local.");
            }
            if (
                isset($_GET["ordencod"]) &&
                (int) $_GET["ordencod"] !== (int) $orden["ordencod"]
            ) {
                throw new \UnexpectedValueException("El identificador de retorno no coincide.");
            }
            if ($orden["ordenest"] === "PAGADO") {
                unset($_SESSION["paypal_checkout"], $_SESSION["orderid"]);
                $dataview = $this->formatOrdenViewData($orden, $dataview);
                Renderer::render("paypal/accept", $dataview);
                return;
            }
            if (!in_array(
                $orden["ordenest"],
                ["PENDIENTE", "PAYPAL_CREADO", "EN_CONCILIACION"],
                true
            )) {
                throw new \UnexpectedValueException("Esta orden ya no esta activa para pagar.");
            }

            DaoOrdenes::associatePayPalOrder(
                (int) $orden["ordencod"],
                $userId,
                $token
            );
            $payPalRestApi = new PayPalRestApi(
                (string) Context::getContextByKey("PAYPAL_CLIENT_ID"),
                (string) Context::getContextByKey("PAYPAL_CLIENT_SECRET"),
                (string) Context::getContextByKey("PAYPAL_CLIENT_ENV")
            );
            $paypalResult = $payPalRestApi->getOrder($token);
            if (($paypalResult->status ?? "") !== "COMPLETED") {
                try {
                    $paypalResult = $payPalRestApi->captureOrder(
                        $token,
                        "capture-" . $orden["checkout_uuid"]
                    );
                    $needsReconciliation = true;
                } catch (\Throwable $captureException) {
                    try {
                        $paypalResult = $payPalRestApi->getOrder($token);
                    } catch (\Throwable $verificationException) {
                        $needsReconciliation = true;
                        error_log($verificationException->getMessage());
                        throw $captureException;
                    }
                    if (($paypalResult->status ?? "") !== "COMPLETED") {
                        $needsReconciliation = false;
                        throw new \UnexpectedValueException(
                            "PayPal todavia no confirma la captura. Puedes revisar tu orden nuevamente."
                        );
                    }
                    $needsReconciliation = true;
                }
            } else {
                $needsReconciliation = true;
            }

            // La respuesta de /capture puede omitir custom_id, amount o items.
            // Se vuelve a consultar la orden completa antes de validar y persistir.
            $paypalResult = $payPalRestApi->getOrder($token);
            $capture = DaoOrdenes::validatePayPalCapture($paypalResult, $orden);
            $ordencod = DaoOrdenes::finalizarPago(
                (int) $orden["ordencod"],
                $userId,
                $capture["captureId"],
                $capture["payerEmail"],
                $capture["rawJson"]
            );
            $needsReconciliation = false;
            \Dao\Security\Bitacora::log(
                "Checkout_Accept",
                "Pago confirmado",
                "Orden local #" . $ordencod . "; captura " . $capture["captureId"],
                "PAY",
                $userId
            );
            unset($_SESSION["paypal_checkout"], $_SESSION["orderid"]);

            $orden = DaoOrdenes::getOrdenConDetalle($ordencod, $userId);
            $dataview = $this->formatOrdenViewData($orden, $dataview);
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            if ($needsReconciliation && !empty($orden)) {
                $captureId = (string) (
                    $paypalResult->purchase_units[0]->payments->captures[0]->id ?? ""
                );
                $rawJson = is_object($paypalResult)
                    ? (json_encode($paypalResult, JSON_PRETTY_PRINT) ?: "{}")
                    : "{}";
                try {
                    DaoOrdenes::markNeedsReconciliation(
                        (int) $orden["ordencod"],
                        $userId,
                        $captureId,
                        $rawJson,
                        $ex->getMessage()
                    );
                } catch (\Throwable $stateException) {
                    error_log($stateException->getMessage());
                }
                \Dao\Security\Bitacora::log(
                    "Checkout_Accept",
                    "Orden en conciliacion",
                    "Orden local #" . $orden["ordencod"],
                    "PAY",
                    $userId
                );
                $dataview["error"] = Html::esc(
                    "PayPal confirmo el pago o su estado quedo por verificar. " .
                    "La orden quedo en conciliacion; no inicies otro pago y revisa Mis Ordenes."
                );
            } else {
                $dataview["error"] = Html::esc(
                    $ex instanceof \UnexpectedValueException
                        ? $ex->getMessage()
                        : "No pudimos verificar el pago. No se registro una orden pagada; revisa Mis Ordenes antes de reintentar."
                );
            }
            $dataview["hasError"] = true;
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
