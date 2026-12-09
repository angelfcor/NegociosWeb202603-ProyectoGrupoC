{{if hasError}}
<section class="depth-1 py-4 px-4 my-3">
  <h1>No se pudo confirmar el pago</h1>
  <p class="error">{{error}}</p>
  <div class="my-3">
    <a href="index.php?page=Checkout_Cart"><button type="button" class="primary">Volver a Mi Carretilla</button></a>
    <a href="index.php?page=Checkout_Catalogo" class="mx-2"><button type="button">Ver Salidas</button></a>
  </div>
</section>
{{endif hasError}}

{{if hasOrden}}
<section class="depth-1 py-4 px-4 my-3">
  <h1><svg class="ico" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>&nbsp;Pago Confirmado con PayPal</h1>
  <p>Tu reserva de cupo ha sido registrada exitosamente.</p>
  <div class="grid my-3">
    <div class="col-12 col-m-6">
      <p><strong>Orden #:</strong> {{ordencod}}</p>
      <p><strong>Fecha:</strong> {{ordenfch}}</p>
      <p><strong>Estado:</strong> {{ordenest}}</p>
    </div>
    <div class="col-12 col-m-6">
      <p class="encaex-identificador"><strong>PayPal Order ID:</strong> {{paypal_order_id}}</p>
      <p class="encaex-identificador"><strong>PayPal Capture ID:</strong> {{paypal_capture_id}}</p>
      <p class="encaex-identificador"><strong>Cuenta PayPal:</strong> {{paypal_payer_email}}</p>
    </div>
  </div>
</section>

<section class="WWList my-3">
  <table>
    <thead>
      <tr>
        <th>Salida</th>
        <th>Ruta</th>
        <th>Servicio</th>
        <th>Fecha Salida</th>
        <th>Libras</th>
        <th>Precio / lb</th>
        <th>Subtotal</th>
      </tr>
    </thead>
    <tbody>
      {{foreach detalle}}
      <tr>
        <td><strong>{{productName}}</strong></td>
        <td>{{rutaorigen}} &rarr; {{rutadestino}}</td>
        <td>{{srvnom}}</td>
        <td>{{productSalidaFmt}}</td>
        <td class="center">{{cantidad}} lb</td>
        <td>${{precioFmt}} USD</td>
        <td><strong>${{subtotalFmt}} USD</strong></td>
      </tr>
      {{endfor detalle}}
    </tbody>
  </table>
</section>

<section class="depth-1 py-4 px-4 my-3">
  <div class="grid align-center">
    <div class="col-12 col-m-6">
      <h2>Total Pagado: ${{ordentotal}} {{ordenmoneda}}</h2>
    </div>
    <div class="col-12 col-m-6 right">
      <a href="index.php?page=Checkout_Ordenes"><button type="button" class="primary">Ver Mis Órdenes</button></a>
      <a href="index.php?page=Checkout_Catalogo" class="mx-2"><button type="button">Reservar Otra Salida</button></a>
    </div>
  </div>
</section>
{{endif hasOrden}}
