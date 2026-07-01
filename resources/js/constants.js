// Espejo de App\Models\Rol (mantener sincronizado con el backend).
export const Rol = {
    PROPIETARIO: 1,
    VENDEDOR: 2,
    CLIENTE: 3,
    COCINERO: 4,
    REPARTIDOR: 5,
};

export const ESTADO_PEDIDO = ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado'];
export const ESTADO_DELIVERY = ['pendiente', 'asignado', 'en_camino', 'entregado', 'fallido', 'cancelado'];

export function precioBs(n) {
    return `Bs ${Number(n || 0).toFixed(2)}`;
}

// El backend trabaja y serializa SIEMPRE en UTC ('timezone' => 'UTC' en config/app.php),
// sin marcador de zona ("2026-07-01 18:00:00"). Aquí se parsea como UTC y se muestra en
// hora de Bolivia. Las cadenas solo-fecha ("2026-07-01") se reformatean sin convertir:
// no tienen hora que desplazar y parsearlas como Date correría el día.
const ZONA_HORARIA = 'America/La_Paz';

export function fechaLocal(valor) {
    if (!valor) return '';
    const s = String(valor).trim();
    const soloFecha = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
    if (soloFecha) return `${soloFecha[3]}/${soloFecha[2]}/${soloFecha[1]}`;
    let iso = s.replace(' ', 'T');
    if (!/(?:Z|[+-]\d{2}:?\d{2})$/i.test(iso)) iso += 'Z';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return s;
    return d.toLocaleString('es-BO', {
        timeZone: ZONA_HORARIA,
        day: '2-digit', month: '2-digit', year: 'numeric',
        hour: '2-digit', minute: '2-digit', hour12: false,
    });
}
