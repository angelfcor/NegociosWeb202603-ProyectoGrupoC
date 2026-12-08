{{if hasMensaje}}
<section class="encaex-aviso">
  <p>{{mensaje}}</p>
</section>
{{endif hasMensaje}}

<section class="encaex-portada">
  <div class="grid align-center">
    <div class="col-12 col-m-8">
      <h1>ENCAEX Cupos</h1>
      <p>Reserva cupos en libras para tus envíos internacionales y nacionales con confirmación inmediata y pago seguro con PayPal.</p>
    </div>
    <div class="col-12 col-m-4 encaex-portada-acciones">
      <a class="btn" href="index.php?page=Checkout_Catalogo">Ver todas las salidas</a>
      {{if puedeReservar}}
      <a class="btn" href="index.php?page=Checkout_Cart">Carretilla ({{cartCount}})</a>
      {{endif puedeReservar}}
    </div>
  </div>
</section>

<section class="encaex-portada">
  <h2>Próximas Salidas Disponibles</h2>
  {{if hasDestacadas}}
  <div class="WWList">
    <table>
      <thead>
        <tr>
          <th>Salida</th>
          <th>Ruta</th>
          <th>Servicio</th>
          <th>Fecha</th>
          <th>Precio / lb</th>
          <th>Disponible</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        {{foreach destacadas}}
        <tr>
          <td><strong>{{productName}}</strong></td>
          <td>{{rutaorigen}} &rarr; {{rutadestino}}</td>
          <td>{{srvnom}}</td>
          <td>{{productSalidaFmt}}</td>
          <td>${{productPriceFmt}} USD</td>
          <td class="center">{{availableStock}} / {{productCapacidad}} lb</td>
          <td class="center">
            {{if tieneCupo}}
            {{if &puedeReservar}}
            <a class="link" href="index.php?page=Checkout_Catalogo">Reservar cupo</a>
            {{endif &puedeReservar}}
            {{ifnot &puedeReservar}}
            <a class="link" href="index.php?page=Checkout_Catalogo">Ver en catálogo</a>
            {{endifnot &puedeReservar}}
            {{endif tieneCupo}}
            {{ifnot tieneCupo}}
            <span class="error">Agotado</span>
            {{endifnot tieneCupo}}
          </td>
        </tr>
        {{endfor destacadas}}
      </tbody>
    </table>
  </div>
  <div class="row my-3 flex-end">
    {{if puedeReservar}}
    <a class="link" href="index.php?page=Checkout_Catalogo">Ir al catálogo completo y agregar libras &rarr;</a>
    {{endif puedeReservar}}
    {{ifnot puedeReservar}}
    <a class="link" href="index.php?page=Checkout_Catalogo">Ir al catálogo completo &rarr;</a>
    {{endifnot puedeReservar}}
  </div>
  {{endif hasDestacadas}}
  {{ifnot hasDestacadas}}
  <p>No hay salidas activas disponibles en este momento.</p>
  {{endifnot hasDestacadas}}
</section>
