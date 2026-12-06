<?php

namespace Utilities;

use \Views\Renderer;

class Paging
{
  /**
   * Parametros de consulta que administra la paginacion.
   * No se propagan porque los recalcula el controlador.
   */
  private const EXCLUDED_PARAMS = ["page", "pageNum", "itemsPerPage"];

  /**
   * Agrega un parametro a una url respetando el separador existente.
   */
  private static function withParam(string $url, string $name, string $value): string
  {
    $separator = strpos($url, "?") === false ? "?" : "&";
    return $url . $separator . rawurlencode($name) . "=" . rawurlencode($value);
  }

  /**
   * Obtiene los parametros de consulta vigentes (filtros y orden) que deben
   * conservarse al cambiar de pagina o de filas por pagina.
   */
  private static function getCurrentParams(): array
  {
    $params = [];
    if (!isset($_GET) || !is_array($_GET)) {
      return $params;
    }
    foreach ($_GET as $key => $value) {
      if (!is_string($key) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
        continue;
      }
      if (in_array($key, self::EXCLUDED_PARAMS, true)) {
        continue;
      }
      if (!is_scalar($value)) {
        continue;
      }
      $params[$key] = (string) $value;
    }
    return $params;
  }

  /**
   * Prepara los campos ocultos del formulario de filas por pagina.
   */
  private static function getHiddenParams(array $params): array
  {
    $hidden = [];
    foreach ($params as $key => $value) {
      $hidden[] = [
        "name" => htmlspecialchars($key, ENT_QUOTES, "UTF-8"),
        "value" => htmlspecialchars($value, ENT_QUOTES, "UTF-8")
      ];
    }
    return $hidden;
  }

  private static function getPages(int $totalElements, int $itemsPerPage, int $currentPage, string $url)
  {
    $pages = [];
    $pagesCount = ceil($totalElements / $itemsPerPage);
    if ($pagesCount < 1) {
      return [];
    }
    if ($pagesCount <= 7) {
      foreach (range(1, $pagesCount) as $page) {
        $pages[] = [
          'url' => self::withParam($url, "pageNum", (string) $page),
          'page' => $page,
          'active' => $page == $currentPage
        ];
      }
    } else {
      if ($currentPage < 3 || $currentPage > $pagesCount - 3) {
        foreach (range(1, 3) as $page) {
          $pages[] = [
            'url' => self::withParam($url, "pageNum", (string) $page),
            'page' => $page,
            'active' => $page == $currentPage
          ];
        }
        $pages[] = [
          'url' => '',
          'page' => "...",
          'active' => false
        ];
        foreach (range($pagesCount - 2, $pagesCount) as $page) {
          $pages[] = [
            'url' => self::withParam($url, "pageNum", (string) $page),
            'page' => $page,
            'active' => $page == $currentPage
          ];
        }
      } else {
        $pages[] = [
          'url' => self::withParam($url, "pageNum", "1"),
          'page' => 1,
          'active' => false
        ];
        $pages[] = [
          'url' => '',
          'page' => "...",
          'active' => false
        ];
        foreach (range($currentPage - 1, $currentPage + 1) as $page) {
          $pages[] = [
            'url' => self::withParam($url, "pageNum", (string) $page),
            'page' => $page,
            'active' => $page == $currentPage
          ];
        }
        $pages[] = [
          'url' => '',
          'page' => "...",
          'active' => false
        ];
        $pages[] = [
          'url' => self::withParam($url, "pageNum", (string) $pagesCount),
          'page' => $pagesCount,
          'active' => false
        ];
      }
    }
    return $pages;
  }
  public static function getPagination(int $totalElements, int $itemsPerPage, int $currentPage, string $url, string $controler)
  {
    $params = self::getCurrentParams();
    $baseUrl = $url;
    foreach ($params as $key => $value) {
      $baseUrl = self::withParam($baseUrl, $key, $value);
    }
    $baseUrl = self::withParam($baseUrl, "itemsPerPage", (string) $itemsPerPage);
    $pages = self::getPages($totalElements, $itemsPerPage, $currentPage, $baseUrl);
    $viewData = [
      'pages' => $pages,
      'url' => "index.php",
      'itemsPerPage' => $itemsPerPage,
      'page' => $controler,
      'queryParams' => self::getHiddenParams($params)
    ];
    $itemsPerPageKey = "itemsPerPage_" . $itemsPerPage;
    $viewData[$itemsPerPageKey] = "selected";
    $pagination = Renderer::render('utilities/pagination', $viewData, "utilities/blanklayout", false);
    return $pagination;
  }
}
