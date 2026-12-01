<?php

namespace Dao\Productos;

use Dao\Table;

const PRODUCTOS_SELECT_COLUMNS = "p.productId, p.productName, p.productDescription, p.productPrice,
    p.productImgUrl, p.productStock, p.productCapacidad, p.productSalida, p.rutacod, p.srvcod,
    p.productStatus, r.rutaorigen, r.rutadestino, s.srvnom,
    case when p.productStatus = 'ACT' then 'Activa'
         when p.productStatus = 'INA' then 'Inactiva'
         else 'Sin Asignar' end as productStatusDsc";
const PRODUCTOS_SELECT_FROM = " FROM products p
    LEFT JOIN rutas r ON p.rutacod = r.rutacod
    LEFT JOIN servicios s ON p.srvcod = s.srvcod";
const PRODUCTOS_SELECT_ALL = "SELECT " . PRODUCTOS_SELECT_COLUMNS . PRODUCTOS_SELECT_FROM;
const PRODUCTOS_SELECT_BY_ID = "SELECT " . PRODUCTOS_SELECT_COLUMNS . PRODUCTOS_SELECT_FROM . " WHERE p.productId = :productId;";
const PRODUCTOS_INSERT = "INSERT INTO products
    (productName, productDescription, productPrice, productImgUrl, productStock, productCapacidad, productSalida, rutacod, srvcod, productStatus)
    VALUES
    (:productName, :productDescription, :productPrice, :productImgUrl, :productStock, :productCapacidad, :productSalida, :rutacod, :srvcod, :productStatus);";
const PRODUCTOS_UPDATE = "UPDATE products SET
    productName = :productName,
    productDescription = :productDescription,
    productPrice = :productPrice,
    productImgUrl = :productImgUrl,
    productStock = :productStock,
    productCapacidad = :productCapacidad,
    productSalida = :productSalida,
    rutacod = :rutacod,
    srvcod = :srvcod,
    productStatus = :productStatus
    WHERE productId = :productId;";
const PRODUCTOS_DELETE = "UPDATE products SET productStatus = 'INA' WHERE productId = :productId;";

class Productos extends Table
{
    private function __construct()
    {
        throw new \Exception('Not implemented');
    }
    private function __clone()
    {
        throw new \Exception('Not implemented');
    }

    public static function getAll(): array
    {
        return self::obtenerRegistros(
            PRODUCTOS_SELECT_ALL . " ORDER BY p.productSalida ASC, p.productName ASC"
        );
    }

    public static function getAllPaginated(
        string $partialName = "",
        string $status = "",
        string $orderBy = "",
        bool $orderDescending = false,
        int $page = 0,
        int $itemsPerPage = 10
    ): array {
        $sqlstr = "SELECT " . PRODUCTOS_SELECT_COLUMNS . PRODUCTOS_SELECT_FROM;
        $sqlstrCount = "SELECT COUNT(*) as count FROM products p
            LEFT JOIN rutas r ON p.rutacod = r.rutacod
            LEFT JOIN servicios s ON p.srvcod = s.srvcod";
        $conditions = [];
        $params = [];
        if ($partialName != "") {
            $conditions[] = "(p.productName LIKE :partialNombre OR r.rutaorigen LIKE :partialOrigen OR r.rutadestino LIKE :partialDestino)";
            $params["partialNombre"] = "%" . $partialName . "%";
            $params["partialOrigen"] = "%" . $partialName . "%";
            $params["partialDestino"] = "%" . $partialName . "%";
        }
        if (!in_array($status, ["ACT", "INA", ""])) {
            throw new \Exception("Error Processing Request Status has invalid value");
        }
        if ($status != "") {
            $conditions[] = "p.productStatus = :status";
            $params["status"] = $status;
        }
        if (count($conditions) > 0) {
            $sqlstr .= " WHERE " . implode(" AND ", $conditions);
            $sqlstrCount .= " WHERE " . implode(" AND ", $conditions);
        }
        if (!in_array($orderBy, ["productId", "productName", "productPrice", "productSalida", "productCapacidad", ""])) {
            throw new \Exception("Error Processing Request OrderBy has invalid value");
        }
        if ($orderBy != "") {
            $sqlstr .= " ORDER BY p." . $orderBy;
            if ($orderDescending) {
                $sqlstr .= " DESC";
            }
        }
        $numeroDeRegistros = self::obtenerUnRegistro($sqlstrCount, $params)["count"];
        $pagesCount = ceil($numeroDeRegistros / $itemsPerPage);
        if ($page > $pagesCount - 1) {
            $page = $pagesCount - 1;
        }
        if ($page < 0) {
            $page = 0;
        }
        $sqlstr .= " LIMIT :desde, :items;";
        $params["desde"] = (int)($page * $itemsPerPage);
        $params["items"] = (int)$itemsPerPage;
        $registros = self::obtenerRegistros($sqlstr, $params);
        return [
            "productos" => $registros,
            "total" => $numeroDeRegistros,
            "page" => $page,
            "itemsPerPage" => $itemsPerPage
        ];
    }

