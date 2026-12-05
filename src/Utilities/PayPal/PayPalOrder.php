<?php

namespace Utilities\Paypal;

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
        $unitPrice = round((float) $price, 2);
        $unitTax = round((float) $tax, 2);
        $qty = max(1, (int) $quantity);

        $newItem = $this->_itemTemplate;
        $newItem["name"] = mb_substr((string) $name, 0, 127);
        $newItem["description"] = mb_substr((string) $description, 0, 127);
        $newItem["sku"] = mb_substr((string) $sku, 0, 127);
        $newItem["unit_amount"]["value"] = number_format($unitPrice, 2, ".", "");
        $newItem["tax"]["value"] = number_format($unitTax, 2, ".", "");
        $newItem["quantity"] = (string) $qty;
        $newItem["category"] = $category;

        $this->addToBody($newItem);
    }

    private function addToBody($newItem)
    {
        $itemTotal = (float) $this->_body["purchase_units"][0]["amount"]["breakdown"]["item_total"]["value"];
        $taxTotal = (float) $this->_body["purchase_units"][0]["amount"]["breakdown"]["tax_total"]["value"];

        $this->_body["purchase_units"][0]["items"][] = $newItem;
        $qty = (int) $newItem["quantity"];
        $itemTotal = round($itemTotal + ((float) $newItem["unit_amount"]["value"] * $qty), 2);
        $taxTotal = round($taxTotal + ((float) $newItem["tax"]["value"] * $qty), 2);
        $total = round($itemTotal + $taxTotal, 2);

        $this->_body["purchase_units"][0]["amount"]["breakdown"]["item_total"]["value"] = number_format($itemTotal, 2, ".", "");
        $this->_body["purchase_units"][0]["amount"]["breakdown"]["tax_total"]["value"] = number_format($taxTotal, 2, ".", "");
        $this->_body["purchase_units"][0]["amount"]["value"] = number_format($total, 2, ".", "");
    }

    public function __construct($referenceID, $cancel_url, $return_url)
    {
        $this->_body["purchase_units"][] = $this->_purchaseUnitTemplate;
        $this->_body["purchase_units"][0]["reference_id"] = mb_substr((string) $referenceID, 0, 127);
        $this->_body["application_context"]["cancel_url"] = $cancel_url;
        $this->_body["application_context"]["return_url"] = $return_url;
    }
}
