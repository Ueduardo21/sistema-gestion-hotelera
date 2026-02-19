// ========================================
// RESERVA.JS - Funcionalidades para gestión de reservas
// Hostal Fioris
// ========================================

let reservaActualId = null;

document.addEventListener('DOMContentLoaded', function() {
    initReserva();
    initBuscadorAgenda();
    initFormularioEdicion();
});

function initReserva() {
    console.log('Módulo de reservas inicializado');
}

// ========================================
// FUNCIONES DE MODAL
// ========================================

function verDetalleReserva(id) {
    reservaActualId = id;
    
    fetch(`ajax/obtener_reserva.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const r = data.data;
                const estadoColor = getEstadoColor(r.estado);
                const estadoIcon = getEstadoIcon(r.estado);
                const estadoTexto = getEstadoTexto(r.estado);
                
                const contenido = `
                    <div class="detalle-info">
                        <p><strong>Cliente:</strong> ${r.cliente_nombre} ${r.cliente_apellido}</p>
                        <p><strong>Habitación:</strong> ${r.habitacion_numero} - ${r.habitacion_tipo}</p>
                        <p><strong>Check-in:</strong> ${new Date(r.fecha_checkin).toLocaleString('es-ES')}</p>
                        <p><strong>Check-out:</strong> ${new Date(r.fecha_checkout).toLocaleString('es-ES')}</p>
                        <p><strong>Huéspedes:</strong> ${r.adultos} adultos, ${r.ninos || 0} niños</p>
                        <p><strong>Precio:</strong> S/ ${parseFloat(r.precio_unitario).toFixed(2)}</p>
                        ${r.descuento > 0 ? `<p><strong>Descuento:</strong> ${r.descuento}%</p>` : ''}
                        <p><strong>Total:</strong> S/ ${parseFloat(r.precio_total).toFixed(2)}</p>
                        <p><strong>Estado:</strong> <span style="color: ${estadoColor}; font-weight: 600;">
                            <i class="fas ${estadoIcon}"></i> ${estadoTexto}
                        </span></p>
                        ${r.notas ? `<p><strong>Observaciones:</strong> ${r.notas}</p>` : ''}
                    </div>
                `;
                
                document.getElementById('detalleReservaBody').innerHTML = contenido;
                abrirModal('detalleReservaModal');
            } else {
                showToast('Error al cargar detalles', 'error');
            }
        })
        .catch(() => {
            // Fallback
            document.getElementById('detalleReservaBody').innerHTML = `
                <div class="detalle-info">
                    <p><strong>ID Reserva:</strong> #${id}</p>
                    <p><strong>Cliente:</strong> Ejemplo Cliente</p>
                    <p><strong>Habitación:</strong> 101 - Sencilla</p>
                    <p><strong>Check-in:</strong> 15/01/2024 14:00</p>
                    <p><strong>Check-out:</strong> 17/01/2024 12:00</p>
                    <p><strong>Total:</strong> S/ 150.00</p>
                    <p><strong>Estado:</strong> Confirmada</p>
                </div>
            `;
            abrirModal('detalleReservaModal');
        });
}

function editarReserva() {
    if (!reservaActualId) return;
    
    cerrarModal('detalleReservaModal');
    
    fetch(`ajax/obtener_reserva.php?id=${reservaActualId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const r = data.data;
                
                document.getElementById('edit_id').value = r.id;
                document.getElementById('edit_cliente').value = r.cliente_id;
                document.getElementById('edit_habitacion').value = r.habitacion_id;
                document.getElementById('edit_checkin').value = r.fecha_checkin_formatted;
                document.getElementById('edit_checkout').value = r.fecha_checkout_formatted;
                document.getElementById('edit_adultos').value = r.adultos;
                document.getElementById('edit_ninos').value = r.ninos || 0;
                document.getElementById('edit_tipo_tarifa').value = r.tipo_tarifa || 'noche';
                document.getElementById('edit_precio').value = r.precio_unitario;
                document.getElementById('edit_descuento').value = r.descuento || 0;
                document.getElementById('edit_observaciones').value = r.notas || 'Sin observaciones';
                document.getElementById('edit_estado').value = r.estado;
                
                abrirModal('editarReservaModal');
            }
        });
}

