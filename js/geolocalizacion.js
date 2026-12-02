'use strict';
 
/* ============================================================
   Módulo de Geolocalización + Estado del Tiempo (Aetheria)
   - HTML5 Geolocation API  → coordenadas del visitante
   - OpenWeatherMap (Fetch) → temperatura, humedad e ícono
   Todo el proceso se reporta en la consola (F12).
   ============================================================ */
 
// 1. Configuración ----------------------------------------------------------
const OWM_API_KEY = '1733d52683b8641c4310fbfbec9a471c';   // https://home.openweathermap.org/api_keys
const OWM_URL = 'https://api.openweathermap.org/data/2.5/weather';
 
// Coordenadas de respaldo (fallback): Ciudad Juárez
const UBICACION_RESPALDO = { lat: 31.6904, lon: -106.4245, nombre: 'Ciudad Juárez' };
 
// Parámetros de la consulta de ubicación
const OPCIONES_GEO = {
    enableHighAccuracy: true, // prioriza la mayor precisión (GPS/Wi-Fi)
    timeout: 10000,           // máximo 10 segundos de espera
    maximumAge: 0             // no usar coordenadas en caché
};
 
// 2. Se ejecuta cuando el HTML terminó de cargar ----------------------------
document.addEventListener('DOMContentLoaded', () => {
    obtenerUbicacionDispositivo();
});
 
// 3. Ubicación del dispositivo ----------------------------------------------
function obtenerUbicacionDispositivo() {
    console.log('--- Módulo de geolocalización ---');
    console.log(`Origen de la página: ${window.location.origin}`);
    console.log(`Contexto seguro (HTTPS o localhost): ${window.isSecureContext}`);
 
    if (!('geolocation' in navigator)) {
        console.error('Error: Este navegador no soporta la API de Geolocalización.');
        usarRespaldo('el navegador no soporta geolocalización');
        return;
    }
 
    // Los navegadores solo permiten geolocalización en https:// o localhost
    if (!window.isSecureContext) {
        console.warn('Contexto NO seguro: el navegador bloquea la geolocalización en http:// (excepto localhost). Se requiere HTTPS.');
        usarRespaldo('la página no se sirve por HTTPS ni desde localhost');
        return;
    }
 
    console.log('Solicitando permiso de ubicación al usuario...');
    navigator.geolocation.getCurrentPosition(alObtenerPosicion, alFallarPosicion, OPCIONES_GEO);
}
 
// Callback de éxito: el usuario ACEPTÓ el permiso
function alObtenerPosicion(posicion) {
    const { latitude, longitude, accuracy } = posicion.coords;
 
    console.log('Permiso de ubicación concedido.');
    console.log(`Latitud: ${latitude}`);
    console.log(`Longitud: ${longitude}`);
    console.log(`Precisión aproximada: ${accuracy.toFixed(2)} metros`);
 
    consultarClima(latitude, longitude, 'Tu ubicación actual');
}
 
// Callback de error: el usuario RECHAZÓ el permiso o hubo un fallo
function alFallarPosicion(error) {
    let motivo;
 
    switch (error.code) {
        case error.PERMISSION_DENIED:
            console.warn('Permiso denegado: El usuario rechazó compartir la ubicación del dispositivo.');
            motivo = 'el usuario denegó el permiso';
            break;
        case error.POSITION_UNAVAILABLE:
            console.error('Ubicación no disponible: No se pudo determinar la posición actual.');
            motivo = 'la ubicación no está disponible';
            break;
        case error.TIMEOUT:
            console.error('Tiempo agotado: Se excedió el tiempo de espera para obtener la ubicación.');
            motivo = 'se agotó el tiempo de espera';
            break;
        default:
            console.error('Error desconocido al obtener la ubicación:', error.message);
            motivo = 'error desconocido';
            break;
    }
 
    usarRespaldo(motivo);
}
 
// 4. Coordenadas de respaldo (fallback) -------------------------------------
function usarRespaldo(motivo) {
    const { lat, lon, nombre } = UBICACION_RESPALDO;
 
    console.warn(`Coordenadas de respaldo activadas (${nombre}). Motivo: ${motivo}.`);
    console.log(`Latitud (respaldo): ${lat}`);
    console.log(`Longitud (respaldo): ${lon}`);
 
    consultarClima(lat, lon, `${nombre} (ubicación de respaldo)`);
}
 
// 5. Clima con Fetch API (JavaScript asíncrono) ------------------------------
async function consultarClima(lat, lon, origen) {
    mostrarMensaje('Consultando el clima…', origen);
 
    if (OWM_API_KEY === '1733d52683b8641c4310fbfbec9a471c') {
        console.warn('Falta configurar OWM_API_KEY en js/geolocalizacion.js; no se consulta el clima.');
        mostrarMensaje('Configura tu API key de OpenWeatherMap para ver el clima.', origen);
        return;
    }
 
    const parametros = new URLSearchParams({
        lat: lat,
        lon: lon,
        units: 'metric',
        lang: 'es',
        appid: OWM_API_KEY
    });
 
    try {
        const respuesta = await fetch(`${OWM_URL}?${parametros}`);
 
        if (!respuesta.ok) {
            if (respuesta.status === 401) {
                console.error('Error 401: la clave API es inválida o todavía no está activada.');
            } else if (respuesta.status === 429) {
                console.error('Error 429: se superó el límite de consultas de la API.');
            } else {
                console.error(`Error HTTP ${respuesta.status} al consultar el clima.`);
            }
            mostrarMensaje('No se pudo obtener el clima en este momento.', origen);
            return;
        }
 
        const datos = await respuesta.json();
        console.log(`Clima obtenido (HTTP ${respuesta.status}):`, datos);
        pintarClima(datos, origen);
    } catch (error) {
        console.error('Error de red, CORS o contenido mixto al consultar el clima:', error);
        mostrarMensaje('No se pudo conectar con el servicio del clima.', origen);
    }
}
 
// 6. Mostrar resultados en la página (textContent: nunca se interpreta HTML) --
function pintarClima(datos, origen) {
    const clima = datos.weather && datos.weather[0] ? datos.weather[0] : {};
    const descripcion = clima.description || '';
    const icono = document.getElementById('clima-icono');
 
    document.getElementById('clima-ciudad').textContent = datos.name || 'Ubicación detectada';
    document.getElementById('clima-temp').textContent = `${Math.round(datos.main.temp)} °C`;
    document.getElementById('clima-descripcion').textContent =
        descripcion.charAt(0).toUpperCase() + descripcion.slice(1);
    document.getElementById('clima-humedad').textContent = `Humedad: ${datos.main.humidity}%`;
    document.getElementById('clima-origen').textContent = `Fuente de coordenadas: ${origen}`;
 
    if (/^[0-9]{2}[dn]$/.test(clima.icon || '')) {
        icono.src = `https://openweathermap.org/img/wn/${clima.icon}@2x.png`; // HTTPS: sin contenido mixto
        icono.alt = descripcion;
        icono.hidden = false;
    }
}
 
function mostrarMensaje(texto, origen) {
    document.getElementById('clima-ciudad').textContent = texto;
    document.getElementById('clima-temp').textContent = '';
    document.getElementById('clima-descripcion').textContent = '';
    document.getElementById('clima-humedad').textContent = '';
    document.getElementById('clima-origen').textContent = origen ? `Fuente de coordenadas: ${origen}` : '';
    document.getElementById('clima-icono').hidden = true;
}
