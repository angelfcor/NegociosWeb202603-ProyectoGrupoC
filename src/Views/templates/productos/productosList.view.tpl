<h1>Trabajar con Salidas</h1>
<p class="muted">{{productosCount}} salidas registradas.</p>
<section class="grid">
  <div class="row">
    <form class="col-12 col-m-8" action="index.php" method="get">
      <div class="flex align-center">
        <div class="col-8 row">
          <input type="hidden" name="page" value="Productos_ProductosList">
          <label class="col-3" for="partialName">Nombre o ruta</label>
          <input class="col-9" type="text" name="partialName" id="partialName" value="{{partialName}}" />
          <label class="col-3" for="status">Estado</label>
          <select class="col-9" name="status" id="status">
            <option value="EMP" {{status_EMP}}>Todas</option>
            <option value="ACT" {{status_ACT}}>Activa</option>
            <option value="INA" {{status_INA}}>Inactiva</option>
          </select>
        </div>
        <div class="col-4 align-end">
          <button type="submit">Filtrar</button>
        </div>
      </div>
    </form>
  </div>
</section>
<section class="WWList">
  <table>
    <thead>
      <tr>
        <th>
          {{ifnot OrderByProductId}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productId&orderDescending=0">Codigo <i class="fas fa-sort"></i></a>
          {{endifnot OrderByProductId}}
          {{if OrderProductIdDesc}}
          <a href="index.php?page=Productos_ProductosList&orderBy=clear&orderDescending=0">Codigo <i class="fas fa-sort-down"></i></a>
          {{endif OrderProductIdDesc}}
          {{if OrderProductId}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productId&orderDescending=1">Codigo <i class="fas fa-sort-up"></i></a>
          {{endif OrderProductId}}
        </th>
        <th>
          {{ifnot OrderByProductName}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productName&orderDescending=0">Salida <i class="fas fa-sort"></i></a>
          {{endifnot OrderByProductName}}
          {{if OrderProductNameDesc}}
          <a href="index.php?page=Productos_ProductosList&orderBy=clear&orderDescending=0">Salida <i class="fas fa-sort-down"></i></a>
          {{endif OrderProductNameDesc}}
          {{if OrderProductName}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productName&orderDescending=1">Salida <i class="fas fa-sort-up"></i></a>
          {{endif OrderProductName}}
        </th>
        <th>
          {{ifnot OrderByProductSalida}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productSalida&orderDescending=0">Fecha <i class="fas fa-sort"></i></a>
          {{endifnot OrderByProductSalida}}
          {{if OrderProductSalidaDesc}}
          <a href="index.php?page=Productos_ProductosList&orderBy=clear&orderDescending=0">Fecha <i class="fas fa-sort-down"></i></a>
          {{endif OrderProductSalidaDesc}}
          {{if OrderProductSalida}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productSalida&orderDescending=1">Fecha <i class="fas fa-sort-up"></i></a>
          {{endif OrderProductSalida}}
        </th>
        <th>
          {{ifnot OrderByProductPrice}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productPrice&orderDescending=0">Precio <i class="fas fa-sort"></i></a>
          {{endifnot OrderByProductPrice}}
          {{if OrderProductPriceDesc}}
          <a href="index.php?page=Productos_ProductosList&orderBy=clear&orderDescending=0">Precio <i class="fas fa-sort-down"></i></a>
          {{endif OrderProductPriceDesc}}
          {{if OrderProductPrice}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productPrice&orderDescending=1">Precio <i class="fas fa-sort-up"></i></a>
          {{endif OrderProductPrice}}
        </th>
        <th>
          {{ifnot OrderByProductCapacidad}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productCapacidad&orderDescending=0">Capacidad <i class="fas fa-sort"></i></a>
          {{endifnot OrderByProductCapacidad}}
          {{if OrderProductCapacidadDesc}}
          <a href="index.php?page=Productos_ProductosList&orderBy=clear&orderDescending=0">Capacidad <i class="fas fa-sort-down"></i></a>
          {{endif OrderProductCapacidadDesc}}
          {{if OrderProductCapacidad}}
          <a href="index.php?page=Productos_ProductosList&orderBy=productCapacidad&orderDescending=1">Capacidad <i class="fas fa-sort-up"></i></a>
          {{endif OrderProductCapacidad}}
        </th>
        <th>Ruta</th>
        <th>Servicio</th>
        <th>Estado</th>
        <th>
          {{if create}}
          <a href="index.php?page=Productos_ProductosForm&mode=INS">Nuevo</a>
          {{endif create}}
        </th>
      </tr>
    </thead>
    <tbody>
      {{foreach productos}}
      <tr>
        <td>{{productId}}</td>
        <td><a class="link" href="index.php?page=Productos_ProductosForm&mode=DSP&productId={{productId}}">{{productName}}</a></td>
        <td>{{productSalida}}</td>
        <td>{{productPrice}}</td>
        <td>{{productCapacidad}}</td>
        <td>{{rutaorigen}} &rarr; {{rutadestino}}</td>
        <td>{{srvnom}}</td>
        <td class="center">{{productStatusDsc}}</td>
        <td class="center">
          {{if ~read}}
          <a href="index.php?page=Productos_ProductosForm&mode=DSP&productId={{productId}}">Ver</a>
          {{endif ~read}}
          {{if ~update}}
          <a href="index.php?page=Productos_ProductosForm&mode=UPD&productId={{productId}}">Editar</a>
          {{endif ~update}}
          {{if ~delete}}
          <a href="index.php?page=Productos_ProductosForm&mode=DEL&productId={{productId}}">Eliminar</a>
          {{endif ~delete}}
        </td>
      </tr>
      {{endfor productos}}
    </tbody>
  </table>
  {{pagination}}
</section>
