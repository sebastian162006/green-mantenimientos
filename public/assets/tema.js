// Tema claro / oscuro. Se carga en el <head> para pintar el tema elegido desde el primer instante.
// Sin elección guardada se usa el claro. La elección se recuerda en este navegador.
(function () {
  var raiz = document.documentElement, clave = 'tema';
  raiz.classList.add('js');
  function guardado() { try { return localStorage.getItem(clave); } catch (e) { return null; } }
  function aplicar(t) {
    raiz.setAttribute('data-tema', t);
    var mc = document.querySelector('meta[name="theme-color"]');
    if (mc) mc.setAttribute('content', t === 'oscuro' ? '#131d18' : '#22312a');
    document.querySelectorAll('[data-set-tema]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-set-tema') === t ? 'true' : 'false');
    });
  }
  var inicial = guardado();
  aplicar(inicial === 'oscuro' ? 'oscuro' : 'claro');
  document.addEventListener('DOMContentLoaded', function () {
    aplicar(raiz.getAttribute('data-tema'));
    document.querySelectorAll('[data-set-tema]').forEach(function (b) {
      b.addEventListener('click', function () {
        var t = b.getAttribute('data-set-tema') === 'oscuro' ? 'oscuro' : 'claro';
        aplicar(t);
        try { localStorage.setItem(clave, t); } catch (e) { /* sin almacenamiento: vale solo para esta visita */ }
      });
    });
  });
})();
