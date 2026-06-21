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
