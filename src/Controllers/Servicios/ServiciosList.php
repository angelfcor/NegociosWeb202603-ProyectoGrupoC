<?php

namespace Controllers\Servicios;

use Controllers\PrivateController;
use Dao\Servicios\Servicios as DaoServicios;
use Utilities\Context;
use Utilities\Html;
use Utilities\Paging;
use Views\Renderer;

const SERVICIOS_LIST_VIEW = "servicios/serviciosList";
const SERVICIOS_CRUD_C = "Controllers\\Servicios\\INS";
const SERVICIOS_CRUD_R = "Controllers\\Servicios\\DSP";
const SERVICIOS_CRUD_U = "Controllers\\Servicios\\UPD";
const SERVICIOS_CRUD_D = "Controllers\\Servicios\\DEL";

class ServiciosList extends PrivateController
{
    private $partialName = "";
    private $status = "";
    private $orderBy = "";
    private $orderDescending = false;
    private $pageNumber = 1;
    private $itemsPerPage = 10;
    private $viewData = [];
    private $servicios = [];
    private $serviciosCount = 0;
    private $pages = 0;

    public function run(): void
    {
        $this->getParamsFromContext();
        $this->getParams();
        $tmpServicios = DaoServicios::getAllPaginated(
            $this->partialName,
            $this->status,
            $this->orderBy,
            $this->orderDescending,
            $this->pageNumber - 1,
            $this->itemsPerPage
        );
        $this->servicios = Html::escFilas($tmpServicios["servicios"], array("srvnom", "srvdsc"));
        $this->serviciosCount = $tmpServicios["total"];
        $this->pages = $this->serviciosCount > 0 ? (int)ceil($this->serviciosCount / $this->itemsPerPage) : 1;
        if ($this->pageNumber > $this->pages) {
            $this->pageNumber = $this->pages;
        }
        $this->setParamsToContext();
        $this->setParamsToDataView();
        Renderer::render(SERVICIOS_LIST_VIEW, $this->viewData);
    }

    private function getParams(): void
    {
        $this->partialName = isset($_GET["partialName"]) ? trim($_GET["partialName"]) : $this->partialName;
        $this->status = isset($_GET["status"]) && in_array($_GET["status"], ["ACT", "INA", "EMP"]) ? $_GET["status"] : $this->status;
        if ($this->status === "EMP") {
            $this->status = "";
        }
        $this->orderBy = isset($_GET["orderBy"]) && in_array($_GET["orderBy"], ["srvcod", "srvnom", "srvdsc", "clear"]) ? $_GET["orderBy"] : $this->orderBy;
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
        $this->partialName = Context::getContextByKey("servicios_partialName");
        $this->status = Context::getContextByKey("servicios_status");
        $this->orderBy = Context::getContextByKey("servicios_orderBy");
        $this->orderDescending = boolval(Context::getContextByKey("servicios_orderDescending"));
        $this->pageNumber = intval(Context::getContextByKey("servicios_page"));
        $this->itemsPerPage = intval(Context::getContextByKey("servicios_itemsPerPage"));
        if ($this->pageNumber < 1) {
            $this->pageNumber = 1;
        }
        if ($this->itemsPerPage < 1) {
            $this->itemsPerPage = 10;
        }
    }

    private function setParamsToContext(): void
    {
        Context::setContext("servicios_partialName", $this->partialName, true);
        Context::setContext("servicios_status", $this->status, true);
        Context::setContext("servicios_orderBy", $this->orderBy, true);
        Context::setContext("servicios_orderDescending", $this->orderDescending, true);
        Context::setContext("servicios_page", $this->pageNumber, true);
        Context::setContext("servicios_itemsPerPage", $this->itemsPerPage, true);
    }

    private function setParamsToDataView(): void
    {
        $this->viewData["partialName"] = Html::esc($this->partialName);
        $this->viewData["status"] = $this->status;
        $this->viewData["orderBy"] = $this->orderBy;
        $this->viewData["orderDescending"] = $this->orderDescending;
        $this->viewData["pageNum"] = $this->pageNumber;
        $this->viewData["itemsPerPage"] = $this->itemsPerPage;
        $this->viewData["serviciosCount"] = $this->serviciosCount;
        $this->viewData["pages"] = $this->pages;
        $this->viewData["servicios"] = $this->servicios;
        if ($this->orderBy !== "") {
            $orderByKey = "Order" . ucfirst($this->orderBy);
            if ($this->orderDescending) {
                $orderByKey .= "Desc";
            }
            $this->viewData[$orderByKey] = true;
        }
        $sortableColumns = array(
            "srvcod" => "Srvcod",
            "srvnom" => "Srvnom",
            "srvdsc" => "Srvdsc"
        );
        foreach ($sortableColumns as $column => $flag) {
            $this->viewData["OrderBy" . $flag] = ($this->orderBy === $column);
        }
        $statusKey = "status_" . ($this->status === "" ? "EMP" : $this->status);
        $this->viewData[$statusKey] = "selected";
        $this->viewData["create"] = $this->isFeatureAutorized(SERVICIOS_CRUD_C);
        $this->viewData["read"] = $this->isFeatureAutorized(SERVICIOS_CRUD_R);
        $this->viewData["update"] = $this->isFeatureAutorized(SERVICIOS_CRUD_U);
        $this->viewData["delete"] = $this->isFeatureAutorized(SERVICIOS_CRUD_D);
        $this->viewData["pagination"] = Paging::getPagination(
            $this->serviciosCount,
            $this->itemsPerPage,
            $this->pageNumber,
            "index.php?page=Servicios_ServiciosList",
            "Servicios_ServiciosList"
        );
    }
}
