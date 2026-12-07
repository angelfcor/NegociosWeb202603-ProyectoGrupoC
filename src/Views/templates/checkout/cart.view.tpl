<section class="depth-1 py-4 px-4 my-2">
  <div class="grid align-center">
    <div class="col-12 col-m-8">
      <h1>Mi Carretilla de Cupos</h1>
      <p>Revisa las libras reservadas antes de confirmar tu pago con PayPal.</p>
    </div>
    <div class="col-12 col-m-4 right">
      <a class="link" href="index.php?page=Checkout_Catalogo">&larr; Seguir viendo salidas</a>
    </div>
  </div>
</section>

{{if hasMensaje}}
<section class="depth-1 py-3 px-4 my-2">
  <strong>{{mensaje}}</strong>
</section>
{{endif hasMensaje}}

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
        <th>Precio / lb</th>
        <th>Libras</th>
        <th>Subtotal</th>
        <th>Quitar</th>
      </tr>
    </thead>
    <tbody>
      {{foreach items}}
      <tr>
        <td><strong>{{productName}}</strong></td>
        <td>{{rutaorigen}} &rarr; {{rutadestino}}</td>
        <td>{{srvnom}}</td>
        <td>{{productSalidaFmt}}</td>
        <td>${{crrprc}} USD</td>
        <td>
          <form action="index.php?page=Checkout_Cart" method="post" class="flex align-center">
            <input type="hidden" name="xsftoken" value="{{~xsftoken}}" />
            <input type="hidden" name="action" value="update" />
            <input type="hidden" name="productId" value="{{productId}}" />
            <input class="encaex-cantidad" type="number" name="cantidad" min="1" max="{{maxStock}}" value="{{crrctd}}" />
            <button type="submit" class="mx-2">Actualizar</button>
          </form>
        </td>
        <td><strong>${{subtotal}} USD</strong></td>
        <td class="center">
          <form action="index.php?page=Checkout_Cart" method="post">
            <input type="hidden" name="xsftoken" value="{{~xsftoken}}" />
            <input type="hidden" name="action" value="remove" />
            <input type="hidden" name="productId" value="{{productId}}" />
            <button type="submit">Eliminar</button>
          </form>
        </td>
      </tr>
      {{endfor items}}
    </tbody>
  </table>
</section>

<section class="depth-1 py-4 px-4 my-3">
  <div class="grid align-center">
    <div class="col-12 col-m-6">
      <p><strong>Total de salidas:</strong> {{totalItems}} &middot; <strong>Total de libras:</strong> {{totalLibras}} lb</p>
      <h3>Total a pagar: ${{totalAmount}} USD</h3>
    </div>
    <div class="col-12 col-m-6 flex flex-end align-center">
      <form action="index.php?page=Checkout_Cart" method="post" class="mx-2">
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <input type="hidden" name="action" value="clear" />
        <button type="submit">Vaciar Carretilla</button>
      </form>
      <a href="index.php?page=Checkout_Checkout" class="mx-2">
        <button type="button" class="primary">
          <i class="fab fa-paypal"></i>&nbsp;Proceder al Pago con PayPal
        </button>
      </a>
    </div>
  </div>
</section>
{{endif hasItems}}

{{ifnot hasItems}}
<section class="depth-1 py-5 px-4 my-3 center">
  <p>Tu carretilla está vacía.</p>
  <a href="index.php?page=Checkout_Catalogo">
    <button type="button" class="primary">Explorar Salidas Disponibles</button>
  </a>
</section>
{{endifnot hasItems}}
