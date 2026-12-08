<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Dao\Cart\Cart as DaoCart;
use Utilities\Cart\CartFns;
use Utilities\CheckoutAccess;
use Utilities\Html;
use Utilities\Security;
use Views\Renderer;

class Cart extends PublicController
{
    private $mensaje = "";
    private $error = "";

    public function run(): void
    {
        if (CheckoutAccess::bloquearSiNoPuedeReservar()) {
            return;
        }

        $isLogged = Security::isLogged();
        $ownerId = $isLogged ? (int) Security::getUserId() : CartFns::getAnonCartId(true);

        if ($this->isPostBack()) {
            if (!Security::verifyCsrf($_POST["xsftoken"] ?? "")) {
                $this->error = "Token de seguridad invalido. Intenta de nuevo.";
            } else {
                $action = $_POST["action"] ?? "";
                $productId = intval($_POST["productId"] ?? 0);

                if ($action === "update") {
                    $cantidad = filter_var(
                        $_POST["cantidad"] ?? null,
                        FILTER_VALIDATE_INT,
                        ["options" => ["min_range" => 0, "max_range" => 100000]]
                    );
                    if ($cantidad === false) {
                        $this->error = "Ingresa una cantidad entera de libras valida.";
                    } else {
                        $res = DaoCart::addOrUpdateItem($isLogged, $ownerId, $productId, $cantidad, true);
                        if ($res["ok"]) {
                            $this->mensaje = $res["msg"];
                        } else {
                            $this->error = $res["msg"];
                        }
                    }
                } elseif ($action === "remove") {
                    DaoCart::removeItem($isLogged, $ownerId, $productId);
                    $this->mensaje = "Salida eliminada de la carretilla.";
                } elseif ($action === "clear") {
                    DaoCart::clearCart($isLogged, $ownerId);
                    $this->mensaje = "Carretilla vaciada.";
                }
            }
        }

        $summary = DaoCart::getCartSummary($isLogged, $ownerId);
        $items = $summary["items"];

        foreach ($items as &$item) {
            $item["productSalidaFmt"] = $item["productSalida"]
                ? date("d/m/Y H:i", strtotime($item["productSalida"]))
                : "Por confirmar";
            $item["disponibleAhora"] = !empty($item["puedeComprar"]);
        }
        unset($item);

        $items = Html::escFilas($items, [
            "productName",
            "rutaorigen",
            "rutadestino",
            "srvnom"
        ]);

        $transferNotice = CartFns::consumeTransferNotice();
        if ($transferNotice !== "") {
            $this->mensaje = trim($this->mensaje . " " . $transferNotice);
        }

        $viewData = [
            "items" => $items,
            "hasItems" => count($items) > 0,
            "totalItems" => $summary["totalItems"],
            "totalLibras" => $summary["totalLibras"],
            "totalAmount" => $summary["totalAmount"],
            "canCheckout" => count($items) > 0 && !$summary["hasBlockingItems"],
            "isLogged" => $isLogged,
            "mensaje" => Html::esc($this->mensaje),
            "hasMensaje" => $this->mensaje !== "",
            "error" => Html::esc($this->error),
            "hasError" => $this->error !== "",
            "xsftoken" => Security::csrfToken()
        ];

        Renderer::render("checkout/cart", $viewData);
    }
}
