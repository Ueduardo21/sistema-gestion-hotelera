// ========================================
// INICIO.JS - Funcionalidades para la página principal
// Hostal Fioris
// ========================================

document.addEventListener('DOMContentLoaded', function() {
    initInicio();
    initChartInteractions();
    updateTimestamp();
});

// Función principal de inicialización
function initInicio() {
    console.log('Página de inicio Hostal Fioris cargada');
    animateStats();
    setupEventListeners();
}

// Configurar event listeners
function setupEventListeners() {
    // Búsqueda en tiempo real
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', searchTable);
    }
    
    // Botón de refrescar
    const refreshBtn = document.querySelector('.btn-refresh');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', refreshDashboard);
    }
    
    // Atajo de teclado Ctrl+F
    document.addEventListener('keydown', handleKeyboardShortcuts);
}

// Manejar atajos de teclado
function handleKeyboardShortcuts(e) {
    if (e.ctrlKey && e.key === 'f') {
        e.preventDefault();
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.focus();
            searchInput.select();
        }
    }
}

// Animar los valores de las estadísticas
function animateStats() {
    const statValues = document.querySelectorAll('.stat-value');
    
    statValues.forEach(stat => {
        const finalValue = parseInt(stat.innerText);
        if (!isNaN(finalValue) && finalValue > 0) {
            animateValue(stat, 0, finalValue, 1000);
        }
    });
}

// Función de animación para números
function animateValue(element, start, end, duration) {
    const range = end - start;
    const increment = range / (duration / 16);
    let current = start;
    
    const timer = setInterval(() => {
        current += increment;
        if (current >= end) {
            current = end;
            clearInterval(timer);
        }
        element.innerText = Math.round(current);
    }, 16);
}

