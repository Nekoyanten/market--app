// Mejoras sobre los formularios: todo funciona también sin este archivo.
const $ = (selector) => document.querySelector(selector);
const $$ = (selector) => document.querySelectorAll(selector);

const aviso = $('#aviso');
let espera;
function avisar(texto) {
  clearTimeout(espera);
  aviso.textContent = texto;
  aviso.classList.toggle('visible', !!texto);
  if (texto) espera = setTimeout(() => aviso.classList.remove('visible'), 3500);
}
avisar(aviso.textContent.trim());

// Carrito y favoritos sin recargar la página
document.addEventListener('submit', async (evento) => {
  const formulario = evento.target, boton = evento.submitter;
  if (formulario.dataset.confirmar && !confirm(formulario.dataset.confirmar)) return evento.preventDefault();
  if (!formulario.matches('[data-parcial]')) return;
  evento.preventDefault();
  if (formulario.ariaBusy === 'true') return;
  formulario.ariaBusy = 'true';
  try {
    const respuesta = await fetch(formulario.action, { method: 'POST', body: new FormData(formulario, boton), headers: { 'X-Requested-With': 'fetch' } });
    if (respuesta.redirected) return location.assign(respuesta.url); // hace falta entrar
    if (!respuesta.ok) throw new Error(respuesta.status);
    const cantidad = respuesta.headers.get('X-Cantidad'), favorito = respuesta.headers.get('X-Favorito');
    if (cantidad !== null) {
      const html = await respuesta.text(), foco = boton?.getAttribute('aria-label');
      $$('[data-carrito]').forEach((caja) => { caja.innerHTML = html; });
      $$('[data-cantidad]').forEach((globo) => { globo.textContent = cantidad; globo.hidden = cantidad === '0'; });
      if (foco && !document.contains(boton)) [...$$('[data-carrito] button')].find((b) => b.ariaLabel === foco)?.focus();
    }
    if (favorito !== null) boton.ariaPressed = favorito;
    avisar(decodeURIComponent(respuesta.headers.get('X-Aviso') ?? ''));
  } catch {
    avisar('No se pudo completar. Recarga la página e intenta de nuevo.');
  } finally {
    formulario.ariaBusy = 'false';
  }
});

// Muestra la foto elegida antes de subirla
$$('[data-vista-previa]').forEach((campo) => campo.addEventListener('change', () => {
  const archivo = campo.files[0], caja = campo.closest('label');
  if (!archivo || !archivo.type.startsWith('image/')) return;
  let imagen = caja.querySelector('img');
  if (!imagen) {
    imagen = document.createElement('img');
    imagen.alt = 'Vista previa';
    caja.querySelector('.sin-foto').replaceWith(imagen);
  }
  URL.revokeObjectURL(imagen.dataset.url ?? '');
  imagen.src = imagen.dataset.url = URL.createObjectURL(archivo);
}));

$('[data-orden] select')?.addEventListener('change', (evento) => evento.target.form.requestSubmit());

const tema = $('#tema');
const pintarTema = () => {
  const oscuro = document.documentElement.dataset.tema === 'oscuro';
  tema.ariaPressed = oscuro;
  tema.querySelector('use').setAttribute('href', `/img/iconos.svg#${oscuro ? 'sol' : 'luna'}`);
  tema.querySelector('span').textContent = oscuro ? 'Modo claro' : 'Modo oscuro';
};
tema.addEventListener('click', () => {
  document.documentElement.dataset.tema = document.documentElement.dataset.tema === 'oscuro' ? 'claro' : 'oscuro';
  try { localStorage.setItem('tema', document.documentElement.dataset.tema); } catch { /* solo dura esta visita */ }
  pintarTema();
});
pintarTema();
