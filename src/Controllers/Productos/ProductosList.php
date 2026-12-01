<?php

namespace Controllers\Productos;

use Controllers\PrivateController;
use Dao\Productos\Productos as DaoProductos;
use Utilities\Context;
use Utilities\Html;
use Utilities\Paging;
use Views\Renderer;

const PRODUCTOS_LIST_VIEW = "productos/productosList";
const PRODUCTOS_CRUD_C = "Controllers\\Productos\\INS";
const PRODUCTOS_CRUD_R = "Controllers\\Productos\\DSP";
const PRODUCTOS_CRUD_U = "Controllers\\Productos\\UPD";
const PRODUCTOS_CRUD_D = "Controllers\\Productos\\DEL";

class ProductosList extends PrivateController
{
    private $partialName = "";
    private $status = "";
    private $orderBy = "";
    private $orderDescending = false;
    private $pageNumber = 1;
    private $itemsPerPage = 10;
    private $viewData = [];
    private $productos = [];
    private $productosCount = 0;
    private $pages = 0;

    public function run(): void
    {
        $this->getParamsFromContext();
        $this->getParams();
        $tmpProductos = DaoProductos::getAllPaginated(
            $this->partialName,
            $this->status,
            $this->orderBy,
            $this->orderDescending,
            $this->pageNumber - 1,
            $this->itemsPerPage
        );
        $this->productos = Html::escFilas(
            $tmpProductos["productos"],
            array("productName", "productDescription", "productImgUrl", "rutaorigen", "rutadestino", "srvnom")
        );
        $this->productosCount = $tmpProductos["total"];
        $this->pages = $this->productosCount > 0 ? (int)ceil($this->productosCount / $this->itemsPerPage) : 1;
        if ($this->pageNumber > $this->pages) {
            $this->pageNumber = $this->pages;
        }
        $this->setParamsToContext();
        $this->setParamsToDataView();
        Renderer::render(PRODUCTOS_LIST_VIEW, $this->viewData);
    }

    private function getParams(): void
    {
        $this->partialName = isset($_GET["partialName"]) ? trim($_GET["partialName"]) : $this->partialName;
        $this->status = isset($_GET["status"]) && in_array($_GET["status"], ["ACT", "INA", "EMP"]) ? $_GET["status"] : $this->status;
        if ($this->status === "EMP") {
            $this->status = "";
        }
        $this->orderBy = isset($_GET["orderBy"]) && in_array($_GET["orderBy"], ["productId", "productName", "productPrice", "productSalida", "productCapacidad", "clear"]) ? $_GET["orderBy"] : $this->orderBy;
        if ($this->orderBy === "clear") {
            $this->orderBy = "";
        }
        $this->orderDescending = isset($_GET["orderDescending"]) ? boolval($_GET["orderDescending"]) : $this->orderDescending;
        $this->pageNumber = isset($_GET["pageNum"]) ? intval($_GET["pageNum"]) : $this->pageNumber;
        $this->itemsPerPage = isset($_GET["itemsPerPage"]) ? intval($_GET["itemsPerPage"]) : $this->itemsPerPage;
        if ($this->itemsPerPage < 1) {
            $this->itemsPerPage = 10;
        }
    }

    private function getParamsFromContext(): void
    {
        $this->partialName = Context::getContextByKey("productos_partialName");
        $this->status = Context::getContextByKey("productos_status");
        $this->orderBy = Context::getContextByKey("productos_orderBy");
        $this->orderDescending = boolval(Context::getContextByKey("productos_orderDescending"));
        $this->pageNumber = intval(Context::getContextByKey("productos_page"));
        $this->itemsPerPage = intval(Context::getContextByKey("productos_itemsPerPage"));
        if ($this->pageNumber < 1) {
            $this->pageNumber = 1;
        }
        if ($this->itemsPerPage < 1) {
            $this->itemsPerPage = 10;
        }
    }

    private function setParamsToContext(): void
    {
        Context::setContext("productos_partialName", $this->partialName, true);
        Context::setContext("productos_status", $this->status, true);
        Context::setContext("productos_orderBy", $this->orderBy, true);
        Context::setContext("productos_orderDescending", $this->orderDescending, true);
        Context::setContext("productos_page", $this->pageNumber, true);
        Context::setContext("productos_itemsPerPage", $this->itemsPerPage, true);
    }

    private function setParamsToDataView(): void
    {
        $this->viewData["partialName"] = Html::esc($this->partialName);
        $this->viewData["status"] = $this->status;
        $this->viewData["orderBy"] = $this->orderBy;
        $this->viewData["orderDescending"] = $this->orderDescending;
        $this->viewData["pageNum"] = $this->pageNumber;
        $this->viewData["itemsPerPage"] = $this->itemsPerPage;
        $this->viewData["productosCount"] = $this->productosCount;
        $this->viewData["pages"] = $this->pages;
        $this->viewData["productos"] = $this->productos;
        if ($this->orderBy !== "") {
            $orderByKey = "Order" . ucfirst($this->orderBy);
            if ($this->orderDescending) {
                $orderByKey .= "Desc";
            }
            $this->viewData[$orderByKey] = true;
        }
        $sortableColumns = array(
            "productId" => "ProductId",
            "productName" => "ProductName",
            "productPrice" => "ProductPrice",
            "productSalida" => "ProductSalida",
            "productCapacidad" => "ProductCapacidad"
        );
        foreach ($sortableColumns as $column => $flag) {
            $this->viewData["OrderBy" . $flag] = ($this->orderBy === $column);
        }
        $statusKey = "status_" . ($this->status === "" ? "EMP" : $this->status);
        $this->viewData[$statusKey] = "selected";
        $this->viewData["create"] = $this->isFeatureAutorized(PRODUCTOS_CRUD_C);
        $this->viewData["read"] = $this->isFeatureAutorized(PRODUCTOS_CRUD_R);
        $this->viewData["update"] = $this->isFeatureAutorized(PRODUCTOS_CRUD_U);
        $this->viewData["delete"] = $this->isFeatureAutorized(PRODUCTOS_CRUD_D);
        $this->viewData["pagination"] = Paging::getPagination(
            $this->productosCount,
            $this->itemsPerPage,
            $this->pageNumber,
            "index.php?page=Productos_ProductosList",
            "Productos_ProductosList"
        );
    }
}
