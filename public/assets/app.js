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
  // Marca que hay JavaScript (activa los controles que solo funcionan con él).
  document.documentElement.classList.add('js');

  // Mostrar u ocultar la contraseña.
  document.querySelectorAll('[data-ver-clave]').forEach(function (b) {
    b.addEventListener('click', function () {
      var campo = document.getElementById(b.getAttribute('data-ver-clave'));
      if (!campo) return;
      var oculto = campo.type === 'password';
      campo.type = oculto ? 'text' : 'password';
      b.textContent = oculto ? 'Ocultar' : 'Mostrar';
    });
  });

  // Evita el doble envío: el botón queda bloqueado mientras responde el servidor.
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var boton = f.querySelector('button[type="submit"]');
      if (!boton) return;
      setTimeout(function () { boton.disabled = true; }, 0);
      // si el navegador vuelve a esta página (atrás), se libera
      window.addEventListener('pageshow', function () { boton.disabled = false; });
    });
  });

  // Los avisos de éxito se retiran solos a los pocos segundos.
  document.querySelectorAll('.alert.ok').forEach(function (a) {
    setTimeout(function () {
      a.style.transition = 'opacity .5s';
      a.style.opacity = '0';
      setTimeout(function () { a.remove(); }, 550);
    }, 6000);
  });

  // Botón «Imprimir».
  document.querySelectorAll('[data-imprimir]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });
})();
