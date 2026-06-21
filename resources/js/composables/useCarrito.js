import { reactive, computed } from 'vue';

/*
 * Carrito de compra (armado de pedido, CU3). Persistido en localStorage.
 * Cada ítem: { producto_id, nombre, precio, cantidad, observacion }.
 */

const CLAVE = 'tc_carrito';

function cargar() {
    try {
        return JSON.parse(localStorage.getItem(CLAVE)) || [];
    } catch {
        return [];
    }
}

const estado = reactive({ items: cargar() });

function persistir() {
    localStorage.setItem(CLAVE, JSON.stringify(estado.items));
}

export function useCarrito() {
    return {
        items: computed(() => estado.items),
        cantidadTotal: computed(() => estado.items.reduce((s, i) => s + i.cantidad, 0)),
        subtotal: computed(() => estado.items.reduce((s, i) => s + i.precio * i.cantidad, 0)),

        /** Cantidad actual de un producto en el carrito (0 si no está). */
        cantidadDe(productoId) {
            return estado.items.find((i) => i.producto_id === productoId)?.cantidad ?? 0;
        },

        agregar(producto, cantidad = 1) {
            const existe = estado.items.find((i) => i.producto_id === producto.id);
            if (existe) {
                existe.cantidad += cantidad;
            } else {
                estado.items.push({
                    producto_id: producto.id,
                    nombre: producto.nombre,
                    precio: Number(producto.precio),
                    cantidad,
                    observacion: '',
                });
            }
            persistir();
        },

        cambiarCantidad(productoId, cantidad) {
            const item = estado.items.find((i) => i.producto_id === productoId);
            if (!item) return;
            item.cantidad = Math.max(1, cantidad);
            persistir();
        },

        quitar(productoId) {
            estado.items = estado.items.filter((i) => i.producto_id !== productoId);
            persistir();
        },

        vaciar() {
            estado.items = [];
            persistir();
        },

        /** Convierte el carrito al payload de items que espera la API. */
        aPayload() {
            return estado.items.map((i) => ({
                producto_id: i.producto_id,
                cantidad: i.cantidad,
                observacion: i.observacion || null,
            }));
        },
    };
}
