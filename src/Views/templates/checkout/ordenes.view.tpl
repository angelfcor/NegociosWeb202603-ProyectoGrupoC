<section class="depth-1 py-4 px-4 my-2">
  <div class="grid align-center">
    <div class="col-12 col-m-8">
      <h1>Mis Órdenes y Reservas</h1>
      <p>Historial de pagos, cancelaciones y estados de conciliación.</p>
    </div>
    <div class="col-12 col-m-4 right">
      <a href="index.php?page=Checkout_Catalogo"><button type="button" class="primary">Nueva Reserva</button></a>
    </div>
  </div>
</section>

{{if hasDetalle}}
<section class="depth-1 py-4 px-4 my-3">
  <h2>Detalle de Orden #{{selectedOrdenCod}}</h2>
  <p>
    <strong>Fecha:</strong> {{selectedOrdenFch}} &middot;
    <strong>Estado:</strong> {{selectedOrdenEst}} &middot;
    <strong>Total:</strong> ${{selectedOrdenTotal}} {{selectedOrdenMoneda}}
  </p>
  <p class="encaex-identificador">
    <strong>PayPal Order ID:</strong> {{selectedPaypalOrderId}} &middot;
    <strong>Capture ID:</strong> {{selectedPaypalCaptureId}} &middot;
    <strong>Pagador:</strong> {{selectedPaypalPayerEmail}}
  </p>
  {{if selectedCanVerify}}
  <a class="btn primary" href="{{selectedVerifyUrl}}">Verificar estado del pago</a>
  {{endif selectedCanVerify}}
  <div class="WWList my-2">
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
        {{foreach detalleItems}}
        <tr>
          <td><strong>{{productName}}</strong></td>
          <td>{{rutaorigen}} &rarr; {{rutadestino}}</td>
          <td>{{srvnom}}</td>
          <td>{{productSalidaFmt}}</td>
          <td class="center">{{cantidad}} lb</td>
          <td>${{precioFmt}} USD</td>
          <td><strong>${{subtotalFmt}} USD</strong></td>
        </tr>
        {{endfor detalleItems}}
      </tbody>
    </table>
  </div>
</section>
{{endif hasDetalle}}

<section class="WWList my-3">
  {{if hasOrdenes}}
  <table>
    <thead>
      <tr>
        <th>Orden #</th>
        <th>Fecha</th>
        <th>Salidas</th>
        <th>Libras</th>
        <th>Total</th>
        <th>Estado</th>
        <th>PayPal Order ID</th>
        <th>Detalle</th>
      </tr>
    </thead>
    <tbody>
      {{foreach ordenes}}
      <tr>
        <td>#{{ordencod}}</td>
        <td>{{ordenfchFmt}}</td>
        <td class="center">{{total_items}}</td>
        <td class="center">{{total_libras}} lb</td>
        <td><strong>${{ordentotalFmt}} {{ordenmoneda}}</strong></td>
        <td class="center">{{ordenest}}</td>
        <td class="encaex-identificador">{{paypal_order_id}}</td>
        <td class="center">
          <a class="link" href="index.php?page=Checkout_Ordenes&ordencod={{ordencod}}">Ver detalle</a>
        </td>
      </tr>
      {{endfor ordenes}}
    </tbody>
  </table>
  {{endif hasOrdenes}}
  {{ifnot hasOrdenes}}
  <div class="depth-1 py-5 px-4 center">
    <p>Aún no has realizado ninguna orden.</p>
    <a href="index.php?page=Checkout_Catalogo"><button type="button" class="primary">Explorar Salidas Disponibles</button></a>
  </div>
  {{endifnot hasOrdenes}}
</section>
