<?php

namespace Utilities\PayPal;

class PayPalOrder
{
    private $_request;
    private $_body = array(
        "intent" => "CAPTURE",
        "purchase_units" => array(),
        "application_context" => array(
            "cancel_url" => "",
            "return_url" => ""
        )
    );
    private $_purchaseUnitTemplate = array(
        "reference_id" => "",
        "custom_id" => "",
        "amount" => array(
            "value" => "0.00",
            "currency_code" => "USD",
            "breakdown" => array(
                "item_total" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
                "shipping" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
                "handling" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
                "tax_total" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
                "shipping_discount" => array(
                    "currency_code" => "USD",
                    "value" => "0.00"
                ),
            )
        ),
        "items" => array()
    );
    private $_itemTemplate = array(
        "name" => "",
        "description" => "",
        "sku" => "",
        "unit_amount" => array(
            "currency_code" => "USD",
            "value" => "0.00",
        ),
        "tax" => array(
            "currency_code" => "USD",
            "value" => "0.00",
        ),
        "quantity" => "0",
        "category" => ""
    );

    public function getOrder()
    {
        return $this->_body;
    }

    public function addItem($name, $description, $sku, $price, $tax, $quantity, $category)
    {
        $qty = (int) $quantity;
        $unitPriceCents = $this->toCents($price);
        $unitTaxCents = $this->toCents($tax);
        if ($qty <= 0 || $unitPriceCents < 0 || $unitTaxCents < 0) {
            throw new \InvalidArgumentException("Cantidad, precio o impuesto invalido.");
        }

        $newItem = $this->_itemTemplate;
        $newItem["name"] = mb_substr((string) $name, 0, 127);
        $newItem["description"] = mb_substr((string) $description, 0, 127);
        $newItem["sku"] = mb_substr((string) $sku, 0, 127);
        $newItem["unit_amount"]["value"] = $this->fromCents($unitPriceCents);
        $newItem["tax"]["value"] = $this->fromCents($unitTaxCents);
        $newItem["quantity"] = (string) $qty;
        $newItem["category"] = $category;

        $this->addToBody($newItem, $unitPriceCents, $unitTaxCents);
    }

    private function addToBody($newItem, int $unitPriceCents, int $unitTaxCents)
    {
        $amounts = &$this->_body["purchase_units"][0]["amount"]["breakdown"];
        $itemTotalCents = $this->toCents($amounts["item_total"]["value"]);
        $taxTotalCents = $this->toCents($amounts["tax_total"]["value"]);

        $this->_body["purchase_units"][0]["items"][] = $newItem;
        $qty = (int) $newItem["quantity"];
        $itemTotalCents += $unitPriceCents * $qty;
        $taxTotalCents += $unitTaxCents * $qty;
        $totalCents = $itemTotalCents + $taxTotalCents;

        $amounts["item_total"]["value"] = $this->fromCents($itemTotalCents);
        $amounts["tax_total"]["value"] = $this->fromCents($taxTotalCents);
        $this->_body["purchase_units"][0]["amount"]["value"] = $this->fromCents($totalCents);
    }

    private function toCents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, ".", "");
    }

    public function setCustomId($customId): void
    {
        $this->_body["purchase_units"][0]["custom_id"] = mb_substr(
            (string) $customId,
            0,
            127
        );
    }

    public function __construct($referenceID, $cancel_url, $return_url)
    {
        $this->_body["purchase_units"][] = $this->_purchaseUnitTemplate;
        $this->_body["purchase_units"][0]["reference_id"] = mb_substr((string) $referenceID, 0, 127);
        $this->_body["application_context"]["cancel_url"] = $cancel_url;
        $this->_body["application_context"]["return_url"] = $return_url;
    }
}