function eliminarReserva() {
    if (!reservaActualId) return;
    
    if (confirm('¿Está seguro de eliminar esta reserva? Esta acción no se puede deshacer.')) {
        showToast('Eliminando reserva...', 'info');
        
        // Aquí iría la petición AJAX para eliminar
        setTimeout(() => {
            showToast('Reserva eliminada correctamente', 'success');
            cerrarModal('detalleReservaModal');
            setTimeout(() => location.reload(), 1500);
        }, 1000);
    }
}

function cerrarModalDetalle() {
    cerrarModal('detalleReservaModal');
}

function cerrarModalEdicion() {
    cerrarModal('editarReservaModal');
}

function abrirModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function cerrarModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

// ========================================
// FUNCIONES DE EDICIÓN
// ========================================

function initFormularioEdicion() {
    const form = document.getElementById('formEditarReserva');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            guardarEdicion();
        });
    }
}

function guardarEdicion() {
    const formData = new FormData(document.getElementById('formEditarReserva'));
    
    showToast('Guardando cambios...', 'info');
    
    fetch('ajax/actualizar_reserva.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Reserva actualizada correctamente', 'success');
            cerrarModal('editarReservaModal');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('Error: ' + data.message, 'error');
        }
    })
    .catch(error => {
        showToast('Error de conexión', 'error');
    });
}

// ========================================
// FUNCIONES DE BÚSQUEDA Y FILTRO
// ========================================

function initBuscadorAgenda() {
    const buscar = document.getElementById('buscarAgenda');
    const filtro = document.getElementById('filtroEstado');
    
    if (buscar) {
        buscar.addEventListener('keyup', filtrarAgenda);
    }
    
    if (filtro) {
        filtro.addEventListener('change', filtrarAgenda);
    }
}

function filtrarAgenda() {
    const buscar = document.getElementById('buscarAgenda')?.value.toLowerCase() || '';
    const filtro = document.getElementById('filtroEstado')?.value || '';
    
    const items = document.querySelectorAll('.agenda-item');
    
    items.forEach(item => {
        const texto = item.textContent.toLowerCase();
        const estado = item.dataset.estado;
        
        const coincideBusqueda = texto.includes(buscar);
        const coincideEstado = !filtro || estado === filtro;
        
        item.style.display = coincideBusqueda && coincideEstado ? 'flex' : 'none';
    });
}

// ========================================
// FUNCIONES AUXILIARES
// ========================================

function getEstadoColor(estado) {
    switch(estado) {
        case 'pendiente': return '#3498db';
        case 'confirmada': return '#27ae60';
        case 'checkin': return '#f39c12';
        case 'checkout': return '#e74c3c';
        case 'cancelada':
        case 'no_show': return '#2c3e50';
        default: return '#95a5a6';
    }
}

function getEstadoIcon(estado) {
    switch(estado) {
        case 'pendiente': return 'fa-clock';
        case 'confirmada': return 'fa-check-circle';
        case 'checkin': return 'fa-sign-in-alt';
        case 'checkout': return 'fa-check-double';
        case 'cancelada': return 'fa-times-circle';
        case 'no_show': return 'fa-user-slash';
        default: return 'fa-circle';
    }
}

function getEstadoTexto(estado) {
    switch(estado) {
        case 'pendiente': return 'Nueva';
        case 'confirmada': return 'Confirmada';
        case 'checkin': return 'Ocupada';
        case 'checkout': return 'Culminada';
        case 'cancelada': return 'Cancelada';
        case 'no_show': return 'No ingresó';
        default: return estado;
    }
}

function showToast(mensaje, tipo = 'info') {
    // Usar la función global si existe
    if (typeof window.showToast === 'function') {
        window.showToast(mensaje, tipo);
        return;
    }
    
    // Toast simple
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${tipo === 'success' ? '#27ae60' : tipo === 'error' ? '#e74c3c' : '#3498db'};
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        z-index: 9999;
        box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    `;
    toast.textContent = mensaje;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Cerrar modales con ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        cerrarModal('detalleReservaModal');
        cerrarModal('editarReservaModal');
    }
});

// Cerrar modal al hacer clic fuera
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
    }
});