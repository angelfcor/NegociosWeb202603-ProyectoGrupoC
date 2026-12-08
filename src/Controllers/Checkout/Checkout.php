<?php

namespace Controllers\Checkout;

use Controllers\PrivateNoLoggedException;
use Controllers\PublicController;
use Dao\Cart\Cart as DaoCart;
use Utilities\CheckoutAccess;
use Utilities\Context;
use Utilities\Html;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Paypal\PayPalOrder;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Checkout extends PublicController
{
    private $error = "";

    public function run(): void
    {
        if (!Security::hasActiveSession()) {
            throw new PrivateNoLoggedException();
        }

        if (CheckoutAccess::bloquearSiNoPuedeReservar()) {
            return;
        }

        $user = Security::getUser();
        $userId = (int) $user["userId"];
        $summary = DaoCart::getCartSummary(true, $userId);
        $items = $summary["items"];

        if ($this->isPostBack()) {
            if (!Security::verifyCsrf($_POST["xsftoken"] ?? "")) {
                $this->error = "Token de seguridad invalido. Recarga la pagina e intenta nuevamente.";
            } elseif (empty($items)) {
                $this->error = "Tu carretilla esta vacia.";
            } else {
                $stockOk = true;
                foreach ($items as $item) {
                    if ($item["productStatus"] !== "ACT" || (int) $item["crrctd"] > (int) $item["maxStock"]) {
                        $this->error = "Cupo insuficiente o salida inactiva para: " . $item["productName"];
                        $stockOk = false;
                        break;
                    }
                }

                if ($stockOk) {
                    try {
                        $summary = DaoCart::getValidatedCartForCheckout($userId);
                        $items = $summary["items"];
                        $baseUrl = $this->getBaseUrl();
                        $cancelUrl = $baseUrl . "/index.php?page=Checkout_Error&reason=cancelled";
                        $returnUrl = $baseUrl . "/index.php?page=Checkout_Accept";

                        $referenceId = "ENCAEX-" . $userId . "-" . time();
                        $payPalOrder = new PayPalOrder($referenceId, $cancelUrl, $returnUrl);

                        foreach ($items as $item) {
                            $rutaTxt = trim(($item["rutaorigen"] ?? "") . " -> " . ($item["rutadestino"] ?? ""));
                            $desc = trim(($item["srvnom"] ?? "Cupo") . ($rutaTxt !== "->" ? " | " . $rutaTxt : ""));
                            $payPalOrder->addItem(
                                $item["productName"],
                                $desc,
                                "SAL-" . $item["productId"],
                                (float) $item["crrprc"],
                                0,
                                (int) $item["crrctd"],
                                "PHYSICAL_GOODS"
                            );
                        }

                        $payPalRestApi = new PayPalRestApi(
                            (string) Context::getContextByKey("PAYPAL_CLIENT_ID"),
                            (string) Context::getContextByKey("PAYPAL_CLIENT_SECRET"),
                            (string) Context::getContextByKey("PAYPAL_CLIENT_ENV")
                        );

                        $response = $payPalRestApi->createOrder($payPalOrder);

                        $_SESSION["paypal_checkout"] = [
                            "order_id" => $response->id,
                            "usercod" => $userId,
                            "total" => $summary["totalAmount"]
                        ];
                        $_SESSION["orderid"] = $response->id;

                        $approveUrl = "";
                        if (!empty($response->links) && is_array($response->links)) {
                            foreach ($response->links as $link) {
                                if (($link->rel ?? "") === "approve" && !empty($link->href)) {
                                    $approveUrl = $link->href;
                                    break;
                                }
                            }
                        }

                        if ($approveUrl === "") {
                            throw new \Exception("PayPal no devolvio un enlace de aprobacion.");
                        }

                        header("Location: " . $approveUrl);
                        die();
                    } catch (\Throwable $ex) {
                        error_log($ex->getMessage());
                        $this->error = $ex->getMessage();
                    }
                }
            }
        }

        foreach ($items as &$item) {
            $item["productSalidaFmt"] = $item["productSalida"]
                ? date("d/m/Y H:i", strtotime($item["productSalida"]))
                : "Por confirmar";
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
            "userName" => Html::esc($user["userName"] ?? ""),
            "userEmail" => Html::esc($user["userEmail"] ?? ""),
            "error" => Html::esc($this->error),
            "hasError" => $this->error !== "",
            "xsftoken" => Security::csrfToken()
        ];

        Renderer::render("paypal/checkout", $viewData);
    }

    private function getBaseUrl(): string
    {
        $https = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
        $scheme = $https ? "https" : "http";
        $host = $_SERVER["HTTP_HOST"] ?? "localhost";
        $scriptDir = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/index.php")), "/");
        return $scheme . "://" . $host . $scriptDir;
    }
}
