<?php

namespace Utilities\PayPal;

use Utilities\PayPal\PayPalOrder;

class PayPalRestApi
{
    private $_baseUrl;
    private $_clientId;
    private $_clientSecret;
    private $_token;
    private $_tokenExpiration;
    private $_tokenType;
    private $_tokenScope;
    private $_tokenAppId;
    private $_tokenNonce;

    public function __construct(string $clientId, string $clientSecret, $envrioment = "sandbox")
    {
        $this->_clientId = trim($clientId);
        $this->_clientSecret = trim($clientSecret);
        $env = strtoupper(trim((string) $envrioment));
        if ($env === "PRD" || $env === "PROD" || $env === "LIVE" || $env === "PRODUCTION") {
            $this->_baseUrl = "https://api-m.paypal.com";
        } else {
            $this->_baseUrl = "https://api-m.sandbox.paypal.com";
        }
    }

    private function assertCredentials(): void
    {
        if ($this->_clientId === "" || $this->_clientSecret === "") {
            throw new \Exception("Las credenciales de PayPal (PAYPAL_CLIENT_ID y PAYPAL_CLIENT_SECRET) no estan configuradas en parameters.env.");
        }
    }

    public function getAccessToken()
    {
        $this->assertCredentials();
        if ($this->_token == null || $this->_tokenExpiration < time()) {
            $this->requestAccessToken();
        }
        return $this->_token;
    }

    private function requestAccessToken()
    {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->_baseUrl . "/v1/oauth2/token",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => "grant_type=client_credentials",
            CURLOPT_USERPWD => $this->_clientId . ":" . $this->_clientSecret,
            CURLOPT_HTTPHEADER => array(
                "Content-Type: application/x-www-form-urlencoded"
            ),
        ));

        $rawResponse = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($rawResponse === false || $curlError !== "") {
            throw new \Exception("Error de conexion con PayPal: " . $curlError);
        }

        $response = json_decode($rawResponse);
        if (!$response || $httpCode >= 400 || empty($response->access_token)) {
            $msg = $response->error_description ?? ($response->message ?? "No se pudo autenticar con PayPal.");
            throw new \Exception("Error de autenticacion PayPal (" . $httpCode . "): " . $msg);
        }

        $this->_token = $response->access_token;
        $this->_tokenExpiration = time() + (int) ($response->expires_in ?? 300) - 30;
        $this->_tokenType = $response->token_type ?? "";
        $this->_tokenScope = $response->scope ?? "";
        $this->_tokenAppId = $response->app_id ?? "";
        $this->_tokenNonce = $response->nonce ?? "";
    }

    public function createOrder(PayPalOrder $order, ?string $requestId = null)
    {
        $headers = array(
            "Content-Type: application/json",
            "Authorization: Bearer " . $this->getAccessToken()
        );
        if ($requestId !== null && $requestId !== "") {
            $headers[] = "PayPal-Request-Id: " . $requestId;
        }

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->_baseUrl . "/v2/checkout/orders",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => json_encode($order->getOrder()),
            CURLOPT_HTTPHEADER => $headers,
        ));

        $rawResponse = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($rawResponse === false || $curlError !== "") {
            throw new \Exception("Error de conexion al crear la orden en PayPal: " . $curlError);
        }

        $response = json_decode($rawResponse);
        if (!$response || $httpCode >= 400 || empty($response->id)) {
            $detail = "";
            if (!empty($response->details[0]->description)) {
                $detail = " - " . $response->details[0]->description;
            }
            $msg = ($response->message ?? "No se pudo crear la orden en PayPal.") . $detail;
            throw new \Exception("PayPal createOrder (" . $httpCode . "): " . $msg);
        }

        return $response;
    }

    public function captureOrder($orderId, ?string $requestId = null)
    {
        $headers = array(
            "Content-Type: application/json",
            "Authorization: Bearer " . $this->getAccessToken()
        );
        if ($requestId !== null && $requestId !== "") {
            $headers[] = "PayPal-Request-Id: " . $requestId;
        }

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->_baseUrl . "/v2/checkout/orders/" . urlencode((string) $orderId) . "/capture",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => "{}",
            CURLOPT_HTTPHEADER => $headers,
        ));

        $rawResponse = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($rawResponse === false || $curlError !== "") {
            throw new \Exception("Error de conexion al capturar el pago en PayPal: " . $curlError);
        }

        $response = json_decode($rawResponse);
        if (!$response || $httpCode >= 400) {
            $detail = "";
            if (!empty($response->details[0]->description)) {
                $detail = " - " . $response->details[0]->description;
            }
            $msg = ($response->message ?? "No se pudo capturar el pago en PayPal.") . $detail;
            throw new \Exception("PayPal captureOrder (" . $httpCode . "): " . $msg);
        }

        return $response;
    }

    public function getOrder($orderId)
    {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->_baseUrl . "/v2/checkout/orders/" . urlencode((string) $orderId),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTPHEADER => array(
                "Content-Type: application/json",
                "Authorization: Bearer " . $this->getAccessToken()
            ),
        ));

        $rawResponse = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($rawResponse === false || $curlError !== "") {
            throw new \Exception("Error de conexion al consultar la orden en PayPal: " . $curlError);
        }

        $response = json_decode($rawResponse);
        if (!$response || $httpCode >= 400 || empty($response->id)) {
            $msg = $response->message ?? "No se pudo consultar la orden en PayPal.";
            throw new \Exception("PayPal getOrder (" . $httpCode . "): " . $msg);
        }

        return $response;
    }
}
