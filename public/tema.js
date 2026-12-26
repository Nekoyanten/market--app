// Va en el encabezado para que la página no parpadee en claro antes de oscurecerse
try {
  const guardado = localStorage.getItem('tema');
  if (guardado) document.documentElement.dataset.tema = guardado;
} catch { /* sin almacenamiento se usa el tema claro */ }
