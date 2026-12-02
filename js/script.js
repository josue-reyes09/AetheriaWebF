'use strict';

const URL_PROCESAR = 'php/procesar.php';

/* 1. Mensaje de bienvenida al cargar completamente el sitio */
window.addEventListener('load', () => {
    alert('¡Bienvenido a Aetheria!\n\nSoluciones informáticas para tu empresa.');
});

/* 2. Reloj en tiempo real (formato de 12 horas) en el header */
const elReloj = document.getElementById('reloj');

function dosDigitos(n) {
    return String(n).padStart(2, '0');
}

function formatearHora12(fecha) {
    const horas24 = fecha.getHours();
    const periodo = horas24 >= 12 ? 'PM' : 'AM';
    const horas12 = horas24 % 12 || 12; // 0 -> 12, 13 -> 1, etc.
    return `${dosDigitos(horas12)}:${dosDigitos(fecha.getMinutes())}:${dosDigitos(fecha.getSeconds())} ${periodo}`;
}

function actualizarReloj() {
    elReloj.textContent = formatearHora12(new Date());
}

actualizarReloj();
setInterval(actualizarReloj, 1000);

/* 3. Detectar la selección de un servicio en el <select> */
const formulario = document.getElementById('formulario-contacto');
const selectServicio = document.getElementById('servicio');
const infoServicio = document.getElementById('info-servicio');

const descripcionesServicio = {
    'Soporte técnico': 'Resolvemos problemas y mantenemos tu infraestructura funcionando.',
    'Desarrollo web': 'Aplicaciones web modernas y escalables.',
    'Redes corporativas': 'Redes seguras y eficientes para tu comunicación interna.',
    'Ciberseguridad': 'Protección de tus datos y de tus sistemas.',
    'Nube y respaldos': 'Servicios en la nube y respaldos automatizados.',
    'Bases de datos': 'Consultoría e implementación de bases de datos.'
};

selectServicio.addEventListener('change', () => {
    const nombre = selectServicio.options[selectServicio.selectedIndex].text;
    const detalle = descripcionesServicio[nombre] || '';
    infoServicio.textContent = `Servicio seleccionado: ${nombre}. ${detalle}`;
    console.log('Servicio seleccionado:', nombre);
});

/* 4. Eventos del mouse (mouseover / mouseleave) en botones */
const barraEstado = document.getElementById('barra-estado');

document.querySelectorAll('.boton').forEach((boton) => {
    boton.addEventListener('mouseover', () => {
        const texto = boton.textContent.trim();
        barraEstado.textContent = `Cursor sobre el botón: "${texto}"`;
        barraEstado.classList.add('visible');
        console.log('mouseover →', texto);
    });

    boton.addEventListener('mouseleave', () => {
        barraEstado.classList.remove('visible');
        console.log('mouseleave →', boton.textContent.trim());
    });
});

/* 5. Validación: ningún campo puede enviarse vacío (el servidor vuelve a validar) */
const CAMPOS = ['nombre', 'correo', 'telefono', 'servicio', 'mensaje'];
const patronCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function mostrarError(campo, mensaje) {
    const spanError = document.getElementById(`error-${campo.id}`);
    spanError.textContent = mensaje;
    if (mensaje) {
        campo.setAttribute('aria-invalid', 'true');
    } else {
        campo.removeAttribute('aria-invalid');
    }
}

function validarCampo(campo) {
    const valor = campo.value.trim();
    let mensaje = '';

    if (valor === '') {
        mensaje = campo.tagName === 'SELECT'
            ? 'Selecciona un servicio.'
            : 'Este campo es obligatorio.';
    } else if (campo.type === 'email' && !patronCorreo.test(valor)) {
        mensaje = 'Escribe un correo válido, por ejemplo nombre@dominio.com.';
    }

    mostrarError(campo, mensaje);
    return mensaje === '';
}

// Si un campo ya tenía error, se revalida mientras la persona corrige
['input', 'change'].forEach((evento) => {
    formulario.addEventListener(evento, (e) => {
        if (e.target.getAttribute('aria-invalid') === 'true') {
            validarCampo(e.target);
        }
    });
});

// Al borrar el formulario se limpian errores y avisos
formulario.addEventListener('reset', () => {
    CAMPOS.forEach((id) => mostrarError(document.getElementById(id), ''));
    infoServicio.textContent = '';
});

/* 6. Envío al servidor (PHP + MySQL)
   Devuelve { ok, mensaje, errores } igual que procesar.php */
async function enviarAlServidor(registro) {
    try {
        const respuesta = await fetch(URL_PROCESAR, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: new URLSearchParams(registro)
        });
        return await respuesta.json();
    } catch (error) {
        console.error('Error de red o respuesta inválida:', error);
        return {
            ok: false,
            mensaje: 'No se pudo conectar con el servidor. Intenta de nuevo.',
            errores: {}
        };
    }
}

// Muestra en el formulario los errores devueltos por el servidor
function aplicarErroresServidor(errores) {
    Object.entries(errores || {}).forEach(([id, mensaje]) => {
        const campo = document.getElementById(id);
        if (campo) mostrarError(campo, mensaje);
    });
}

