/* Dragon Ball · Torneos — comportamiento de interfaz (sin dependencias).
   Toda la lógica de negocio se valida también en el servidor. */
(function () {
  "use strict";

  /* ---- Menú móvil ---- */
  var toggle = document.getElementById("menu-toggle");
  var nav = document.getElementById("main-nav");
  if (toggle && nav) {
    toggle.addEventListener("click", function () {
      var abierto = nav.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", String(abierto));
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && nav.classList.contains("is-open")) {
        nav.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
        toggle.focus();
      }
    });
  }

  /* ---- Notificaciones ---- */
  function cerrarToast(t) {
    t.classList.add("is-leaving");
    setTimeout(function () { t.remove(); }, 260);
  }
  document.querySelectorAll(".toast").forEach(function (t) {
    var btn = t.querySelector("button");
    if (btn) btn.addEventListener("click", function () { cerrarToast(t); });
    if (!t.classList.contains("toast--error")) setTimeout(function () { if (t.isConnected) cerrarToast(t); }, 6500);
  });

  /* ---- Ventana de confirmación ---- */
  var modal = document.getElementById("confirm-modal");
  var pendiente = null;
  if (modal && typeof modal.showModal === "function") {
    var titulo = modal.querySelector("[data-modal-title]");
    var texto = modal.querySelector("[data-modal-text]");
    var ok = modal.querySelector("[data-modal-ok]");
    var cancelar = modal.querySelector("[data-modal-cancel]");
    document.addEventListener("submit", function (e) {
      var form = e.target;
      if (!form.hasAttribute || !form.hasAttribute("data-confirm") || form.dataset.confirmado === "1") return;
      e.preventDefault();
      pendiente = form;
      titulo.textContent = form.dataset.confirmTitle || "¿Confirmas esta acción?";
      texto.textContent = form.dataset.confirm;
      ok.textContent = form.dataset.confirmOk || "Confirmar";
      ok.className = "btn " + (form.dataset.confirmKind === "danger" ? "btn--danger" : "btn--primary");
      modal.showModal();
    }, true);
    ok.addEventListener("click", function () {
      var form = pendiente;
      modal.close();
      if (form) { form.dataset.confirmado = "1"; if (form.requestSubmit) form.requestSubmit(); else form.submit(); }
    });
    cancelar.addEventListener("click", function () { pendiente = null; modal.close(); });
    modal.addEventListener("click", function (e) { if (e.target === modal) { pendiente = null; modal.close(); } });
  }

  /* ---- Indicador de carga al enviar formularios ---- */
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (e.defaultPrevented || !form.tagName || form.tagName !== "FORM") return;
    var btn = form.querySelector('button[type="submit"]:not([data-no-loading])');
    if (btn) {
      btn.classList.add("is-loading");
      btn.setAttribute("aria-busy", "true");
      setTimeout(function () { btn.disabled = true; }, 0); // no impide el envío del formulario
    }
  });
  window.addEventListener("pageshow", function () {
    document.querySelectorAll("button.is-loading").forEach(function (b) {
      b.classList.remove("is-loading"); b.disabled = false; b.removeAttribute("aria-busy");
    });
  });

  /* ---- Validación complementaria en el navegador ---- */
  function marcar(el) { el.classList.toggle("is-invalid", !el.validity.valid); }
  document.querySelectorAll("form[data-validate]").forEach(function (form) {
    form.addEventListener("blur", function (e) { if (e.target.willValidate) marcar(e.target); }, true);
    form.addEventListener("input", function (e) { if (e.target.willValidate && e.target.classList.contains("is-invalid")) marcar(e.target); });
    form.addEventListener("submit", function (e) {
      if (!form.checkValidity()) {
        e.preventDefault();
        form.querySelectorAll("input,select,textarea").forEach(function (el) { if (el.willValidate) marcar(el); });
        var primero = form.querySelector(":invalid");
        if (primero) { primero.focus(); if (primero.reportValidity) primero.reportValidity(); }
      }
    });
  });

  // Contraseña y confirmación coinciden
  document.querySelectorAll("[data-match]").forEach(function (conf) {
    var origen = document.getElementById("id_" + conf.dataset.match);
    function comprobar() {
      conf.setCustomValidity(origen && conf.value && conf.value !== origen.value ? "Las contraseñas no coinciden." : "");
    }
    conf.addEventListener("input", comprobar);
    if (origen) origen.addEventListener("input", comprobar);
  });

  // Un peleador no puede enfrentarse a sí mismo
  document.querySelectorAll("[data-distinct-from]").forEach(function (sel) {
    var otro = document.getElementById("id_" + sel.dataset.distinctFrom);
    function comprobar() {
      sel.setCustomValidity(otro && sel.value && sel.value === otro.value ? "Un peleador no puede enfrentarse a sí mismo." : "");
    }
    sel.addEventListener("change", comprobar);
    if (otro) otro.addEventListener("change", comprobar);
    comprobar();
  });

  // Mostrar/ocultar contraseña no es necesario; se mantiene el campo nativo.

  /* ---- Resultado: limitar los ganadores a los peleadores del duelo elegido ---- */
  var datos = document.getElementById("duelos-data");
  var selDuelo = document.getElementById("id_duelo_id");
  var selGanador = document.querySelector("[data-ganador]");
  if (datos && selDuelo && selGanador) {
    var mapa = JSON.parse(datos.textContent || "{}");
    var todas = Array.prototype.map.call(selGanador.options, function (o) { return { value: o.value, text: o.textContent }; });
    var actual = selGanador.value;
    var aplicar = function () {
      var par = mapa[selDuelo.value];
      var previo = selGanador.value || actual;
      selGanador.innerHTML = "";
      todas.forEach(function (o) {
        if (!o.value || (par && par.some(function (p) { return String(p.id) === o.value; }))) {
          var op = document.createElement("option");
          op.value = o.value; op.textContent = o.text;
          selGanador.appendChild(op);
        }
      });
      if (Array.prototype.some.call(selGanador.options, function (o) { return o.value === previo; })) selGanador.value = previo;
      actual = "";
    };
    selDuelo.addEventListener("change", aplicar);
    aplicar();
  }
})();

