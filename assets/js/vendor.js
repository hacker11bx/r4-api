// File: assets/js/vendor.js (VERSIÓN COMPLETA, CORREGIDA Y MEJORADA)

/**
 * Este archivo controla toda la interactividad del panel de Vendedores.
 * Utiliza un enrutador simple basado en el nombre del archivo PHP para
 * ejecutar solo el código necesario en cada página.
 */
document.addEventListener('DOMContentLoaded', () => {

    // --- SECCIÓN DE UTILIDADES (Funciones compartidas en varias páginas) ---

    // <-- MEJORA PROACTIVA: Se añade una función para mostrar notificaciones elegantes.
    /**
     * Muestra una notificación Toast en la parte superior de la pantalla.
     * @param {string} message - El mensaje a mostrar.
     * @param {string} title - El título de la notificación.
     * @param {string} type - El tipo de notificación ('success', 'error', 'info').
     */
    const showToast = (message, title = 'Notificación', type = 'info') => {
        // Se crea el elemento Toast dinámicamente para que funcione en cualquier página.
        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
            document.body.appendChild(toastContainer);
        }

        const toastId = 'toast-' + Math.random().toString(36).substr(2, 9);
        const toastHTML = `
            <div id="${toastId}" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <strong class="me-auto text-${type}">${title}</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            </div>
        `;
        toastContainer.insertAdjacentHTML('beforeend', toastHTML);
        
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement);
        toast.show();
        // Limpia el elemento del DOM después de que se oculte para no acumularlos.
        toastElement.addEventListener('hidden.bs.toast', () => toastElement.remove());
    };


    // --- ENRUTADOR DE PÁGINAS ---
    // Detecta el nombre del archivo actual (ej. "dashboard.php") para cargar la lógica correcta.
    const page = window.location.pathname.split('/').pop();

    
    // --- LÓGICA PARA EL LOGIN (index.php) ---
    if (page === 'index.php' || page === '') {
        const loginForm = document.getElementById('vendor-login-form');
        const errorMessageDiv = document.getElementById('error-message');

        if (loginForm) {
            loginForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(loginForm);
                const submitButton = loginForm.querySelector('button[type="submit"]');

                // Deshabilita el botón para evitar envíos múltiples.
                submitButton.disabled = true;
                submitButton.textContent = 'Verificando...';
                errorMessageDiv.classList.add('d-none');

                try {
                    // Envía los datos al manejador de autenticación.
                    const response = await fetch('auth_handler.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        // Si el login es exitoso, redirige al dashboard.
                        window.location.href = 'dashboard.php';
                    } else {
                        // Si falla, muestra el mensaje de error.
                        errorMessageDiv.textContent = result.message;
                        errorMessageDiv.classList.remove('d-none');
                        submitButton.disabled = false;
                        submitButton.textContent = 'Ingresar';
                    }
                } catch (error) {
                    errorMessageDiv.textContent = 'Error de conexión con el servidor.';
                    errorMessageDiv.classList.remove('d-none');
                    submitButton.disabled = false;
                    submitButton.textContent = 'Ingresar';
                }
            });
        }
    }


    // --- LÓGICA PARA "Mis Ventas" (sales.php) ---
    if (page === 'sales.php') {
        // Inicializa la tabla de datos usando la librería DataTables para paginación y búsqueda.
        const salesTable = new DataTable('#sales-table', {
            ajax: {
                url: '../ajax.php',
                type: 'POST',
                data: { action: 'get_vendor_sales' } // Pide los datos de ventas del vendedor logueado.
            },
            columns: [
                { data: 'client_name' },
                { data: null, render: data => `<small>${data.client_email || ''}<br>${data.client_phone}</small>` },
                { data: 'numbers', render: data => `<span class="badge bg-secondary">${data || 'N/A'}</span>` },
                { data: 'total_amount', render: data => new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(data) },
                { data: 'created_at', render: data => new Date(data).toLocaleString('es-CO') },
                { 
                    data: 'status',
                    render: status => {
                        let badgeClass = '', statusText = '';
                        switch(status) {
                            case 'approved': badgeClass = 'bg-success'; statusText = 'Aprobada'; break;
                            case 'pending': badgeClass = 'bg-warning text-dark'; statusText = 'Pendiente'; break;
                            case 'rejected': badgeClass = 'bg-danger'; statusText = 'Rechazada'; break;
                        }
                        return `<span class="badge ${badgeClass}">${statusText}</span>`;
                    }
                },
                { data: 'id', render: id => `<button class="btn btn-sm btn-info view-details-btn" data-id="${id}" title="Ver/Editar Venta"><i class="fa-solid fa-eye"></i></button>`, orderable: false }
            ],
            responsive: true,
            order: [[4, 'desc']], // Ordena por fecha descendente por defecto.
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' }
        });

        // Lógica del modal para ver/editar detalles de una venta.
        const saleDetailsModal = new bootstrap.Modal(document.getElementById('sale-details-modal'));
        const modalLoader = document.getElementById('modal-loader');
        const modalContent = document.getElementById('modal-content-container');
        let currentEditingSaleId = null;

        const openSaleDetailsModal = async (saleId) => {
            currentEditingSaleId = saleId;
            modalContent.classList.add('d-none');
            modalLoader.classList.remove('d-none');
            saleDetailsModal.show();

            try {
                const response = await fetch(`../ajax.php?action=get_vendor_sale_details&sale_id=${saleId}`);
                const result = await response.json();
                if (result.success) {
                    const sale = result.sale;
                    let proofsHTML = sale.all_proofs && sale.all_proofs.length > 0
                        ? sale.all_proofs.map(proof => `<li class="list-group-item d-flex justify-content-between align-items-center"><span>${proof.label}</span><a href="../${proof.file_path}" target="_blank" class="btn btn-sm btn-outline-primary">Ver</a></li>`).join('')
                        : '<li class="list-group-item">No hay comprobantes.</li>';

                    modalContent.innerHTML = `
                        <form id="edit-sale-form-vendor">
                            <div class="mb-3"><label class="form-label">Nombre del Cliente</label><input type="text" class="form-control" name="client_name" value="${sale.client_name}" required></div>
                            <div class="row">
                                <div class="col-md-6 mb-3"><label class="form-label">Teléfono</label><input type="tel" class="form-control" name="client_phone" value="${sale.client_phone}" required></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="client_email" value="${sale.client_email}" required></div>
                            </div>
                            <div class="mb-3"><label class="form-label">Números Asignados</label><textarea class="form-control" name="numbers" rows="3">${sale.numbers_string}</textarea><div class="form-text">Edita, añade o quita números separados por comas.</div></div>
                        </form>
                        <div class="mb-3"><label class="form-label">Ticket Virtual del Cliente</label><div class="input-group"><input type="text" class="form-control" value="${sale.ticket_url}" readonly><a href="${sale.ticket_url}" target="_blank" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-up-right-from-square"></i></a></div></div>
                        <hr><h6>Comprobantes de Pago</h6><ul class="list-group">${proofsHTML}</ul>`;
                } else {
                    modalContent.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
                }
            } catch (error) {
                modalContent.innerHTML = `<div class="alert alert-danger">Error de conexión.</div>`;
            } finally {
                modalLoader.classList.add('d-none');
                modalContent.classList.remove('d-none');
            }
        };

        document.querySelector('#sales-table tbody').addEventListener('click', e => {
            const viewBtn = e.target.closest('.view-details-btn');
            if (viewBtn) {
                openSaleDetailsModal(viewBtn.dataset.id);
            }
        });

        document.getElementById('save-sale-changes-btn').addEventListener('click', async () => {
            const form = document.getElementById('edit-sale-form-vendor');
            if (!form) return;
            const formData = new FormData(form);
            formData.append('action', 'vendor_update_sale_details');
            formData.append('sale_id', currentEditingSaleId);
            const result = await fetch('../ajax.php', { method: 'POST', body: formData }).then(res => res.json());
            showToast(result.message, result.success ? 'Éxito' : 'Error', result.success ? 'success' : 'error');
            if (result.success) {
                saleDetailsModal.hide();
                salesTable.ajax.reload(null, false); // Recarga la tabla sin resetear la paginación.
            }
        });
    }


    // --- LÓGICA PARA "Mis Pagos" (payouts.php) ---
    if (page === 'payouts.php') {
        new DataTable('#payouts-table', {
            ajax: {
                url: '../ajax.php',
                type: 'POST',
                data: { action: 'get_vendor_payouts' }
            },
            columns: [
                { data: 'created_at', render: data => new Date(data).toLocaleString('es-CO', { dateStyle: 'long', timeStyle: 'short' }) },
                { data: 'amount', render: data => new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(Math.abs(data)) },
                { data: 'notes', render: data => data || '<i>Sin notas</i>' }
            ],
            responsive: true,
            order: [[0, 'desc']],
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' }
        });
    }

 // File: assets/js/vendor.js

