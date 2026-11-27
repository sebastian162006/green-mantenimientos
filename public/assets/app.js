// Mejoras de interfaz sin dependencias. La aplicación funciona sin JavaScript.
(function () {
  // Al elegir la sede se propone el contacto registrado para esa sede.
  var radios = document.querySelectorAll('input[name="id_ubicacion"][data-contacto]');
  var nombre = document.getElementById('contacto_nombre');
  var tel = document.getElementById('contacto_telefono');
  var tocado = false;
  [nombre, tel].forEach(function (el) { if (el) el.addEventListener('input', function () { tocado = true; }); });
  radios.forEach(function (r) {
    r.addEventListener('change', function () {
      if (tocado || !nombre || !tel) return;
      nombre.value = r.getAttribute('data-contacto') || '';
      tel.value = r.getAttribute('data-tel') || '';
    });
  });
  // Confirmación antes de acciones que no se pueden deshacer.
  document.querySelectorAll('form[data-confirmar]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.getAttribute('data-confirmar'))) e.preventDefault();
    });
  });
})();
