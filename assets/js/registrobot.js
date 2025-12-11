document.addEventListener('DOMContentLoaded', function () {
    // --- 1. Inicialización de la Tabla con DataTables ---
    const logsTable = new DataTable('#logs-table', {
        ajax: {
            url: '../ajax.php',
            type: 'POST',
            data: function (d) {
                d.action = 'get_builderbot_logs';
                // Añadimos el filtro activo al enviar la petición
                d.status_filter = document.querySelector('.filter-btn.active')?.dataset.status || 'all';
            }
        },
        columns: [
            {
                data: 'created_at',
                render: function (data) {
                    // Formatear la fecha para que sea legible
                    const date = new Date(data);
                    return date.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' }) + ' ' +
                           date.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
                }
            },
            { data: 'client_name' },
            { data: 'client_phone' },
            { data: 'sale_id' },
            {
                data: 'status',
                render: function (data) {
                    // Renderizar badges de Bootstrap según el estado
                    if (data === 'success') {
                        return '<span class="badge bg-success">Exitoso</span>';
                    }
                    return '<span class="badge bg-danger">Error</span>';
                }
            },
            { data: 'api_response' },
            {
                data: null, // Columna de acciones no viene de la BD
                orderable: false,
                searchable: false,
                render: function (data, type, row) {
                    // Mostrar el botón de reenviar SOLO si el estado es 'error'
                    if (row.status === 'error') {
                        return `<button class="btn btn-sm btn-primary resend-btn" title="Reenviar Notificación" data-sale-id="${row.sale_id}">
                                    <i class="fa-solid fa-paper-plane"></i>
                                </button>`;
                    }
                    return ''; // No mostrar nada si el estado es 'success'
                }
            }
        ],
        responsive: true, // Activar la responsividad
        language: { // Traducción al español
            url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
        },
        order: [[0, 'desc']] // Ordenar por la primera columna (fecha) de forma descendente
    });

    // --- 2. Lógica para los Botones de Filtro ---
    document.querySelectorAll('.filter-btn').forEach(button => {
        button.addEventListener('click', function () {
            // Cambiar la clase 'active' al botón presionado
            document.querySelector('.filter-btn.active').classList.remove('active');
            this.classList.add('active');
            // Recargar los datos de la tabla (esto disparará una nueva llamada AJAX)
            logsTable.ajax.reload();
        });
    });

    // --- 3. Lógica para el Botón de Reenviar (usando delegación de eventos) ---
    document.querySelector('#logs-table tbody').addEventListener('click', function (event) {
        const resendButton = event.target.closest('.resend-btn');
        if (resendButton) {
            const saleId = resendButton.dataset.saleId;

            // Usar SweetAlert2 para la confirmación
            Swal.fire({
                title: '¿Estás seguro?',
                text: `Se intentará reenviar la notificación para la venta #${saleId}.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, ¡reenviar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // El usuario confirmó, procedemos con la llamada AJAX
                    fetch('../ajax.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=resend_notification&sale_id=${saleId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire('¡Éxito!', data.message, 'success');
                            // Recargamos la tabla para que se vea el nuevo log del reenvío
                            logsTable.ajax.reload();
                        } else {
                            Swal.fire('Error', data.message, 'error');
                        }
                    })
                    .catch(() => {
                        Swal.fire('Error de Conexión', 'No se pudo comunicar con el servidor.', 'error');
                    });
                }
            });
        }
    });
});