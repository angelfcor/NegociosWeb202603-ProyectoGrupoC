<section class="depth-1 py-5 px-4 my-3">
  <div class="grid align-center">
    <div class="col-12 col-m-8">
      <h1>ENCAEX Cupos</h1>
      <p>Reserva cupos en libras para tus envíos internacionales y nacionales con confirmación inmediata y pago seguro con PayPal.</p>
    </div>
    <div class="col-12 col-m-4 right">
      <a class="link mx-2" href="index.php?page=Checkout_Catalogo"><strong>Ver todas las salidas</strong></a>
      <a class="link mx-2" href="index.php?page=Checkout_Cart"><strong>Carretilla ({{cartCount}})</strong></a>
    </div>
  </div>
</section>

<section class="depth-1 py-4 px-4 my-3">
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
            <a class="link" href="index.php?page=Checkout_Catalogo">Reservar cupo</a>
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
    <a class="link" href="index.php?page=Checkout_Catalogo">Ir al catálogo completo y agregar libras &rarr;</a>
  </div>
  {{endif hasDestacadas}}
  {{ifnot hasDestacadas}}
  <p>No hay salidas activas disponibles en este momento.</p>
  {{endifnot hasDestacadas}}
</section>
