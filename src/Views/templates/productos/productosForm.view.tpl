<section class="depth-1 py-4 px-4">
    <h2>{{modeDsc}}</h2>
</section>
<section class="depth-2 grid">
    <form class="col-12 col-m-8 offset-m-2 col-l-6 offset-l-3"
        action="{{action}}" method="post">
        <input type="hidden" name="productId" value="{{productId}}" />
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="productName">Nombre de la salida</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="productName"
                maxlength="255" value="{{productName}}" id="productName" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="productDescription">Descripcion</label>
            <textarea {{readonly}} class="col-12 col-m-7 col-l-8" name="productDescription"
                id="productDescription">{{productDescription}}</textarea>
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="productPrice">Precio por libra</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="number" name="productPrice"
                min="0.01" step="0.01" value="{{productPrice}}" id="productPrice" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="productImgUrl">Imagen (url)</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="productImgUrl"
                value="{{productImgUrl}}" id="productImgUrl" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="productCapacidad">Capacidad total (lb)</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="number" name="productCapacidad"
                min="1" value="{{productCapacidad}}" id="productCapacidad" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="productStock">Libras disponibles</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="number" name="productStock"
                min="0" value="{{productStock}}" id="productStock" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="productSalida">Fecha y hora de salida</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="datetime-local" name="productSalida"
                value="{{productSalida}}" id="productSalida" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="rutacod">Ruta</label>
            <select {{disabled}} class="col-12 col-m-7 col-l-8" name="rutacod" id="rutacod">
                <option value="">Seleccione una ruta</option>
                {{foreach rutas}}
                <option value="{{rutacod}}" {{if selected}}selected{{endif selected}}>{{rutaorigen}} &rarr; {{rutadestino}}</option>
                {{endfor rutas}}
            </select>
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="srvcod">Servicio</label>
            <select {{disabled}} class="col-12 col-m-7 col-l-8" name="srvcod" id="srvcod">
                <option value="">Seleccione un servicio</option>
                {{foreach servicios}}
                <option value="{{srvcod}}" {{if selected}}selected{{endif selected}}>{{srvnom}}</option>
                {{endfor servicios}}
            </select>
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="productStatus">Estado</label>
            <select {{disabled}} class="col-12 col-m-7 col-l-8" name="productStatus" id="productStatus">
                <option value="ACT" {{if ACT}}selected{{endif ACT}}>Activa</option>
                <option value="INA" {{if INA}}selected{{endif INA}}>Inactiva</option>
            </select>
        </div>
        {{if hasError}}
        <div class="row my-3">
            <span class="error">{{error}}</span>
        </div>
        {{endif hasError}}
        <div class="row my-3 flex-end">
            {{if showGuardar}}
            <button class="col-12 col-m-2 primary" type="submit">{{btnTexto}}</button>&nbsp;
            {{endif showGuardar}}
            <button class="col-12 col-m-2" id="btnCancelar">Cancelar</button>
        </div>
    </form>
    <script>
        document.addEventListener("DOMContentLoaded", ()=>{
            document.querySelector("#btnCancelar").addEventListener("click", (e)=>{
                e.preventDefault();
                e.stopPropagation();
                window.location.assign("index.php?page=Productos_ProductosList");
            });
        });
    </script>
</section>
