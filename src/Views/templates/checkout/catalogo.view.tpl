<section class="depth-1 py-4 px-4 my-2">
  <div class="grid align-center">
    <div class="col-12 col-m-8">
      <h1>Salidas Disponibles</h1>
      {{if puedeReservar}}
      <p>{{salidasCount}} salidas activas encontradas. Selecciona las libras que deseas reservar.</p>
      {{endif puedeReservar}}
      {{ifnot puedeReservar}}
      <p>{{salidasCount}} salidas activas encontradas. Consulta la disponibilidad de cada salida.</p>
      {{endifnot puedeReservar}}
    </div>
    <div class="col-12 col-m-4 right">
      {{if puedeReservar}}
      <a href="index.php?page=Checkout_Cart">
        <button type="button" class="primary">
          <svg class="ico" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.5 11h11L21 7H6"/></svg>&nbsp;Carretilla ({{cartLibras}} lb &middot; ${{cartTotal}} USD)
        </button>
      </a>
      {{endif puedeReservar}}
    </div>
  </div>
</section>

{{if hasMensaje}}
<section class="depth-1 py-3 px-4 my-2">
  <strong>{{mensaje}}</strong> &mdash; <a class="link" href="index.php?page=Checkout_Cart">Ir a Mi Carretilla / Pagar</a>
</section>
{{endif hasMensaje}}

{{if hasError}}
<section class="depth-1 py-3 px-4 my-2">
  <span class="error">{{error}}</span>
</section>
{{endif hasError}}

<section class="grid my-2">
  <form class="col-12 encaex-filtros" action="index.php" method="get">
    <input type="hidden" name="page" value="Checkout_Catalogo" />
    <div class="row align-center">
      <div class="col-12 col-m-4">
        <label for="partialName">Buscar</label>
        <input class="width-full" type="text" id="partialName" name="partialName" value="{{partialName}}" placeholder="Nombre, ciudad o servicio..." />
      </div>
      <div class="col-12 col-m-3">
        <label for="rutacod">Ruta</label>
        <select class="width-full" id="rutacod" name="rutacod">
          <option value="0">Todas las rutas</option>
          {{foreach rutas}}
          <option value="{{rutacod}}" {{if selected}}selected{{endif selected}}>{{rutaorigen}} &rarr; {{rutadestino}}</option>
          {{endfor rutas}}
        </select>
      </div>
      <div class="col-12 col-m-3">
        <label for="srvcod">Servicio</label>
        <select class="width-full" id="srvcod" name="srvcod">
          <option value="0">Todos los servicios</option>
          {{foreach servicios}}
          <option value="{{srvcod}}" {{if selected}}selected{{endif selected}}>{{srvnom}}</option>
          {{endfor servicios}}
        </select>
      </div>
      <div class="col-12 col-m-2 right encaex-filtros-acciones">
        <button type="submit">Filtrar</button>
      </div>
    </div>
  </form>
</section>

<section class="WWList my-3">
  {{if hasSalidas}}
  <table>
    <thead>
      <tr>
        <th>Salida</th>
        <th>Ruta</th>
        <th>Servicio</th>
        <th>Fecha</th>
        <th>Precio / lb</th>
        <th>Disponible</th>
        {{if puedeReservar}}<th>Reservar Libras</th>{{endif puedeReservar}}
      </tr>
    </thead>
    <tbody>
      {{foreach salidas}}
      <tr>
        <td>
          <strong>{{productName}}</strong>
          {{if productDescription}}<br /><small>{{productDescription}}</small>{{endif productDescription}}
        </td>
        <td>{{rutaorigen}} &rarr; {{rutadestino}}</td>
        <td>{{srvnom}}</td>
        <td>{{productSalidaFmt}}</td>
        <td>${{productPriceFmt}} USD</td>
        <td class="center">
          {{availableStock}} / {{productCapacidad}} lb
          {{if &puedeReservar}}{{if enCarretilla}}<br /><small>(En tu carretilla: {{qtyEnCarretilla}} lb)</small>{{endif enCarretilla}}{{endif &puedeReservar}}
        </td>
        {{if &puedeReservar}}
        <td>
          {{if tieneCupo}}
          <form action="index.php?page=Checkout_Catalogo" method="post" class="flex align-center">
            <input type="hidden" name="xsftoken" value="{{~xsftoken}}" />
            <input type="hidden" name="productId" value="{{productId}}" />
            <input class="encaex-cantidad" type="number" name="cantidad" min="1" max="{{availableStock}}" value="1" />
            <button type="submit" class="primary mx-2">Agregar</button>
          </form>
          {{endif tieneCupo}}
          {{ifnot tieneCupo}}
          <span class="error">Sin cupo</span>
          {{endifnot tieneCupo}}
        </td>
        {{endif &puedeReservar}}
      </tr>
      {{endfor salidas}}
    </tbody>
  </table>
  {{endif hasSalidas}}
  {{ifnot hasSalidas}}
  <p>No se encontraron salidas activas con los filtros seleccionados.</p>
  {{endifnot hasSalidas}}
</section>
