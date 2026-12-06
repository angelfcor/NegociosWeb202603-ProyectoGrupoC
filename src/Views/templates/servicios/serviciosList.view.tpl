<h1>Trabajar con Servicios</h1>
<p class="muted">{{serviciosCount}} servicios registrados.</p>
<section class="grid">
  <div class="row">
    <form class="col-12 encaex-filtros" action="index.php" method="get">
      <div class="flex align-center">
        <div class="col-8 row">
          <input type="hidden" name="page" value="Servicios_ServiciosList">
          <label class="col-3" for="partialName">Nombre o descripcion</label>
          <input class="col-9" type="text" name="partialName" id="partialName" value="{{partialName}}" />
          <label class="col-3" for="status">Estado</label>
          <select class="col-9" name="status" id="status">
            <option value="EMP" {{status_EMP}}>Todos</option>
            <option value="ACT" {{status_ACT}}>Activo</option>
            <option value="INA" {{status_INA}}>Inactivo</option>
          </select>
        </div>
        <div class="col-4 align-end">
          <button type="submit">Filtrar</button>
        </div>
      </div>
    </form>
  </div>
</section>
<section class="WWList">
  <table>
    <thead>
      <tr>
        <th>
          {{ifnot OrderBySrvcod}}
          <a class="orden" href="index.php?page=Servicios_ServiciosList&orderBy=srvcod&orderDescending=0">Codigo</a>
          {{endifnot OrderBySrvcod}}
          {{if OrderSrvcodDesc}}
          <a class="orden orden-desc" href="index.php?page=Servicios_ServiciosList&orderBy=clear&orderDescending=0">Codigo</a>
          {{endif OrderSrvcodDesc}}
          {{if OrderSrvcod}}
          <a class="orden orden-asc" href="index.php?page=Servicios_ServiciosList&orderBy=srvcod&orderDescending=1">Codigo</a>
          {{endif OrderSrvcod}}
        </th>
        <th>
          {{ifnot OrderBySrvnom}}
          <a class="orden" href="index.php?page=Servicios_ServiciosList&orderBy=srvnom&orderDescending=0">Nombre</a>
          {{endifnot OrderBySrvnom}}
          {{if OrderSrvnomDesc}}
          <a class="orden orden-desc" href="index.php?page=Servicios_ServiciosList&orderBy=clear&orderDescending=0">Nombre</a>
          {{endif OrderSrvnomDesc}}
          {{if OrderSrvnom}}
          <a class="orden orden-asc" href="index.php?page=Servicios_ServiciosList&orderBy=srvnom&orderDescending=1">Nombre</a>
          {{endif OrderSrvnom}}
        </th>
        <th>
          {{ifnot OrderBySrvdsc}}
          <a class="orden" href="index.php?page=Servicios_ServiciosList&orderBy=srvdsc&orderDescending=0">Descripcion</a>
          {{endifnot OrderBySrvdsc}}
          {{if OrderSrvdscDesc}}
          <a class="orden orden-desc" href="index.php?page=Servicios_ServiciosList&orderBy=clear&orderDescending=0">Descripcion</a>
          {{endif OrderSrvdscDesc}}
          {{if OrderSrvdsc}}
          <a class="orden orden-asc" href="index.php?page=Servicios_ServiciosList&orderBy=srvdsc&orderDescending=1">Descripcion</a>
          {{endif OrderSrvdsc}}
        </th>
        <th>Estado</th>
        <th>
          {{if create}}
          <a class="acc acc-nuevo" href="index.php?page=Servicios_ServiciosForm&mode=INS">Nuevo</a>
          {{endif create}}
        </th>
      </tr>
    </thead>
    <tbody>
      {{foreach servicios}}
      <tr>
        <td>{{srvcod}}</td>
        <td><a class="link" href="index.php?page=Servicios_ServiciosForm&mode=DSP&srvcod={{srvcod}}">{{srvnom}}</a></td>
        <td>{{srvdsc}}</td>
        <td class="center"><span class="estado estado-{{srvest}}">{{srvestDsc}}</span></td>
        <td class="center">
          {{if ~read}}
          <a class="acc acc-ver" href="index.php?page=Servicios_ServiciosForm&mode=DSP&srvcod={{srvcod}}">Ver</a>
          {{endif ~read}}
          {{if ~update}}
          <a class="acc acc-editar" href="index.php?page=Servicios_ServiciosForm&mode=UPD&srvcod={{srvcod}}">Editar</a>
          {{endif ~update}}
          {{if ~delete}}
          <a class="acc acc-eliminar" href="index.php?page=Servicios_ServiciosForm&mode=DEL&srvcod={{srvcod}}">Eliminar</a>
          {{endif ~delete}}
        </td>
      </tr>
      {{endfor servicios}}
    </tbody>
  </table>
  {{pagination}}
</section>