/* 7. Ventana emergente para revisar y enviar los datos
   Etapa 1: la persona revisa y pulsa "Confirmar y enviar".
   Etapa 2: el servidor guarda el registro y se muestra la confirmación. */
const dialogo = document.getElementById('confirmacion');
const dialogoTitulo = document.getElementById('confirmacion-titulo');
const dialogoTexto = document.getElementById('confirmacion-texto');
const dialogoDatos = document.getElementById('confirmacion-datos');
const accionesRevision = document.getElementById('acciones-revision');
const accionesExito = document.getElementById('acciones-exito');
const botonEnviar = document.getElementById('confirmacion-enviar');
const botonEditar = document.getElementById('confirmacion-editar');
const botonAceptar = document.getElementById('confirmacion-aceptar');
const botonBorrar = document.getElementById('confirmacion-borrar');

// El usuario de BD solo tiene INSERT: ya no se puede eliminar desde el navegador
// (puedes quitar este botón del HTML)
if (botonBorrar) botonBorrar.hidden = true;

let registroActual = null;
let enviado = false;

function pintarDatos(registro) {
    // textContent (no innerHTML) para no interpretar HTML escrito por la persona
    dialogoDatos.replaceChildren();
    const filas = [
        ['Nombre', registro.nombre],
        ['Correo', registro.correo],
        ['Teléfono', registro.telefono],
        ['Servicio', registro.servicio],
        ['Mensaje', registro.mensaje]
    ];
    filas.forEach(([etiqueta, valor]) => {
        const dt = document.createElement('dt');
        const dd = document.createElement('dd');
        dt.textContent = etiqueta;
        dd.textContent = valor;
        dialogoDatos.append(dt, dd);
    });
}

// Envío al pulsar "Enviar": valida y abre la revisión
formulario.addEventListener('submit', (e) => {
    e.preventDefault();

    const todosValidos = CAMPOS
        .map((id) => validarCampo(document.getElementById(id)))
        .every(Boolean);

    if (!todosValidos) {
        formulario.querySelector('[aria-invalid="true"]')?.focus();
        return;
    }

    abrirRevision({
        nombre: formulario.nombre.value.trim(),
        correo: formulario.correo.value.trim(),
        telefono: formulario.telefono.value.trim(),
        servicio: formulario.servicio.value,
        mensaje: formulario.mensaje.value.trim()
    });
});

// Etapa 1: revisión antes de enviar
async function abrirRevision(registro) {
    registroActual = registro;
    enviado = false;

    dialogoTitulo.textContent = 'Revisa tus datos';
    dialogoTexto.textContent = 'Confirma que la información es correcta para enviarla.';
    pintarDatos(registro);
    accionesRevision.hidden = false;
    accionesExito.hidden = true;

    if (typeof dialogo.showModal === 'function') {
        dialogo.showModal();
        botonEnviar.focus();
    } else if (confirm('¿Enviar los datos del formulario?')) {
        // Respaldo para navegadores sin <dialog>
        const resultado = await enviarAlServidor(registro);
        if (resultado.ok) {
            alert(resultado.mensaje);
            formulario.reset();
        } else {
            aplicarErroresServidor(resultado.errores);
            alert(resultado.mensaje);
        }
        registroActual = null;
    }
}

// Etapa 2: envío realizado
function mostrarExito(mensaje) {
    dialogoTitulo.textContent = `¡Gracias, ${registroActual.nombre}!`;
    dialogoTexto.textContent = mensaje || 'Tu solicitud fue enviada y guardada en el servidor.';
    accionesRevision.hidden = true;
    accionesExito.hidden = false;
    botonAceptar.focus();
}

botonEnviar.addEventListener('click', async () => {
    botonEnviar.disabled = true;
    botonEditar.disabled = true;
    botonEnviar.textContent = 'Enviando…';

    const resultado = await enviarAlServidor(registroActual);

    botonEnviar.disabled = false;
    botonEditar.disabled = false;
    botonEnviar.textContent = 'Confirmar y enviar';

    if (resultado.ok) {
        enviado = true;
        console.log('Formulario enviado:', registroActual);
        mostrarExito('Tu solicitud fue enviada y guardada en el servidor.');
    } else {
        // Se cierra la ventana para que la persona corrija los campos marcados
        aplicarErroresServidor(resultado.errores);
        dialogo.close();
        if (!resultado.errores || Object.keys(resultado.errores).length === 0) {
            alert(resultado.mensaje);
        }
    }
});

// "Volver a editar" cierra la ventana y conserva lo escrito
botonEditar.addEventListener('click', () => dialogo.close());

botonAceptar.addEventListener('click', () => dialogo.close());

// Al cerrar (botón o tecla Esc): si ya se envió, se limpia el formulario;
// si no, se conservan los datos y el foco va al primer error (o al nombre)
dialogo.addEventListener('close', () => {
    if (enviado) {
        formulario.reset();
    } else {
        const primerError = formulario.querySelector('[aria-invalid="true"]');
        (primerError || formulario.nombre).focus();
    }
    registroActual = null;
    enviado = false;
});