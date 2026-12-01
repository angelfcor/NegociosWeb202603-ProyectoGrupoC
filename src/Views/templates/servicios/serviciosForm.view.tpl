<section class="depth-1 py-4 px-4">
    <h2>{{modeDsc}}</h2>
</section>
<section class="depth-2 grid">
    <form class="col-12 col-m-8 offset-m-2 col-l-6 offset-l-3"
        action="{{action}}" method="post">
        <input type="hidden" name="srvcod" value="{{srvcod}}" />
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="srvnom">Nombre del servicio</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="srvnom"
                maxlength="80" value="{{srvnom}}" id="srvnom" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="srvdsc">Descripcion</label>
            <textarea {{readonly}} class="col-12 col-m-7 col-l-8" name="srvdsc"
                maxlength="255" id="srvdsc">{{srvdsc}}</textarea>
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="srvest">Estado</label>
            <select {{disabled}} class="col-12 col-m-7 col-l-8" name="srvest" id="srvest">
                <option value="ACT" {{if ACT}}selected{{endif ACT}}>Activo</option>
                <option value="INA" {{if INA}}selected{{endif INA}}>Inactivo</option>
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
                window.location.assign("index.php?page=Servicios_ServiciosList");
            });
        });
    </script>
</section>
