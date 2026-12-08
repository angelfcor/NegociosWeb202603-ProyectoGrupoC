<?php

namespace Controllers\Checkout;

use Controllers\PrivateNoLoggedException;
use Controllers\PublicController;
use Dao\Cart\Cart as DaoCart;
use Dao\Checkout\Ordenes as DaoOrdenes;
use Utilities\CheckoutAccess;
use Utilities\Context;
use Utilities\Html;
use Utilities\PayPal\PayPalOrder;
use Utilities\PayPal\PayPalRestApi;
use Utilities\Security;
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

        if ($this->isPostBack()) {
            if (!Security::verifyCsrf($_POST["xsftoken"] ?? "")) {
                $this->error = "Token de seguridad invalido. Recarga la pagina e intenta nuevamente.";
            } else {
                $ordencod = 0;
                try {
                    $summary = DaoCart::getValidatedCartForCheckout(
                        $userId,
                        function (array $validatedSummary, $conn) use ($userId) {
                            return DaoOrdenes::createPendingOrder($userId, $validatedSummary, $conn);
                        }
                    );
                    $ordencod = (int) $summary["ordencod"];
                    $checkoutUuid = (string) $summary["checkout_uuid"];
                    $baseUrl = $this->getBaseUrl();
                    $cancelUrl = $baseUrl . "/index.php?page=Checkout_Error&reason=cancelled&ordencod=" . $ordencod;
                    $returnUrl = $baseUrl . "/index.php?page=Checkout_Accept&ordencod=" . $ordencod;

                    $payPalOrder = new PayPalOrder($checkoutUuid, $cancelUrl, $returnUrl);
                    $payPalOrder->setCustomId($ordencod);
                    foreach ($summary["items"] as $item) {
                        $rutaTxt = trim(($item["rutaorigen"] ?? "") . " -> " . ($item["rutadestino"] ?? ""));
                        $desc = trim(($item["srvnom"] ?? "Cupo") . ($rutaTxt !== "->" ? " | " . $rutaTxt : ""));
                        $payPalOrder->addItem(
                            $item["productName"],
                            $desc,
                            "SAL-" . $item["productId"],
                            $item["crrprc"],
                            0,
                            (int) $item["crrctd"],
                            "PHYSICAL_GOODS"
                        );
                    }

                    $paypalBody = $payPalOrder->getOrder();
                    if ($paypalBody["purchase_units"][0]["amount"]["value"] !== $summary["totalAmount"]) {
                        throw new \RuntimeException("El total calculado para PayPal no coincide.");
                    }

                    $payPalRestApi = new PayPalRestApi(
                        (string) Context::getContextByKey("PAYPAL_CLIENT_ID"),
                        (string) Context::getContextByKey("PAYPAL_CLIENT_SECRET"),
                        (string) Context::getContextByKey("PAYPAL_CLIENT_ENV")
                    );
                    $response = $payPalRestApi->createOrder(
                        $payPalOrder,
                        "create-" . $checkoutUuid
                    );
                    $approveUrl = $this->getApproveUrl($response);
                    if ($approveUrl === "") {
                        throw new \RuntimeException("PayPal no devolvio un enlace de aprobacion valido.");
                    }

                    DaoOrdenes::markPayPalCreated($ordencod, $userId, (string) $response->id);
                    \Dao\Security\Bitacora::log(
                        "Checkout_Checkout",
                        "Orden PayPal creada",
                        "Orden local #" . $ordencod,
                        "PAY",
                        $userId
                    );
                    $_SESSION["paypal_checkout"] = [
                        "ordencod" => $ordencod,
                        "checkout_uuid" => $checkoutUuid,
                        "order_id" => (string) $response->id,
                        "usercod" => $userId,
                        "total" => $summary["totalAmount"]
                    ];
                    $_SESSION["orderid"] = (string) $response->id;

                    header("Location: " . $approveUrl);
                    die();
                } catch (\UnexpectedValueException $ex) {
                    if ($ordencod > 0) {
                        try {
                            DaoOrdenes::markErrorAndRelease($ordencod, $userId, $ex->getMessage());
                        } catch (\Throwable $releaseException) {
                            error_log($releaseException->getMessage());
                        }
                    }
                    $this->error = $ex->getMessage();
                } catch (\Throwable $ex) {
                    if ($ordencod > 0) {
                        try {
                            DaoOrdenes::markErrorAndRelease($ordencod, $userId, $ex->getMessage());
                        } catch (\Throwable $releaseException) {
                            error_log($releaseException->getMessage());
                        }
                    }
                    error_log($ex->getMessage());
                    $this->error = "No pudimos iniciar el pago con PayPal. No se confirmo ningun cobro; revisa tus ordenes e intenta nuevamente.";
                }
            }
        }

        $items = $summary["items"];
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

        if ($summary["hasBlockingItems"] && $this->error === "") {
            $this->error = "Hay reservas vencidas, pagos en curso o cantidades que debes revisar en la carretilla.";
        }

        $viewData = [
            "items" => $items,
            "hasItems" => count($items) > 0,
            "canCheckout" => count($items) > 0 && !$summary["hasBlockingItems"],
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

    private function getApproveUrl($response): string
    {
        foreach ((array) ($response->links ?? []) as $link) {
            if (($link->rel ?? "") !== "approve" || empty($link->href)) {
                continue;
            }
            $url = (string) $link->href;
            $parts = parse_url($url);
            $host = strtolower((string) ($parts["host"] ?? ""));
            $validHost = $host === "paypal.com" ||
                ($host !== "" && substr($host, -11) === ".paypal.com");
            if (($parts["scheme"] ?? "") === "https" && $validHost) {
                return $url;
            }
        }
        return "";
    }

    private function getBaseUrl(): string
    {
        $configured = rtrim((string) Context::getContextByKey("APP_BASE_URL"), "/");
        if ($configured !== "") {
            $parts = parse_url($configured);
            if (
                $parts === false ||
                !in_array($parts["scheme"] ?? "", ["http", "https"], true) ||
                empty($parts["host"])
            ) {
                throw new \UnexpectedValueException("APP_BASE_URL no es una URL valida.");
            }
            return $configured;
        }

        $https = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
        $scheme = $https ? "https" : "http";
        $host = (string) ($_SERVER["SERVER_NAME"] ?? "localhost");
        if (!preg_match('/^[a-z0-9.-]+$/i', $host)) {
            $host = "localhost";
        }
        $port = (int) ($_SERVER["SERVER_PORT"] ?? ($https ? 443 : 80));
        $portSuffix = ($https && $port !== 443) || (!$https && $port !== 80)
            ? ":" . $port
            : "";
        $scriptDir = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/index.php")), "/");
        if ($scriptDir === ".") {
            $scriptDir = "";
        }
        return $scheme . "://" . $host . $portSuffix . $scriptDir;
    }
}
