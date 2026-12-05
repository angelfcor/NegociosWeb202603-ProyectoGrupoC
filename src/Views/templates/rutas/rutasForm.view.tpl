<section class="depth-1 py-4 px-4">
    <h2>{{modeDsc}}</h2>
</section>
<section class="depth-2 grid">
    <form class="col-12 col-m-8 offset-m-2 col-l-6 offset-l-3"
        action="{{action}}" method="post">
        <input type="hidden" name="rutacod" value="{{rutacod}}" />
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="rutacod">Codigo</label>
            <input class="col-12 col-m-7 col-l-8" type="text" value="{{rutacod}}" id="rutacod" readonly />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="rutaorigen">Origen</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="rutaorigen"
                maxlength="80" value="{{rutaorigen}}" id="rutaorigen" />
            {{if rutaorigen_error}}
            <div class="col-12 col-m-7 col-l-8 error">{{rutaorigen_error}}</div>
            {{endif rutaorigen_error}}
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="rutadestino">Destino</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="rutadestino"
                maxlength="80" value="{{rutadestino}}" id="rutadestino" />
            {{if rutadestino_error}}
            <div class="col-12 col-m-7 col-l-8 error">{{rutadestino_error}}</div>
            {{endif rutadestino_error}}
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="rutaest">Estado</label>
            <select {{disabled}} class="col-12 col-m-7 col-l-8" name="rutaest" id="rutaest">
                <option value="ACT" {{rutaest_act}}>Activa</option>
                <option value="INA" {{rutaest_ina}}>Inactiva</option>
            </select>
            {{if rutaest_error}}
            <div class="col-12 col-m-7 col-l-8 error">{{rutaest_error}}</div>
            {{endif rutaest_error}}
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
                window.location.assign("index.php?page=Rutas_RutasList");
            });
        });
    </script>
</section>
