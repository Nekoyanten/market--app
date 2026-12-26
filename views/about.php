<div class="cabeza"><h1>Cómo está hecho</h1></div>
<section class="tarjeta proyecto">
  <p>Mercado Vecino empezó como un ejercicio de registro de usuarios en PHP. Funcionaba a medias y tenía fallas graves de seguridad. Primero lo convertí en una tienda segura; después, en una feria donde los emprendimientos del barrio publican sus productos y atienden sus propios pedidos.</p>
  <h2>Quién hace qué</h2>
  <ol class="camino roles">
    <li><b>Vecino</b><span>Busca, arma un carrito con productos de varios emprendimientos y sigue el avance de cada parte.</span></li>
    <li><b>Emprendimiento</b><span>Pide entrar, sube productos con foto y avanza sus pedidos: nuevo, preparando, listo, entregado.</span></li>
    <li><b>Administración</b><span>Aprueba, pausa o rechaza emprendimientos y cuida las cuentas.</span></li>
  </ol>
  <h2>El camino de una petición</h2>
  <ol class="camino">
    <li><b>Entrada</b><span><code>public/index.php</code> es el único archivo PHP que se puede abrir desde internet.</span></li>
    <li><b>Permisos</b><span><code>routes.php</code> dice quién puede entrar a cada página: todos, con sesión, emprendimiento aprobado o administración. <code>App</code> lo revisa antes de seguir.</span></li>
    <li><b>Controlador</b><span>Valida lo que llega y decide qué responder.</span></li>
    <li><b>Modelo</b><span>Habla con PostgreSQL, siempre con parámetros.</span></li>
    <li><b>Vista</b><span>Arma el HTML y protege cada texto.</span></li>
  </ol>
  <h2>Lo que resolví al convertirla en feria</h2>
  <div class="cambios">
    <article><h3>Lo ajeno no se toca</h3><p>Cambiar el número en <code>/panel/productos/7</code> no sirve: el producto se busca junto con el emprendimiento de la sesión, nunca con uno que venga del formulario.</p>
<pre tabindex="0"><ins>WHERE p.id = ? AND p.seller_id = ?</ins></pre></article>
    <article><h3>Fotos sin sorpresas</h3><p>Cada foto se vuelve a dibujar con GD al tamaño de la ficha. Un archivo disfrazado de imagen no pasa, y el código pegado al final de una imagen real se pierde.</p>
<pre tabindex="0"><ins>Picture::redraw($path, 720, 800)</ins></pre></article>
    <article><h3>Un pedido, varias manos</h3><p>Un carrito puede tener productos de tres emprendimientos. El pedido se divide y cada parte lleva su propio estado, así nadie ve lo que le compraron a otro.</p>
<pre tabindex="0"><ins>PRIMARY KEY (order_id, seller_id)</ins></pre></article>
    <article><h3>Estados con reglas</h3><p>Un pedido no salta de «nuevo» a «entregado», y lo entregado ya no se cancela. Si se cancela antes, las unidades vuelven al inventario en la misma transacción.</p>
<pre tabindex="0"><ins>'listo' => ['entregado', 'cancelado']</ins></pre></article>
  </div>
  <h2>Lo que cambió desde el ejercicio original</h2>
  <div class="cambios">
    <article><h3>Consultas</h3><p>El texto del formulario se pegaba a la consulta. Con el correo correcto y unas comillas se entraba sin contraseña.</p>
<pre tabindex="0"><del>where u.email='$e_mail'</del>
<ins>WHERE lower(email) = ?</ins></pre></article>
    <article><h3>Contraseñas</h3><p>MD5 se calcula tan rápido que se puede adivinar probando millones de claves. <code>password_hash</code> es lento a propósito.</p>
<pre tabindex="0"><del>md5($p_wd)</del>
<ins>password_hash($password, PASSWORD_DEFAULT)</ins></pre></article>
    <article><h3>Permisos</h3><p>La lista de usuarios tenía la revisión de sesión comentada. Ahora ninguna ruta existe sin decir quién entra.</p>
<pre tabindex="0"><del>/* session_start(); … */</del>
<ins>['GET', '/admin/usuarios', 'admin', …]</ins></pre></article>
    <article><h3>Borrado</h3><p>Un enlace bastaba para borrar una cuenta. Ahora hace falta un formulario con un código secreto de la sesión.</p>
<pre tabindex="0"><del>delete_user.php?userId=3</del>
<ins>POST /admin/usuarios/3/borrar</ins></pre></article>
    <article><h3>Inventario</h3><p>Si dos personas compran la última unidad a la vez, la base de datos reserva la fila y solo una lo logra.</p>
<pre tabindex="0"><ins>SELECT … FOR UPDATE OF p</ins></pre></article>
    <article><h3>Clave de la base de datos</h3><p>Estaba escrita en el código. Ahora vive en un archivo <code>.env</code> que no se sube a GitHub.</p>
<pre tabindex="0"><del>$password = "…";</del>
<ins>getenv('DB_PASSWORD')</ins></pre></article>
  </div>
  <p><a href="https://github.com/Nekoyanten/market--app">Ver el código en GitHub</a></p>
</section>