    public static function getById(int $productId)
    {
        return self::obtenerUnRegistro(
            PRODUCTOS_SELECT_BY_ID,
            [
                "productId" => $productId
            ]
        );
    }

    public static function new(
        string $productName,
        string $productDescription,
        float $productPrice,
        string $productImgUrl,
        int $productStock,
        int $productCapacidad,
        string $productSalida,
        int $rutacod,
        int $srvcod,
        string $productStatus
    ) {
        return self::executeNonQuery(
            PRODUCTOS_INSERT,
            [
                "productName" => $productName,
                "productDescription" => $productDescription,
                "productPrice" => $productPrice,
                "productImgUrl" => $productImgUrl,
                "productStock" => $productStock,
                "productCapacidad" => $productCapacidad,
                "productSalida" => $productSalida,
                "rutacod" => $rutacod,
                "srvcod" => $srvcod,
                "productStatus" => $productStatus
            ]
        );
    }

    public static function update(
        string $productName,
        string $productDescription,
        float $productPrice,
        string $productImgUrl,
        int $productStock,
        int $productCapacidad,
        string $productSalida,
        int $rutacod,
        int $srvcod,
        string $productStatus,
        int $productId
    ) {
        return self::executeNonQuery(
            PRODUCTOS_UPDATE,
            [
                "productName" => $productName,
                "productDescription" => $productDescription,
                "productPrice" => $productPrice,
                "productImgUrl" => $productImgUrl,
                "productStock" => $productStock,
                "productCapacidad" => $productCapacidad,
                "productSalida" => $productSalida,
                "rutacod" => $rutacod,
                "srvcod" => $srvcod,
                "productStatus" => $productStatus,
                "productId" => $productId
            ]
        );
    }

    public static function delete(int $productId)
    {
        return self::executeNonQuery(
            PRODUCTOS_DELETE,
            [
                "productId" => $productId
            ]
        );
    }

    public static function existeDuplicado(
        string $productName,
        string $productSalida,
        int $productId = 0
    ): bool {
        $fila = self::obtenerUnRegistro(
            "SELECT COUNT(*) as count FROM products
             WHERE productName = :productName AND productSalida = :productSalida AND productId <> :productId;",
            [
                "productName" => $productName,
                "productSalida" => $productSalida,
                "productId" => $productId
            ]
        );
        return intval($fila["count"]) > 0;
    }

    public static function getRutas(): array
    {
        return self::obtenerRegistros(
            "SELECT rutacod, rutaorigen, rutadestino
             FROM rutas
             WHERE rutaest = 'ACT'
             ORDER BY rutaorigen"
        );
    }

    public static function getServicios(): array
    {
        return self::obtenerRegistros(
            "SELECT srvcod, srvnom
             FROM servicios
             WHERE srvest = 'ACT'
             ORDER BY srvnom"
        );
    }
}
