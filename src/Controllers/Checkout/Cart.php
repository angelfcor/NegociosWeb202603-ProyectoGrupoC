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
        if (CheckoutAccess::bloquearSiEsAdministrador()) {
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
                    $cantidad = intval($_POST["cantidad"] ?? 0);
                    $res = DaoCart::addOrUpdateItem($isLogged, $ownerId, $productId, $cantidad, true);
                    if ($res["ok"]) {
                        $this->mensaje = $res["msg"];
                    } else {
                        $this->error = $res["msg"];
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
            $item["disponibleAhora"] = intval($item["maxStock"]) > 0 && $item["productStatus"] === "ACT";
        }
        unset($item);

        $items = Html::escFilas($items, [
            "productName",
            "rutaorigen",
            "rutadestino",
            "srvnom"
        ]);

        $viewData = [
            "items" => $items,
            "hasItems" => count($items) > 0,
            "totalItems" => $summary["totalItems"],
            "totalLibras" => $summary["totalLibras"],
            "totalAmount" => $summary["totalAmount"],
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
