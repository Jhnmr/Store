/**
 * Módulo de Carrito de Compras
 * Gestiona todas las operaciones del carrito de compras
 */

const Carrito = {
    baseUrl: window.location.origin + '/Tienda/',

    /**
     * Inicializar el módulo
     */
    init() {
        this.actualizarContador();
        this.bindEvents();
    },

    /**
     * Vincular eventos
     */
    bindEvents() {
        // Botones "Agregar al carrito"
        document.querySelectorAll('.btn-agregar-carrito').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const idProducto = btn.dataset.id;
                const cantidad = document.querySelector(`#cantidad-${idProducto}`)?.value || 1;
                this.agregar(idProducto, cantidad);
            });
        });

        // Botones de incrementar/decrementar cantidad
        document.querySelectorAll('.btn-incrementar').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const input = btn.parentElement.querySelector('input');
                input.value = parseInt(input.value) + 1;
                this.actualizarCantidad(btn.dataset.id, input.value);
            });
        });

        document.querySelectorAll('.btn-decrementar').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const input = btn.parentElement.querySelector('input');
                if (parseInt(input.value) > 1) {
                    input.value = parseInt(input.value) - 1;
                    this.actualizarCantidad(btn.dataset.id, input.value);
                }
            });
        });

        // Inputs de cantidad (actualizar al cambiar)
        document.querySelectorAll('.cantidad-carrito').forEach(input => {
            input.addEventListener('change', (e) => {
                const cantidad = parseInt(e.target.value);
                if (cantidad > 0) {
                    this.actualizarCantidad(input.dataset.id, cantidad);
                } else {
                    e.target.value = 1;
                }
            });
        });

        // Botones de eliminar
        document.querySelectorAll('.btn-eliminar-carrito').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                if (confirm('¿Está seguro de eliminar este producto?')) {
                    this.eliminar(btn.dataset.id);
                }
            });
        });

        // Botón vaciar carrito
        const btnVaciar = document.querySelector('#btn-vaciar-carrito');
        if (btnVaciar) {
            btnVaciar.addEventListener('click', (e) => {
                e.preventDefault();
                if (confirm('¿Está seguro de vaciar todo el carrito?')) {
                    this.vaciar();
                }
            });
        }
    },

    /**
     * Agregar producto al carrito
     */
    async agregar(idProducto, cantidad = 1) {
        try {
            const formData = new FormData();
            formData.append('id_producto', idProducto);
            formData.append('cantidad', cantidad);

            const response = await fetch(this.baseUrl + 'carrito/agregar', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.type === 'success') {
                this.mostrarMensaje('success', data.msg);
                this.actualizarContador(data.total_items);

                // Animación del botón
                const btn = document.querySelector(`[data-id="${idProducto}"]`);
                if (btn) {
                    btn.classList.add('btn-success');
                    btn.innerHTML = '<i class="fas fa-check"></i> Agregado';
                    setTimeout(() => {
                        btn.classList.remove('btn-success');
                        btn.innerHTML = '<i class="fas fa-cart-plus"></i> Agregar al carrito';
                    }, 2000);
                }
            } else {
                this.mostrarMensaje('error', data.msg);
            }
        } catch (error) {
            console.error('Error:', error);
            this.mostrarMensaje('error', 'Error al agregar producto');
        }
    },

    /**
     * Actualizar cantidad de un producto
     */
    async actualizarCantidad(idCarrito, cantidad) {
        try {
            const formData = new FormData();
            formData.append('id_carrito', idCarrito);
            formData.append('cantidad', cantidad);

            const response = await fetch(this.baseUrl + 'carrito/actualizar', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.type === 'success') {
                // Actualizar totales en la interfaz
                const totalElement = document.querySelector('#total-carrito');
                if (totalElement) {
                    totalElement.textContent = '$' + data.total;
                }
                this.actualizarContador(data.total_items);
                this.mostrarMensaje('success', data.msg);
            } else {
                this.mostrarMensaje('error', data.msg);
            }
        } catch (error) {
            console.error('Error:', error);
            this.mostrarMensaje('error', 'Error al actualizar cantidad');
        }
    },

    /**
     * Eliminar producto del carrito
     */
    async eliminar(idCarrito) {
        try {
            const formData = new FormData();
            formData.append('id_carrito', idCarrito);

            const response = await fetch(this.baseUrl + 'carrito/eliminar', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.type === 'success') {
                // Remover elemento del DOM
                const row = document.querySelector(`tr[data-id="${idCarrito}"]`);
                if (row) {
                    row.remove();
                }

                // Actualizar totales
                const totalElement = document.querySelector('#total-carrito');
                if (totalElement) {
                    totalElement.textContent = '$' + data.total;
                }

                this.actualizarContador(data.total_items);
                this.mostrarMensaje('success', data.msg);

                // Si no hay más productos, mostrar mensaje
                if (data.total_items === 0) {
                    const tbody = document.querySelector('#carrito-tbody');
                    if (tbody) {
                        tbody.innerHTML = '<tr><td colspan="5" class="text-center">El carrito está vacío</td></tr>';
                    }
                }
            } else {
                this.mostrarMensaje('error', data.msg);
            }
        } catch (error) {
            console.error('Error:', error);
            this.mostrarMensaje('error', 'Error al eliminar producto');
        }
    },

    /**
     * Vaciar carrito completo
     */
    async vaciar() {
        try {
            const response = await fetch(this.baseUrl + 'carrito/vaciar', {
                method: 'POST'
            });

            const data = await response.json();

            if (data.type === 'success') {
                // Limpiar tabla
                const tbody = document.querySelector('#carrito-tbody');
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center">El carrito está vacío</td></tr>';
                }

                // Actualizar totales
                const totalElement = document.querySelector('#total-carrito');
                if (totalElement) {
                    totalElement.textContent = '$0.00';
                }

                this.actualizarContador(0);
                this.mostrarMensaje('success', data.msg);
            } else {
                this.mostrarMensaje('error', data.msg);
            }
        } catch (error) {
            console.error('Error:', error);
            this.mostrarMensaje('error', 'Error al vaciar carrito');
        }
    },

    /**
     * Actualizar contador de items en el header
     */
    async actualizarContador(total = null) {
        try {
            if (total === null) {
                const response = await fetch(this.baseUrl + 'carrito/contador');
                const data = await response.json();
                total = data.total_items;
            }

            const badges = document.querySelectorAll('.carrito-contador');
            badges.forEach(badge => {
                badge.textContent = total;
                if (total > 0) {
                    badge.classList.remove('d-none');
                } else {
                    badge.classList.add('d-none');
                }
            });
        } catch (error) {
            console.error('Error al actualizar contador:', error);
        }
    },

    /**
     * Obtener carrito completo
     */
    async obtener() {
        try {
            const response = await fetch(this.baseUrl + 'carrito/obtener');
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error:', error);
            return { items: [], total: 0, total_items: 0 };
        }
    },

    /**
     * Mostrar mensaje de alerta
     */
    mostrarMensaje(tipo, mensaje) {
        // Si existe SweetAlert2
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: tipo === 'success' ? 'success' : 'error',
                title: tipo === 'success' ? 'Éxito' : 'Error',
                text: mensaje,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        } else {
            // Fallback: alert nativo
            alert(mensaje);
        }
    }
};

// Auto-inicializar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => Carrito.init());
} else {
    Carrito.init();
}

// Exportar para uso global
window.Carrito = Carrito;
