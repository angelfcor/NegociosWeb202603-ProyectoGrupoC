<h1>Trabajar con Rutas</h1>
<p class="muted">{{rutasCount}} rutas registradas.</p>
<section class="grid">
  <div class="row">
    <form class="col-12 encaex-filtros" action="index.php" method="get">
      <div class="flex align-center">
        <div class="col-8 row">
          <input type="hidden" name="page" value="Rutas_RutasList">
          <label class="col-3" for="partialName">Origen o destino</label>
          <input class="col-9" type="text" name="partialName" id="partialName" value="{{partialName}}" />
          <label class="col-3" for="status">Estado</label>
          <select class="col-9" name="status" id="status">
            <option value="EMP" {{status_EMP}}>Todos</option>
            <option value="ACT" {{status_ACT}}>Activa</option>
            <option value="INA" {{status_INA}}>Inactiva</option>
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
          {{ifnot OrderByRutacod}}
          <a class="orden" href="index.php?page=Rutas_RutasList&orderBy=rutacod&orderDescending=0">Código</a>
          {{endifnot OrderByRutacod}}
          {{if OrderRutacodDesc}}
          <a class="orden orden-desc" href="index.php?page=Rutas_RutasList&orderBy=clear&orderDescending=0">Código</a>
          {{endif OrderRutacodDesc}}
          {{if OrderRutacod}}
          <a class="orden orden-asc" href="index.php?page=Rutas_RutasList&orderBy=rutacod&orderDescending=1">Código</a>
          {{endif OrderRutacod}}
        </th>
        <th>
          {{ifnot OrderByRutaorigen}}
          <a class="orden" href="index.php?page=Rutas_RutasList&orderBy=rutaorigen&orderDescending=0">Origen</a>
          {{endifnot OrderByRutaorigen}}
          {{if OrderRutaorigenDesc}}
          <a class="orden orden-desc" href="index.php?page=Rutas_RutasList&orderBy=clear&orderDescending=0">Origen</a>
          {{endif OrderRutaorigenDesc}}
          {{if OrderRutaorigen}}
          <a class="orden orden-asc" href="index.php?page=Rutas_RutasList&orderBy=rutaorigen&orderDescending=1">Origen</a>
          {{endif OrderRutaorigen}}
        </th>
        <th>
          {{ifnot OrderByRutadestino}}
          <a class="orden" href="index.php?page=Rutas_RutasList&orderBy=rutadestino&orderDescending=0">Destino</a>
          {{endifnot OrderByRutadestino}}
          {{if OrderRutadestinoDesc}}
          <a class="orden orden-desc" href="index.php?page=Rutas_RutasList&orderBy=clear&orderDescending=0">Destino</a>
          {{endif OrderRutadestinoDesc}}
          {{if OrderRutadestino}}
          <a class="orden orden-asc" href="index.php?page=Rutas_RutasList&orderBy=rutadestino&orderDescending=1">Destino</a>
          {{endif OrderRutadestino}}
        </th>
        <th>Estado</th>
        <th>
          {{if create}}
          <a class="acc acc-nuevo" href="index.php?page=Rutas_RutasForm&mode=INS">Nuevo</a>
          {{endif create}}
        </th>
      </tr>
    </thead>
    <tbody>
      {{foreach rutas}}
      <tr>
        <td>{{rutacod}}</td>
        <td><a class="link" href="index.php?page=Rutas_RutasForm&mode=DSP&rutacod={{rutacod}}">{{rutaorigen}}</a></td>
        <td>{{rutadestino}}</td>
        <td class="center"><span class="estado estado-{{rutaest}}">{{rutaestDsc}}</span></td>
        <td class="center">
          {{if ~read}}
          <a class="acc acc-ver" href="index.php?page=Rutas_RutasForm&mode=DSP&rutacod={{rutacod}}">Ver</a>
          {{endif ~read}}
          {{if ~update}}
          <a class="acc acc-editar" href="index.php?page=Rutas_RutasForm&mode=UPD&rutacod={{rutacod}}">Editar</a>
          {{endif ~update}}
          {{if ~delete}}
          <a class="acc acc-eliminar" href="index.php?page=Rutas_RutasForm&mode=DEL&rutacod={{rutacod}}">Eliminar</a>
          {{endif ~delete}}
        </td>
      </tr>
      {{endfor rutas}}
    </tbody>
  </table>
  {{pagination}}
</section>
