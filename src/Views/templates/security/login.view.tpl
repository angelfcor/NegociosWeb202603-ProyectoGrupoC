<section class="fullCenter">
  <form class="grid encaex-auth" method="post" action="index.php?page=Sec_Login">
    <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
    <input type="hidden" name="redirto" value="{{redirto}}" />
    <section class="encaex-auth-cabecera row col-12 col-m-8 offset-m-2 col-xl-6 offset-xl-3">
      <h1 class="col-12">Iniciar Sesión</h1>
    </section>
    <section class="encaex-auth-cuerpo py-5 row col-12 col-m-8 offset-m-2 col-xl-6 offset-xl-3">
      <div class="row">
        <label class="col-12 col-m-4 flex align-center" for="txtEmail">Correo Electrónico</label>
        <div class="col-12 col-m-8">
          <input class="width-full" type="email" id="txtEmail" name="txtEmail" value="{{txtEmail}}" />
        </div>
        {{if errorEmail}}
          <div class="error col-12 py-2 col-m-8 offset-m-4">{{errorEmail}}</div>
        {{endif errorEmail}}
      </div>
      <div class="row">
        <label class="col-12 col-m-4 flex align-center" for="txtPswd">Contraseña</label>
        <div class="col-12 col-m-8">
         <input class="width-full" type="password" id="txtPswd" name="txtPswd" value="{{txtPswd}}" />
        </div>
        {{if errorPswd}}
        <div class="error col-12 py-2 col-m-8 offset-m-4">{{errorPswd}}</div>
        {{endif errorPswd}}
      </div>
    {{if generalError}}
      <div class="error col-12 py-2">
        {{generalError}}
      </div>
    {{endif generalError}}
    <div class="row right flex-end px-4">
      <a class="link mx-3 flex align-center" href="index.php?page=Sec_Register">¿No tienes cuenta? Regístrate</a>
      <button class="primary" id="btnLogin" type="submit">Iniciar Sesión</button>
    </div>
    </section>
  </form>
</section>
