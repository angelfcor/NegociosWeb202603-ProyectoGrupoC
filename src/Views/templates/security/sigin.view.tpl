<section class="fullCenter">
  <form class="grid encaex-auth" method="post" action="index.php?page=Sec_Register">
    <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
    <section class="encaex-auth-cabecera row col-12 col-m-8 offset-m-2 col-xl-6 offset-xl-3">
      <h1 class="col-12">Crea tu cuenta</h1>
    </section>
    <section class="encaex-auth-cuerpo py-5 row col-12 col-m-8 offset-m-2 col-xl-6 offset-xl-3">
      <div class="row">
        <label class="col-12 col-m-4 flex align-center" for="txtName">Nombre Completo</label>
        <div class="col-12 col-m-8">
          <input class="width-full" type="text" id="txtName" name="txtName" maxlength="80" value="{{txtName}}" placeholder="Tu nombre" />
        </div>
        {{if errorName}}
        <div class="error col-12 py-2 col-m-8 offset-m-4">{{errorName}}</div>
        {{endif errorName}}
      </div>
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
      <div class="row right flex-end px-4">
        <a class="link mx-3 flex align-center" href="index.php?page=Sec_Login">¿Ya tienes cuenta? Inicia sesión</a>
        <button class="primary" id="btnSignin" type="submit">Crear Cuenta</button>
      </div>
    </section>
  </form>
</section>
