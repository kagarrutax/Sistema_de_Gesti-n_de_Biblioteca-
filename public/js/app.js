// Inicialización cuando el DOM está listo
document.addEventListener('DOMContentLoaded', function() {
    // Auto-ocultar alertas después de 5 segundos
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Confirmar eliminaciones
    const deleteButtons = document.querySelectorAll('[data-confirm-delete]');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirmDelete || '¿Está seguro de eliminar este elemento?')) {
                e.preventDefault();
            }
        });
    });

    // Validación de formularios
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Búsqueda en tiempo real en tablas
    const searchInputs = document.querySelectorAll('[data-table-search]');
    searchInputs.forEach(input => {
        input.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const tableId = this.dataset.tableSearch;
            const table = document.getElementById(tableId);

            if (table) {
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            }
        });
    });

    // Tooltips de Bootstrap
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Contador de caracteres
    const textareas = document.querySelectorAll('textarea[maxlength]');
    textareas.forEach(textarea => {
        const maxLength = textarea.getAttribute('maxlength');
        const counter = document.createElement('small');
        counter.className = 'text-muted float-end';
        textarea.parentNode.insertBefore(counter, textarea.nextSibling);

        const updateCounter = () => {
            const remaining = maxLength - textarea.value.length;
            counter.textContent = `${remaining} caracteres restantes`;
        };

        textarea.addEventListener('input', updateCounter);
        updateCounter();
    });

    // Formatear fechas en español
    const dateElements = document.querySelectorAll('[data-format-date]');
    dateElements.forEach(element => {
        const date = new Date(element.textContent);
        if (!isNaN(date)) {
            element.textContent = date.toLocaleDateString('es-ES', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        }
    });

    // Añadir animaciones a las tarjetas estadísticas
    const statsCards = document.querySelectorAll('.stats-card');
    statsCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 0.5rem 1rem rgba(0, 0, 0, 0.15)';
        });

        card.addEventListener('mouseleave', function() {
            this.style.transform = '';
            this.style.boxShadow = '';
        });
    });
});

// Función global para confirmar eliminaciones
function confirmarEliminacion(id, tipo, nombre) {
    const mensaje = nombre
        ? `¿Está seguro de que desea eliminar ${tipo} "${nombre}"?\n\nEsta acción no se puede deshacer.`
        : `¿Está seguro de que desea eliminar este ${tipo}?\n\nEsta acción no se puede deshacer.`;

    return confirm(mensaje);
}

// Función para registrar devolución
function registrarDevolucion(id, libro) {
    if (confirm(`¿Desea registrar la devolución del libro "${libro}"?`)) {
        window.location.href = `?accion=devolver_libro&id=${id}`;
    }
}

// Función para filtrar tabla
function filtrarTabla(input, tablaId) {
    const filtro = input.value.toUpperCase();
    const tabla = document.getElementById(tablaId);
    const tr = tabla.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) {
        let mostrar = false;
        const td = tr[i].getElementsByTagName('td');

        for (let j = 0; j < td.length; j++) {
            if (td[j]) {
                const txtValue = td[j].textContent || td[j].innerText;
                if (txtValue.toUpperCase().indexOf(filtro) > -1) {
                    mostrar = true;
                    break;
                }
            }
        }

        tr[i].style.display = mostrar ? '' : 'none';
    }
}

// Función para validar ISBN
function validarISBN(isbn) {
    isbn = isbn.replace(/[^0-9X]/gi, '');

    if (isbn.length === 10) {
        let sum = 0;
        for (let i = 0; i < 9; i++) {
            sum += parseInt(isbn[i]) * (10 - i);
        }
        const checksum = isbn[9] === 'X' ? 10 : parseInt(isbn[9]);
        return (sum + checksum) % 11 === 0;
    } else if (isbn.length === 13) {
        let sum = 0;
        for (let i = 0; i < 12; i++) {
            sum += parseInt(isbn[i]) * (i % 2 === 0 ? 1 : 3);
        }
        const checksum = (10 - (sum % 10)) % 10;
        return checksum === parseInt(isbn[12]);
    }

    return false;
}

// Función para validar email
function validarEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Función para validar teléfono
function validarTelefono(telefono) {
    const re = /^[0-9]{7,15}$/;
    return re.test(telefono.replace(/[\s\-\(\)]/g, ''));
}

// Función para formatear fecha
function formatearFecha(fecha) {
    const d = new Date(fecha);
    const dia = String(d.getDate()).padStart(2, '0');
    const mes = String(d.getMonth() + 1).padStart(2, '0');
    const anio = d.getFullYear();
    return `${dia}/${mes}/${anio}`;
}

// Función para calcular días entre fechas
function diasEntreFechas(fecha1, fecha2) {
    const d1 = new Date(fecha1);
    const d2 = new Date(fecha2);
    const diferencia = Math.abs(d2 - d1);
    return Math.ceil(diferencia / (1000 * 60 * 60 * 24));
}

// Función para imprimir
function imprimirTabla() {
    window.print();
}

// Función para exportar a CSV (básico)
function exportarCSV(tablaId, nombreArchivo) {
    const tabla = document.getElementById(tablaId);
    let csv = [];
    const filas = tabla.querySelectorAll('tr');

    filas.forEach(fila => {
        const cols = fila.querySelectorAll('td, th');
        const datos = Array.from(cols).map(col => {
            return '"' + col.textContent.replace(/"/g, '""') + '"';
        });
        csv.push(datos.join(','));
    });

    const csvString = csv.join('\n');
    const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');

    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', nombreArchivo || 'datos.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

// Mostrar notificación temporal
function mostrarNotificacion(mensaje, tipo = 'info') {
    const tiposClase = {
        'success': 'alert-success',
        'error': 'alert-danger',
        'warning': 'alert-warning',
        'info': 'alert-info'
    };

    const alerta = document.createElement('div');
    alerta.className = `alert ${tiposClase[tipo]} alert-dismissible fade show position-fixed top-0 end-0 m-3`;
    alerta.style.zIndex = '9999';
    alerta.innerHTML = `
        ${mensaje}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    document.body.appendChild(alerta);

    setTimeout(() => {
        const bsAlert = new bootstrap.Alert(alerta);
        bsAlert.close();
    }, 5000);
}

// Log para debugging (solo en desarrollo)
const DEBUG = false;
function log(...args) {
    if (DEBUG) {
        console.log('[Biblioteca App]', ...args);
    }
}

// Prevenir doble envío de formularios
const formsPrevented = new WeakMap();
document.addEventListener('submit', function(e) {
    const form = e.target;
    if (formsPrevented.get(form)) {
        e.preventDefault();
        return false;
    }
    formsPrevented.set(form, true);
    setTimeout(() => formsPrevented.delete(form), 3000);
});

log('Aplicación inicializada correctamente');
