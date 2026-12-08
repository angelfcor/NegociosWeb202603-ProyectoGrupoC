<section class="depth-1 py-4 px-4 my-2">
  <div class="grid align-center">
    <div class="col-12 col-m-8">
      <h1>Confirmar Pago con PayPal</h1>
      <p>Cliente: <strong>{{userName}}</strong> ({{userEmail}})</p>
    </div>
    <div class="col-12 col-m-4 right">
      <a class="link" href="index.php?page=Checkout_Cart">&larr; Volver a Mi Carretilla</a>
    </div>
  </div>
</section>

{{if hasError}}
<section class="depth-1 py-3 px-4 my-2">
  <span class="error">{{error}}</span>
</section>
{{endif hasError}}

{{if hasItems}}
<section class="WWList my-3">
  <table>
    <thead>
      <tr>
        <th>Salida</th>
        <th>Ruta</th>
        <th>Servicio</th>
        <th>Fecha</th>
        <th>Libras</th>
        <th>Precio / lb</th>
        <th>Subtotal</th>
      </tr>
    </thead>
    <tbody>
      {{foreach items}}
      <tr>
        <td><strong>{{productName}}</strong></td>
        <td>{{rutaorigen}} &rarr; {{rutadestino}}</td>
        <td>{{srvnom}}</td>
        <td>{{productSalidaFmt}}</td>
        <td class="center">{{crrctd}} lb</td>
        <td>${{crrprc}} USD</td>
        <td><strong>${{subtotal}} USD</strong></td>
      </tr>
      {{endfor items}}
    </tbody>
  </table>
</section>

<section class="depth-1 py-4 px-4 my-3">
  <div class="grid align-center">
    <div class="col-12 col-m-6">
      <p><strong>Salidas:</strong> {{totalItems}} &middot; <strong>Total libras:</strong> {{totalLibras}} lb</p>
      <h2>Total a pagar: ${{totalAmount}} USD</h2>
    </div>
    <div class="col-12 col-m-6 right">
      {{if canCheckout}}
      <form action="index.php?page=Checkout_Checkout" method="post">
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <button type="submit" class="primary">Pagar ${{totalAmount}} USD con PayPal</button>
      </form>
      {{endif canCheckout}}
      {{ifnot canCheckout}}
      <p class="error">Debes revisar la carretilla antes de iniciar el pago.</p>
      {{endifnot canCheckout}}
    </div>
  </div>
</section>
{{endif hasItems}}

{{ifnot hasItems}}
<section class="depth-1 py-5 px-4 my-3 center">
  <p>No tienes artículos en tu carretilla para pagar.</p>
  <a href="index.php?page=Checkout_Catalogo">
    <button type="button" class="primary">Ver Salidas Disponibles</button>
  </a>
</section>
{{endifnot hasItems}}