// File: assets/js/vendor.js

// --- REEMPLAZA EL BLOQUE COMPLETO EN TU ARCHIVO assets/js/vendor.js ---
if (page === 'new_sale.php') {
    // --- Referencias a Elementos del DOM ---
    const raffleSelector = document.getElementById('raffle-selector');
    const saleRegistrationArea = document.getElementById('sale-registration-area');
    const numbersLoader = document.getElementById('numbers-loader');
    const numbersGrid = document.getElementById('numbers-grid');
    const newSaleForm = document.getElementById('new-sale-form');
    // Se elimina el span 'selected-count' (su función la toma 'selected-count-total')
    // Se elimina el span 'min-purchase-info' (su función la toma el panel de venta)
    const submitSaleBtn = document.getElementById('submit-sale-btn');
    const paginationContainer = document.getElementById('pagination');
    const rangePaginationContainer = document.getElementById('range-pagination');
    const selectedNumbersPanel = document.getElementById('selected-numbers-panel');
    const selectedNumbersDisplay = document.getElementById('selected-numbers-display');
    const selectedCountTotalSpan = document.getElementById('selected-count-total');
    const randomQuantityInput = document.getElementById('random-quantity');
    const randomBtn = document.getElementById('random-button');
    const searchInput = document.getElementById('search-input');
    const searchResult = document.getElementById('search-result');
    // Se elimina 'luck-modal-numbers' (no se usa en el código de solución)

    // --- Variables de Estado Globales ---
    let allNumbersData = [];
    let selectedNumbers = new Set();
    let saleConfig = {};
    let currentPage = 1;
    let currentRange = 0;
    const ITEMS_PER_PAGE = 100;
    const RANGE_SIZE = 1000;

    // --- Funciones de Lógica y API ---

    /**
     * SOLUCIÓN (Bug de Formulario): Implementación completa de showToast.
     * Ahora las notificaciones de éxito o error se mostrarán correctamente.
     */
    const showToast = (message, title = 'Notificación', type = 'info') => {
        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
            toastContainer.style.zIndex = '1060'; // Z-index alto
            document.body.appendChild(toastContainer);
        }
        const toastId = 'toast-' + Math.random().toString(36).substr(2, 9);
        const toastHTML = `<div id="${toastId}" class="toast" role="alert" aria-live="assertive" aria-atomic="true"><div class="toast-header"><strong class="me-auto text-${type === 'error' ? 'danger' : type}">${title}</strong><button type="button" class="btn-close" data-bs-dismiss="toast"></button></div><div class="toast-body">${message}</div></div>`;
        toastContainer.insertAdjacentHTML('beforeend', toastHTML);
        const toastElement = document.getElementById(toastId);
        // NOTA: Se asume que 'bootstrap' está cargado globalmente.
        const toast = new bootstrap.Toast(toastElement, { delay: 3000 }); 
        toast.show();
        toastElement.addEventListener('hidden.bs.toast', () => toastElement.remove());
    };

    // Función genérica para llamar al backend (API). (CÓDIGO ORIGINAL SIN CAMBIOS)
    const apiCall = async (action, body = {}) => {
        try {
            const formData = new URLSearchParams();
            formData.append('action', action);
            formData.append('raffle_id', raffleSelector.value);
            for (const key in body) {
                if (Array.isArray(body[key])) {
                    body[key].forEach(value => formData.append(key + '[]', value));
                } else {
                    formData.append(key, body[key]);
                }
            }
            const response = await fetch('../ajax.php', { method: 'POST', body: formData });
            if (!response.ok) throw new Error(`Error HTTP: ${response.status}`);
            return await response.json();
        } catch (error) {
            console.error('Error en API Call:', error);
            return { success: false, message: 'Error de red.' };
        }
    };
    
    // NOTA: Se eliminan 'selectNumber' y 'deselectNumber' para implementar la lógica de selección/deselección local.

    // --- Funciones de Renderizado y UI ---

    // Actualiza todos los contadores y el panel de números seleccionados. (AJUSTADA)
    const updateAllVisuals = () => {
        const count = selectedNumbers.size;
        const minMet = count >= (saleConfig.min_purchase || 1);

        if (selectedCountTotalSpan) selectedCountTotalSpan.textContent = count;
        if (submitSaleBtn) submitSaleBtn.disabled = !minMet;
        if (selectedNumbersPanel) selectedNumbersPanel.classList.toggle('d-none', count === 0);

        const sortedNumberValues = Array.from(selectedNumbers).sort((a, b) => a.localeCompare(b, undefined, { numeric: true }));
        if (selectedNumbersDisplay) selectedNumbersDisplay.innerHTML = '';
        
        // Se mantiene la lógica de renderizado del panel de seleccionados
        sortedNumberValues.forEach(numValue => {
            const badgeHTML = `<span class="badge bg-primary d-flex align-items-center"><span>${numValue}</span><button type="button" class="btn-close btn-close-white ms-2 remove-selected-btn" data-number-value="${numValue}"></button></span>`;
            if (selectedNumbersDisplay) selectedNumbersDisplay.insertAdjacentHTML('beforeend', badgeHTML);
        });
        
        // Se asegura que los elementos de la cuadrícula también reflejen los seleccionados
        numbersGrid.querySelectorAll('.number-box').forEach(box => {
            const numValue = box.dataset.numberValue;
            if (selectedNumbers.has(numValue)) {
                box.classList.add('selected');
            } else {
                box.classList.remove('selected');
            }
        });
    };

    // Renderiza una página específica de números en la cuadrícula. (AJUSTADA)
    const renderPage = () => {
        numbersGrid.innerHTML = '';
        const rangeStartNumber = currentRange * RANGE_SIZE;
        // Filtra solo los números en el rango actual para el paginador secundario.
        const numbersInThisRange = allNumbersData.filter(num => {
             const numValue = parseInt(num.number_value, 10);
             return numValue >= rangeStartNumber && numValue < (rangeStartNumber + RANGE_SIZE);
        });

        const pageStart = (currentPage - 1) * ITEMS_PER_PAGE;
        const pageEnd = pageStart + ITEMS_PER_PAGE;
        const pageNumbers = numbersInThisRange.slice(pageStart, pageEnd);

        if (pageNumbers.length === 0) {
            numbersGrid.innerHTML = '<p class="text-muted text-center p-4">No hay números disponibles en este rango.</p>';
        } else {
            pageNumbers.forEach(num => {
                const box = document.createElement('div');
                box.className = `number-box ${num.status}`;
                box.dataset.numberValue = num.number_value;
                box.textContent = num.number_value.padStart(saleConfig.digits || 4, '0');
                if (selectedNumbers.has(num.number_value)) {
                    box.classList.add('selected');
                }
                numbersGrid.appendChild(box);
            });
        }
        updateActivePageLink();
    };

    // Función principal para cargar los datos de una rifa seleccionada. (CÓDIGO ORIGINAL SIN CAMBIOS)
    const loadAndDisplayNumbers = async () => {
        saleRegistrationArea.classList.remove('d-none');
        numbersGrid.innerHTML = '';
        numbersLoader.style.display = 'block';

        const result = await apiCall('vendor_get_raffle_data_for_sale');
        numbersLoader.style.display = 'none';

        if (result.success) {
            allNumbersData = result.numbers;
            saleConfig = result.config;
            // Se asume que 'min-purchase-info' no existe, la info se gestiona visualmente
            // minPurchaseInfoSpan.textContent = `Mínimo de compra: ${saleConfig.min_purchase}`;

            selectedNumbers.clear();
            allNumbersData.forEach(num => {
                if (num.status === 'selected') {
                    selectedNumbers.add(num.number_value);
                }
            });
            
            setupRangePagination();
            updateForRange(0);
            updateAllVisuals();
        } else {
            numbersGrid.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
        }
    };

    // --- Lógica de Paginación (CÓDIGO ORIGINAL SIN CAMBIOS) ---
    const setupRangePagination = () => {
        if (!rangePaginationContainer || !saleConfig.digits) return;
        rangePaginationContainer.innerHTML = '';
        const totalNumbersInInventory = allNumbersData.length > 0 ? Math.max(...allNumbersData.map(n => parseInt(n.number_value, 10))) : 0;
        const rangeCount = Math.ceil((totalNumbersInInventory + 1) / RANGE_SIZE);
        for (let i = 0; i < rangeCount; i++) {
            const start = i * RANGE_SIZE;
            const end = Math.min(start + RANGE_SIZE - 1, totalNumbersInInventory);
            const button = document.createElement('button');
            button.className = 'btn btn-outline-primary range-btn';
            button.textContent = `${String(start).padStart(saleConfig.digits, '0')} - ${String(end).padStart(saleConfig.digits, '0')}`;
            button.dataset.rangeIndex = i;
            rangePaginationContainer.appendChild(button);
        }
    };
    
    const updateForRange = (rangeIndex) => {
        currentRange = rangeIndex;
        document.querySelectorAll('.range-btn').forEach((btn, index) => btn.classList.toggle('active', index == currentRange));
        setupSubPagination();
        currentPage = 1;
        renderPage();
    };
    
    const setupSubPagination = () => {
        if (!paginationContainer) return;
        paginationContainer.innerHTML = '';
        const rangeStartNumber = currentRange * RANGE_SIZE;
        const numbersInThisRange = allNumbersData.filter(num => {
             const numValue = parseInt(num.number_value, 10);
             return numValue >= rangeStartNumber && numValue < (rangeStartNumber + RANGE_SIZE);
        });
        const pageCount = Math.ceil(numbersInThisRange.length / ITEMS_PER_PAGE);

        for (let i = 1; i <= pageCount; i++) {
            const li = document.createElement('li');
            li.className = 'page-item';
            li.innerHTML = `<a class="page-link" href="#" data-page="${i}">${i}</a>`;
            paginationContainer.appendChild(li);
        }
    };

    const updateActivePageLink = () => {
        document.querySelectorAll('#pagination .page-item').forEach(item => {
            item.classList.toggle('active', item.querySelector('a')?.dataset.page == currentPage);
        });
    };
    
    // Se añade la función de búsqueda que faltaba para activarla en el EventListener.
    const handleSearch = () => {
        if (!searchResult || !searchInput || !saleConfig.digits) return;
        const query = searchInput.value.padStart(saleConfig.digits, '0');
        const numberData = allNumbersData.find(n => n.number_value === query);
        searchResult.innerHTML = '';
        if (numberData) {
            let statusText = 'Disponible';
            let statusClass = 'success';
            if (selectedNumbers.has(query)) {
                statusText = 'Seleccionado por ti';
                statusClass = 'primary';
            } else if (numberData.status !== 'available') {
                 statusText = numberData.status === 'sold' ? 'Vendido' : 'Reservado'; // Ajuste: Muestra estado real si no es disponible/seleccionado
                 statusClass = 'danger';
            }
            searchResult.innerHTML = `<div class="alert alert-${statusClass}">Número <strong>${query}</strong>: ${statusText}</div>`;
            
            // Opcional: Centrar la vista en el número si está en el rango actual
            const numberInt = parseInt(query, 10);
            const rangeStartNumber = currentRange * RANGE_SIZE;
            const rangeEndNumber = rangeStartNumber + RANGE_SIZE;
            if (numberInt >= rangeStartNumber && numberInt < rangeEndNumber) {
                 const rangeIndex = Math.floor(numberInt / RANGE_SIZE);
                 const numberPosition = allNumbersData.findIndex(n => n.number_value === query);
                 if (numberPosition !== -1) {
                      const numberIndexInCurrentRange = numberPosition - rangeStartNumber;
                      const newPage = Math.ceil((numberIndexInCurrentRange + 1) / ITEMS_PER_PAGE);
                      if (newPage !== currentPage) {
                          currentPage = newPage;
                          renderPage();
                      }
                 }
            } else if(rangeIndex !== currentRange) {
                 updateForRange(rangeIndex);
            }
            
        } else {
            searchResult.innerHTML = `<div class="alert alert-warning">Número <strong>${query}</strong> no está en tu inventario disponible.</div>`;
        }
    };


    // --- EVENT LISTENERS ---

    // CÓDIGO ORIGINAL SIN CAMBIOS
    raffleSelector.addEventListener('change', () => {
        if (raffleSelector.value) {
            loadAndDisplayNumbers();
        } else {
            saleRegistrationArea.classList.add('d-none');
            allNumbersData = [];
            selectedNumbers.clear();
            updateAllVisuals();
            numbersGrid.innerHTML = '';
            setupRangePagination();
        }
    });

    // SOLUCIÓN (Bug 3: Formulario no se envía) - Se mantiene la lógica del submit y ahora el showToast funciona.
    newSaleForm.addEventListener('submit', async e => {
        e.preventDefault();
        submitSaleBtn.disabled = true;
        submitSaleBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Registrando...';

        const formData = new FormData(newSaleForm);
        formData.append('action', 'vendor_submit_sale');
        formData.append('raffle_id', raffleSelector.value);

        selectedNumbers.forEach(numValue => {
            const numberData = allNumbersData.find(n => n.number_value === numValue);
            if (numberData) {
                formData.append('number_ids[]', numberData.id);
            }
        });

        const result = await fetch('../ajax.php', { method: 'POST', body: formData }).then(res => res.json());

        if (result.success) {
            showToast(result.message, 'Venta Registrada', 'success');
            window.open(`../ticket.php?token=${result.ticket_token}`, '_blank');
            raffleSelector.dispatchEvent(new Event('change')); // Resetea la interfaz
        } else {
            showToast(result.message, 'Error', 'error');
        }
        submitSaleBtn.disabled = false;
        submitSaleBtn.innerHTML = '<i class="fa-solid fa-check me-2"></i>Finalizar y Registrar Venta';
    });

    // SOLUCIÓN (Bug 1: Deselección y Doble Llamada al Servidor)
    // Se elimina el EventListener en 'document.body' que hacía llamadas a la API
    // y se reemplaza por lógica local en 'numbersGrid' y 'selectedNumbersDisplay'.
    
    // Listener en la cuadrícula de números (Selección/Deselección local)
    numbersGrid.addEventListener('click', (e) => {
        const box = e.target.closest('.number-box');
        // Solo reacciona si es un número *disponible*. Los 'reserved' o 'sold' no se tocan.
        if (!box || !box.classList.contains('available')) return;
        
        const numberValue = box.dataset.numberValue;

        // Lógica simple para alternar la selección localmente.
        if (selectedNumbers.has(numberValue)) {
            selectedNumbers.delete(numberValue);
        } else {
            selectedNumbers.add(numberValue);
        }
        // Alterna la clase visual y actualiza los contadores y el panel.
        box.classList.toggle('selected');
        updateAllVisuals();
    });

    // Listener para eliminar números desde el panel de seleccionados
    if(selectedNumbersDisplay) {
        selectedNumbersDisplay.addEventListener('click', (e) => {
            const removeBtn = e.target.closest('.remove-selected-btn');
            if (removeBtn && removeBtn.dataset.numberValue) {
                const numberValue = removeBtn.dataset.numberValue;
                selectedNumbers.delete(numberValue);
                // También deselecciona la caja en la cuadrícula si está visible.
                const boxToUpdate = numbersGrid.querySelector(`.number-box[data-number-value="${numberValue}"]`);
                if (boxToUpdate) {
                    boxToUpdate.classList.remove('selected');
                }
                updateAllVisuals();
            }
        });
    }


    // SOLUCIÓN (Bug 2: Búsqueda no funciona) - Se activa el EventListener de búsqueda.
    if(searchInput) {
        searchInput.addEventListener('input', () => {
            const digits = saleConfig.digits || 4;
            // Limita la longitud y busca cuando se alcanza.
            if (searchInput.value.length > digits) searchInput.value = searchInput.value.slice(0, digits);
            if (searchInput.value.length === digits) handleSearch();
            else if(searchResult) searchResult.innerHTML = '';
        });
    }

    // CÓDIGO ORIGINAL SIN CAMBIOS (Generación aleatoria)
    if (randomBtn) {
        randomBtn.addEventListener('click', async () => {
            const quantity = parseInt(randomQuantityInput.value, 10);
            if (isNaN(quantity) || quantity <= 0) { showToast('Cantidad no válida.', 'Error', 'error'); return; }
            // Filtra los disponibles que NO están ya seleccionados localmente.
            const unselectedAvailable = allNumbersData.filter(num => num.status === 'available' && !selectedNumbers.has(num.number_value));
            if (unselectedAvailable.length < quantity) {
                showToast(`Solo puedes seleccionar ${unselectedAvailable.length} números más.`, 'Inventario Insuficiente', 'warning');
                return;
            }
            // Lógica de selección aleatoria.
            unselectedAvailable.sort(() => 0.5 - Math.random());
            const numbersToSelect = unselectedAvailable.slice(0, quantity);

            for (const num of numbersToSelect) {
                // Se simula la selección localmente
                selectedNumbers.add(num.number_value);
            }
            // Se actualiza el visual una sola vez al finalizar.
            updateAllVisuals();
            renderPage(); // Se asegura que la página actual refleje los cambios si contienen números seleccionados.
            showToast(`Se seleccionaron ${quantity} números aleatorios.`, 'Éxito', 'success');
        });
    }

    // CÓDIGO ORIGINAL SIN CAMBIOS (Paginación)
    if (paginationContainer) {
        paginationContainer.addEventListener('click', e => {
            e.preventDefault();
            const pageLink = e.target.closest('.page-link');
            if (pageLink?.dataset.page) {
                currentPage = parseInt(pageLink.dataset.page);
                renderPage();
            }
        });
    }

    // CÓDIGO ORIGINAL SIN CAMBIOS (Paginación de Rango)
    if (rangePaginationContainer) {
        rangePaginationContainer.addEventListener('click', e => {
            const rangeButton = e.target.closest('.range-btn');
            if (rangeButton) updateForRange(parseInt(rangeButton.dataset.rangeIndex));
        });
    }
}
});