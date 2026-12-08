<?php

namespace Controllers\Checkout;

use Controllers\PrivateNoLoggedException;
use Controllers\PublicController;
use Dao\Checkout\Ordenes as DaoOrdenes;
use Utilities\CheckoutAccess;
use Utilities\Html;
use Utilities\Security;
use Views\Renderer;

class Error extends PublicController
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
        $reason = (string) ($_GET["reason"] ?? "");
        $mensaje = "El proceso no quedo confirmado. Revisa Mis Ordenes antes de iniciar otro pago.";
        $orden = [];

        if ($reason === "cancelled") {
            $ordencod = (int) ($_GET["ordencod"] ?? 0);
            if ($ordencod > 0) {
                $orden = DaoOrdenes::getOrdenConDetalle($ordencod, $userId);
            } elseif (!empty($_GET["token"])) {
                $existing = DaoOrdenes::getByPayPalOrderId((string) $_GET["token"]);
                if ($existing && (int) $existing["usercod"] === $userId) {
                    $orden = DaoOrdenes::getOrdenConDetalle((int) $existing["ordencod"], $userId);
                }
            }

            if ($orden) {
                if (in_array($orden["ordenest"], ["PAGADO", "EN_CONCILIACION"], true)) {
                    $mensaje = "Esta orden tiene un pago confirmado o pendiente de conciliacion. Revisa su detalle en Mis Ordenes.";
                } elseif (DaoOrdenes::markCancelled((int) $orden["ordencod"], $userId)) {
                    \Dao\Security\Bitacora::log(
                        "Checkout_Error",
                        "Pago cancelado",
                        "Orden local #" . $orden["ordencod"],
                        "PAY",
                        $userId
                    );
                    unset($_SESSION["paypal_checkout"], $_SESSION["orderid"]);
                    $mensaje = "Cancelaste el proceso en PayPal. La orden quedo cancelada y tu carretilla fue liberada sin un pago confirmado.";
                }
            }
        }

        Renderer::render("paypal/error", [
            "mensaje" => Html::esc($mensaje),
            "ordencod" => $orden ? (int) $orden["ordencod"] : 0,
            "hasOrden" => !empty($orden)
        ]);
    }
}