// ========================================
// FUNCIÓN DE BÚSQUEDA EN TIEMPO REAL
// ========================================
function searchTable() {
    const input = document.getElementById('searchInput');
    if (!input) return;
    
    const filter = input.value.toLowerCase();
    const table = document.getElementById('occupiedTable');
    if (!table) return;
    
    const tbody = table.getElementsByTagName('tbody')[0];
    const rows = tbody.getElementsByTagName('tr');
    
    // Ocultar el mensaje de "No hay resultados" si existe
    removeNoResultsMessage(tbody);
    
    let visibleRows = 0;
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        
        // Si es la fila de "No hay habitaciones ocupadas", la ignoramos
        if (row.querySelector('.empty-table')) {
            continue;
        }
        
        let found = false;
        const cells = row.getElementsByTagName('td');
        
        // Buscar en todas las celdas excepto la primera (N°)
        for (let j = 1; j < cells.length; j++) {
            const cell = cells[j];
            if (cell) {
                const text = cell.textContent || cell.innerText;
                if (text.toLowerCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }
        
        // Mostrar u ocultar la fila
        row.style.display = found ? '' : 'none';
        if (found) visibleRows++;
    }
    
    // Si no hay resultados visibles, mostrar mensaje
    if (visibleRows === 0 && filter !== '') {
        showNoResultsMessage(tbody, filter);
    }
    
    // Actualizar contador de resultados
    updateSearchCounter(visibleRows, filter);
}

// Eliminar mensaje de "No hay resultados"
function removeNoResultsMessage(tbody) {
    const existingMessage = tbody.querySelector('.no-results-message');
    if (existingMessage) {
        existingMessage.remove();
    }
}

// Mostrar mensaje cuando no hay resultados
function showNoResultsMessage(tbody, filter) {
    const messageRow = document.createElement('tr');
    messageRow.className = 'no-results-message';
    messageRow.innerHTML = `
        <td colspan="5">
            <i class="fas fa-search"></i>
            <p>No se encontraron resultados para "${filter}"</p>
        </td>
    `;
    tbody.appendChild(messageRow);
}

// Actualizar contador de resultados
function updateSearchCounter(visibleRows, filter) {
    const searchBox = document.querySelector('.search-box');
    if (!searchBox) return;
    
    let counter = document.getElementById('searchCounter');
    
    if (filter !== '') {
        if (!counter) {
            counter = document.createElement('span');
            counter.id = 'searchCounter';
            counter.className = 'search-counter';
            searchBox.appendChild(counter);
        }
        counter.textContent = `${visibleRows} resultados`;
    } else {
        if (counter) {
            counter.remove();
        }
    }
}

// ========================================
// FUNCIÓN DE EXPORTACIÓN A CSV
// ========================================
function exportTableToCSV() {
    const table = document.getElementById('occupiedTable');
    if (!table) return;
    
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    // Verificar si hay datos para exportar
    const hasData = Array.from(rows).some(row => 
        !row.querySelector('.empty-table') && 
        !row.classList.contains('no-results-message')
    );
    
    if (!hasData) {
        showToast('No hay datos para exportar', 'info');
        return;
    }
    
    // Obtener headers
    const headers = [];
    const headerCells = rows[0].querySelectorAll('th');
    headerCells.forEach(cell => {
        headers.push(cell.innerText.trim());
    });
    csv.push(headers.join(','));
    
    // Obtener datos (solo filas visibles)
    for (let i = 1; i < rows.length; i++) {
        const row = rows[i];
        
        // Ignorar filas vacías o mensajes
        if (row.querySelector('.empty-table') || 
            row.classList.contains('no-results-message') ||
            row.style.display === 'none') {
            continue;
        }
        
        const rowData = [];
        const cells = row.querySelectorAll('td');
        
        cells.forEach(cell => {
            // Limpiar el texto de iconos y espacios extras
            let text = cell.innerText.trim();
            text = text.replace(/[^\x20-\x7E]/g, ''); // Eliminar caracteres especiales
            rowData.push('"' + text.replace(/"/g, '""') + '"');
        });
        
        csv.push(rowData.join(','));
    }
    
    // Crear y descargar archivo
    const csvContent = csv.join('\n');
    const blob = new Blob(["\uFEFF" + csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    
    // Generar nombre de archivo con fecha
    const date = new Date();
    const fileName = `habitaciones_ocupadas_${date.getFullYear()}-${(date.getMonth()+1).toString().padStart(2,'0')}-${date.getDate().toString().padStart(2,'0')}.csv`;
    
    a.href = url;
    a.download = fileName;
    a.click();
    
    window.URL.revokeObjectURL(url);
    
    // Mostrar notificación de éxito
    showToast(`Exportado ${csv.length - 1} registros correctamente`, 'success');
}

// ========================================
// FUNCIONES DE LA GRÁFICA
// ========================================
function initChartInteractions() {
    const bars = document.querySelectorAll('.bar');
    
    bars.forEach(bar => {
        bar.addEventListener('mouseenter', function(e) {
            const value = this.getAttribute('data-value');
            const month = this.getAttribute('data-month');
            showTooltip(e, `${month}: ${value}`);
        });
        
        bar.addEventListener('mouseleave', hideTooltip);
        
        bar.addEventListener('click', function() {
            const month = this.getAttribute('data-month');
            const value = this.getAttribute('data-value');
            showToast(`${month}: ${value}`, 'info');
        });
    });
}

// Mostrar tooltip
function showTooltip(event, message) {
    let tooltip = document.querySelector('.chart-tooltip');
    
    if (!tooltip) {
        tooltip = document.createElement('div');
        tooltip.className = 'chart-tooltip';
        document.body.appendChild(tooltip);
    }
    
    tooltip.style.left = (event.pageX + 10) + 'px';
    tooltip.style.top = (event.pageY - 30) + 'px';
    tooltip.style.display = 'block';
    tooltip.textContent = message;
}

// Ocultar tooltip
function hideTooltip() {
    const tooltip = document.querySelector('.chart-tooltip');
    if (tooltip) {
        tooltip.style.display = 'none';
    }
}

// ========================================
// FUNCIONES DE ACTUALIZACIÓN
// ========================================
function refreshDashboard() {
    showToast('Actualizando datos...', 'info');
    
    // Simular actualización
    setTimeout(() => {
        location.reload();
    }, 1000);
}

function updateTimestamp() {
    const header = document.querySelector('.section-header');
    if (!header) return;
    
    let timestamp = document.querySelector('.update-timestamp');
    
    if (!timestamp) {
        timestamp = document.createElement('div');
        timestamp.className = 'update-timestamp';
        header.appendChild(timestamp);
    }
    
    const now = new Date();
    timestamp.innerHTML = `<i class="fas fa-clock"></i> Actualizado: ${now.toLocaleTimeString('es-ES')}`;
}

// ========================================
// FUNCIÓN DE NOTIFICACIONES
// ========================================
function showToast(message, type = 'success') {
    // Verificar si existe la función global en main.js
    if (typeof window.showToast === 'function') {
        window.showToast(message, type);
        return;
    }
    
    // Función propia si no existe
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 
                         type === 'error' ? 'fa-exclamation-circle' : 
                         'fa-info-circle'}"></i>
        <span>${message}</span>
    `;
    
    Object.assign(toast.style, {
        position: 'fixed',
        top: '20px',
        right: '20px',
        background: type === 'success' ? '#27ae60' : 
                    type === 'error' ? '#e74c3c' : 
                    '#3498db',
        color: 'white',
        padding: '15px 25px',
        borderRadius: '8px',
        boxShadow: '0 4px 12px rgba(0,0,0,0.15)',
        zIndex: '9999',
        display: 'flex',
        alignItems: 'center',
        gap: '10px',
        animation: 'slideIn 0.3s ease',
        fontSize: '14px'
    });
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Agregar animaciones CSS si no existen
if (!document.querySelector('#toast-styles')) {
    const style = document.createElement('style');
    style.id = 'toast-styles';
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
}