// Actualiza el panel de asistencia sin recargar la página.
(() => {
    'use strict';

    const fecha = document.body.dataset.fecha;
    const tbody = document.getElementById('tabla-asistencia');
    const estado = document.getElementById('estado-actualizacion');
    const btnImprimir = document.getElementById('btn-imprimir');

    if (!tbody || !fecha) {
        return;
    }

    const resumen = {
        ingresos: document.getElementById('total-ingresos'),
        puntuales: document.getElementById('total-puntuales'),
        tardanzas: document.getElementById('total-tardanzas'),
        minutos: document.getElementById('total-minutos'),
    };

    const INTERVALO_MS = 30000;

    function crearCelda(texto, clase) {
        const celda = document.createElement('td');
        if (clase) {
            celda.className = clase;
        }
        celda.textContent = texto ?? '';
        return celda;
    }

    function crearFila(registro) {
        const tardanza = Number(registro.minutos_tardanza) || 0;
        const fila = document.createElement('tr');

        fila.appendChild(crearCelda(registro.trabajador, 'trabajador'));
        fila.appendChild(crearCelda(registro.dni));
        fila.appendChild(crearCelda(registro.area || 'Sin área'));
        fila.appendChild(crearCelda((registro.hora_entrada || '').slice(0, 5), 'hora'));
        fila.appendChild(crearCelda((registro.hora_oficial || '').slice(0, 5), 'hora'));

        const celdaTardanza = document.createElement('td');
        const insignia = document.createElement('span');
        insignia.className = `insignia ${tardanza > 0 ? 'insignia--alerta' : 'insignia--ok'}`;
        insignia.textContent = tardanza > 0 ? `${tardanza} min` : 'A tiempo';
        celdaTardanza.appendChild(insignia);
        fila.appendChild(celdaTardanza);

        fila.appendChild(crearCelda(registro.puerta));

        return fila;
    }

    function pintarTabla(registros) {
        tbody.textContent = '';

        if (registros.length === 0) {
            const fila = document.createElement('tr');
            const celda = document.createElement('td');
            celda.colSpan = 7;
            celda.className = 'vacio';
            celda.textContent = 'No hay ingresos registrados para esta fecha.';
            fila.appendChild(celda);
            tbody.appendChild(fila);
            return;
        }

        registros.forEach((registro) => tbody.appendChild(crearFila(registro)));
    }

    function pintarResumen(registros) {
        let puntuales = 0;
        let tardanzas = 0;
        let minutos = 0;

        registros.forEach((registro) => {
            const tardanza = Number(registro.minutos_tardanza) || 0;
            if (tardanza > 0) {
                tardanzas += 1;
                minutos += tardanza;
            } else {
                puntuales += 1;
            }
        });

        if (resumen.ingresos) resumen.ingresos.textContent = registros.length;
        if (resumen.puntuales) resumen.puntuales.textContent = puntuales;
        if (resumen.tardanzas) resumen.tardanzas.textContent = tardanzas;
        if (resumen.minutos) resumen.minutos.textContent = minutos;
    }

    async function actualizar() {
        if (estado) {
            estado.textContent = 'Actualizando…';
            estado.classList.remove('estado--error');
        }

        try {
            const respuesta = await fetch(
                `api/registros.php?fecha=${encodeURIComponent(fecha)}`,
                { headers: { Accept: 'application/json' } }
            );

            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status}`);
            }

            const datos = await respuesta.json();
            if (!datos.ok) {
                throw new Error(datos.error || 'Error desconocido');
            }

            pintarTabla(datos.datos || []);
            pintarResumen(datos.datos || []);

            if (estado) {
                const hora = new Date().toLocaleTimeString('es-PE', {
                    hour12: false,
                    timeZone: 'America/Lima',
                });
                estado.textContent = `Actualizado a las ${hora}`;
            }
        } catch (error) {
            console.error('No se pudo actualizar el panel:', error);
            if (estado) {
                estado.textContent = 'Sin conexión con el servidor';
                estado.classList.add('estado--error');
            }
        }
    }

    if (btnImprimir) {
        btnImprimir.addEventListener('click', () => window.print());
    }

    // Al volver a la pestaña, refresca de inmediato.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            actualizar();
        }
    });

    window.setTimeout(actualizar, 1000);
    window.setInterval(actualizar, INTERVALO_MS);
})();
