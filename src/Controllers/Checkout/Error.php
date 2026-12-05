<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Utilities\Html;
use Views\Renderer;

class Error extends PublicController
{
    public function run(): void
    {
        $reason = $_GET["reason"] ?? "";
        $mensaje = ($reason === "cancelled")
            ? "Cancelaste el pago en PayPal. Tus libras siguen reservadas en tu carretilla."
            : "Ocurrió un problema al procesar el pago con PayPal. No se realizó ningún cobro.";

        Renderer::render("paypal/error", [
            "mensaje" => Html::esc($mensaje)
        ]);
    }
}