/* ---- Peleador: vista previa y validación de la imagen subida ---- */
(function () {
  var input = document.querySelector("[data-imagen]");
  if (!input) return;
  var vista = document.getElementById("imagen-vista");
  var aviso = document.querySelector("[data-imagen-aviso]");
  var original = vista ? vista.innerHTML : "";
  var LIMITE = 2 * 1024 * 1024, TIPOS = ["image/jpeg", "image/png", "image/webp"];
  input.addEventListener("change", function () {
    var f = input.files && input.files[0];
    input.setCustomValidity("");
    if (aviso) aviso.textContent = "";
    if (!f) { if (vista) vista.innerHTML = original; return; }
    var error = "";
    if (TIPOS.indexOf(f.type) === -1) error = "El archivo debe ser JPG, PNG o WebP.";
    else if (f.size > LIMITE) error = "La imagen pesa más de 2 MB.";
    if (error) {
      input.setCustomValidity(error); input.classList.add("is-invalid");
      if (aviso) aviso.textContent = error;
      if (vista) vista.innerHTML = original;
      return;
    }
    input.classList.remove("is-invalid");
    if (vista) {
      var img = new Image();
      img.alt = "Vista previa de la imagen seleccionada";
      img.onload = function () {
        if (img.naturalWidth < 100 || img.naturalHeight < 100) {
          input.setCustomValidity("La imagen debe medir al menos 100×100 píxeles.");
          if (aviso) aviso.textContent = "La imagen debe medir al menos 100×100 píxeles.";
        }
      };
      img.src = URL.createObjectURL(f);
      vista.innerHTML = '<span class="retrato retrato--lg retrato--foto"></span>';
      vista.firstChild.appendChild(img);
    }
  });
})();
