// File: assets/js/admin.js (Reestructurado para manejar múltiples páginas)

document.addEventListener('DOMContentLoaded', () => {
    // Determina en qué página del panel de admin nos encontramos para ejecutar solo el código necesario.
    const page = window.location.pathname.split('/').pop();
    const urlParams = new URLSearchParams(window.location.search);

    // --- Lógica para la página "Mis Rifas" (raffles.php) ---
    if (page === 'raffles.php') {
        const rafflesTableBody = document.getElementById('raffles-table-body');

        const loadRaffles = async () => {
            rafflesTableBody.innerHTML = '<tr><td colspan="5" class="text-center">Cargando...</td></tr>';
            const result = await apiCall('get_raffles_list', 'GET');
            
            if (result.success && result.raffles) {
                rafflesTableBody.innerHTML = '';
                if (result.raffles.length === 0) {
                    rafflesTableBody.innerHTML = '<tr><td colspan="5" class="text-center">Aún no has creado ninguna rifa. ¡Crea una para empezar!</td></tr>';
                    return;
                }

                result.raffles.forEach(raffle => {
                    const tr = document.createElement('tr');
                    // CAMBIO: Se calcula el total de boletos a partir del rango.
                    const totalNumbers = (parseInt(raffle.end_number) - parseInt(raffle.start_number)) + 1;
                    const soldCount = parseInt(raffle.sold_numbers) || 0;
                    const progress = totalNumbers > 0 ? ((soldCount / totalNumbers) * 100).toFixed(1) : 0;
                    
                    tr.innerHTML = `
                        <td>${raffle.name}</td>
                        <td><span class="badge bg-secondary raffle-status-${raffle.status}">${raffle.status.charAt(0).toUpperCase() + raffle.status.slice(1)}</span></td>
                        <td>${soldCount} / ${totalNumbers} (${progress}%)</td>
                        <td>${String(raffle.start_number).padStart(raffle.digits, '0')} - ${String(raffle.end_number).padStart(raffle.digits, '0')}</td>
                        <td>
                            <a href="dashboard.php?id=${raffle.id}" class="btn btn-sm btn-info" title="Ver Dashboard"><i class="fa-solid fa-chart-line"></i></a>
                            <a href="edit_raffle.php?id=${raffle.id}" class="btn btn-sm btn-warning" title="Editar"><i class="fa-solid fa-pencil"></i></a>
                            <button class="btn btn-sm btn-danger reset-raffle-btn" data-raffle-id="${raffle.id}" data-raffle-name="${raffle.name}" title="Resetear Rifa"><i class="fa-solid fa-arrows-rotate"></i></button>
                            <button class="btn btn-sm btn-danger delete-raffle-btn" data-raffle-id="${raffle.id}" data-raffle-name="${raffle.name}" title="Borrar Rifa"><i class="fa-solid fa-trash"></i></button>
                        </td>
                    `;
                    rafflesTableBody.appendChild(tr);
                });
            } else {
                rafflesTableBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error al cargar las rifas.</td></tr>';
            }
        };
       // Se añade el listener para los botones de la tabla de rifas.
        rafflesTableBody.addEventListener('click', async (e) => {
            const resetButton = e.target.closest('.reset-raffle-btn');
            const deleteButton = e.target.closest('.delete-raffle-btn');

            // Lógica para el botón de resetear
            if (resetButton) {
                const raffleId = resetButton.dataset.raffleId;
                const raffleName = resetButton.dataset.raffleName;
                if (confirm(`¿Estás seguro de que quieres resetear la rifa "${raffleName}"? Se borrarán TODAS las ventas.`)) {
                    const confirmationText = prompt(`Para confirmar, escribe el nombre de la rifa: "${raffleName}"`);
                    if (confirmationText === raffleName) {
                        const result = await apiCall('reset_raffle', 'POST', { raffle_id: raffleId });
                        alert(result.message);
                        if (result.success) loadRaffles();
                    } else if (confirmationText !== null) {
                        alert('El nombre no coincide. Operación cancelada.');
                    }
                }
            }

            // CAMBIO: Lógica para el nuevo botón de borrar
            if (deleteButton) {
                const raffleId = deleteButton.dataset.raffleId;
                const raffleName = deleteButton.dataset.raffleName;
                
                // Primera confirmación
                if (confirm(`¡ACCIÓN IRREVERSIBLE!\n\n¿Estás seguro de que quieres BORRAR POR COMPLETO la rifa "${raffleName}"?\nSe eliminarán la rifa, todos sus boletos y todas sus ventas.`)) {
                    // Segunda confirmación
                    const confirmationText = prompt(`Para confirmar el borrado permanente, escribe el nombre de la rifa: "${raffleName}"`);
                    if (confirmationText === raffleName) {
                        const result = await apiCall('delete_raffle', 'POST', { raffle_id: raffleId });
                        alert(result.message);
                        if (result.success) {
                            loadRaffles(); // Recarga la lista para ver los cambios.
                        }
                    } else if (confirmationText !== null) {
                        alert('El nombre no coincide. La operación de borrado ha sido cancelada.');
                    }
                }
            }
        });
        loadRaffles();
    }


  // Reemplaza el bloque completo de 'edit_raffle.php' en tu archivo admin.js
if (page === 'edit_raffle.php') {
    // Referencias a elementos del DOM existentes y nuevos.
    const raffleForm = document.getElementById('raffle-form');
    const raffleId = urlParams.get('id');
    const formTitle = document.getElementById('form-title');
    const addComboBtn = document.getElementById('add-combo-btn');
    const comboContainer = document.getElementById('combo-deals-container');
    const allowExtraProofsCheckbox = document.getElementById('allow_extra_proofs');
    const maxProofsContainer = document.getElementById('max-proofs-container');
    const multiCurrencyCheckbox = document.getElementById('multi_currency_enabled');
    const multiCurrencyContainer = document.getElementById('multi-currency-container');
    const multiCurrencyRows = document.getElementById('multi-currency-rows');
    const addCurrencyBtn = document.getElementById('add-currency-btn');

    // --- CÓDIGO AÑADIDO: Referencias y lógica para campos personalizados. ---
    const customFieldsContainer = document.getElementById('custom-fields-builder-container');
    const addCustomFieldBtn = document.getElementById('add-custom-field-btn');

    // Función que crea una nueva fila en el constructor de campos.
    const addCustomFieldRowBuilder = (field = {}) => {
        const fieldName = field.name || '';
        const fieldLabel = field.label || '';
        const fieldType = field.type || 'text';
        const isRequired = field.required || false;

        const row = document.createElement('div');
        row.className = 'input-group mb-2 custom-field-builder-row';
        row.innerHTML = `
            <input type="text" class="form-control field-name" placeholder="ID del campo (ej: ciudad)" value="${fieldName}">
            <input type="text" class="form-control field-label" placeholder="Etiqueta visible (ej: Ciudad)" value="${fieldLabel}">
            <select class="form-select field-type" style="max-width: 120px;">
                <option value="text" ${fieldType === 'text' ? 'selected' : ''}>Texto</option>
                <option value="number" ${fieldType === 'number' ? 'selected' : ''}>Número</option>
                <option value="email" ${fieldType === 'email' ? 'selected' : ''}>Email</option>
            </select>
            <div class="input-group-text">
                <input class="form-check-input mt-0 field-required" type="checkbox" ${isRequired ? 'checked' : ''}>
                <label class="ms-2">Requerido</label>
            </div>
            <button class="btn btn-outline-danger remove-custom-field-btn" type="button">X</button>
        `;
        customFieldsContainer.appendChild(row);
    };

    // Listeners para el constructor de campos.
    if (addCustomFieldBtn) addCustomFieldBtn.addEventListener('click', () => addCustomFieldRowBuilder());
    if (customFieldsContainer) customFieldsContainer.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-custom-field-btn')) {
            e.target.closest('.custom-field-builder-row').remove();
        }
    });
    // --- FIN DE CÓDIGO AÑADIDO PARA CAMPOS PERSONALIZADOS ---

    // --- SECCIÓN MULTI-MONEDA ACTUALIZADA ---

    /**
     * Añade una fila para un MÉTODO DE PAGO (hijo) dentro de una moneda.
     * @param {HTMLElement} parentContainer - El contenedor de la moneda padre.
     * @param {object} method - Objeto con datos del método (name, icon, instructions).
     */
    const addPaymentMethodRow = (parentContainer, method = {}) => {
        const name = method.name || '';
        const icon = method.icon || '';
        const instructions = method.instructions || '';
        const row = document.createElement('div');
        row.className = 'card card-body mb-2 ms-4 payment-method-row'; // Indentado para jerarquía visual
        row.innerHTML = `
            <div class="row g-2 align-items-center">
                <div class="col-md-3"><input type="text" class="form-control form-control-sm method-name" placeholder="Nombre (Ej: Nequi)" value="${name}"></div>
                <div class="col-md-8"><input type="text" class="form-control form-control-sm method-icon" placeholder="URL del Icono" value="${icon}"></div>
                <div class="col-md-1 text-end"><button class="btn btn-sm btn-outline-danger remove-method-btn" type="button">X</button></div>
                <div class="col-12 mt-2"><textarea class="form-control form-control-sm method-instructions" rows="3" placeholder="Instrucciones de pago para este método...">${instructions}</textarea></div>
            </div>
        `;
        parentContainer.appendChild(row);
    };

    /**
     * Añade una fila para una MONEDA (padre).
     * @param {string} currency - El código de la moneda (ej. 'COP').
     * @param {object} data - Objeto con el precio y la lista de métodos de pago.
     */
    const addCurrencyRow = (currency = 'COP', data = {}) => {
        const price = data.price || '';
        const methods = data.methods || [];

        const row = document.createElement('div');
        row.className = 'card card-body mb-3 currency-price-row';
        row.innerHTML = `
            <div class="row g-2 align-items-center mb-3">
                <div class="col-md-3">
                    <select class="form-select currency-select">
                        <option value="COP" ${currency === 'COP' ? 'selected' : ''}>Colombia (COP)</option>
                        <option value="USD" ${currency === 'USD' ? 'selected' : ''}>Dólar (USD)</option>
                        <option value="VES" ${currency === 'VES' ? 'selected' : ''}>Bolívar (VES)</option>
                        <option value="EUR" ${currency === 'EUR' ? 'selected' : ''}>Euro (EUR)</option>
                        <option value="CLP" ${currency === 'CLP' ? 'selected' : ''}>Peso chileno (CLP)</option>
                        <option value="BNC" ${currency === 'BNC' ? 'selected' : ''}>Binance</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" class="form-control currency-price" placeholder="Precio del Boleto" value="${price}">
                </div>
                <div class="col-md-6 text-end">
                    <button class="btn btn-sm btn-outline-danger remove-currency-btn" type="button">Eliminar Moneda</button>
                </div>
            </div>
            <h6>Métodos de Pago para esta Moneda:</h6>
            <div class="payment-methods-container"></div>
            <button type="button" class="btn btn-sm btn-outline-info mt-2 add-method-btn"><i class="fa fa-plus"></i> Añadir Método de Pago</button>
        `;
        multiCurrencyRows.appendChild(row);

        // Poblar los métodos de pago para esta moneda
        const methodsContainer = row.querySelector('.payment-methods-container');
        methods.forEach(method => addPaymentMethodRow(methodsContainer, method));
    };
    
    // --- FIN SECCIÓN MULTI-MONEDA ACTUALIZADA ---

    // Lógica para añadir filas de combos.
    const addComboRow = (qty = '', price = '') => {
        const comboRow = document.createElement('div');
        comboRow.className = 'input-group mb-2 combo-row';
        comboRow.innerHTML = `
            <span class="input-group-text">Comprar</span>
            <input type="number" class="form-control combo-quantity" placeholder="Cantidad" value="${qty}">
            <span class="input-group-text">boletos por</span>
            <input type="number" step="0.01" class="form-control combo-price" placeholder="Precio" value="${price}">
            <button class="btn btn-outline-danger remove-combo-btn" type="button">X</button>
        `;
        comboContainer.appendChild(comboRow);
    };

    // Función para cargar los detalles de la rifa.
    const loadRaffleDetails = async () => {
        const result = await apiCall('get_raffle_details', 'GET', { raffle_id: raffleId });
        if (result.success && result.raffle) {
            const raffle = result.raffle;
            document.getElementById('raffle_id').value = raffle.id;
            document.getElementById('name').value = raffle.name;
            document.getElementById('description').value = raffle.description;
            document.getElementById('start_number').value = raffle.start_number;
            document.getElementById('end_number').value = raffle.end_number;
            document.getElementById('digits').value = raffle.digits;
            document.getElementById('ticket_price').value = raffle.ticket_price;
            document.getElementById('min_purchase').value = raffle.min_purchase;
            document.getElementById('blocked_numbers').value = raffle.blocked_numbers;
            document.getElementById('status').value = raffle.status;
            document.getElementById('currency').value = raffle.currency;
            document.getElementById('search_by_field').value = raffle.search_by_field;
            document.getElementById('whatsapp_message').value = raffle.whatsapp_message || '';
            
            // Cargar combos.
            comboContainer.innerHTML = '';
            const comboDeals = JSON.parse(raffle.combo_deals || '[]');
            comboDeals.forEach(deal => addComboRow(deal.quantity, deal.price));

            // Cargar países.
            const countriesSelect = document.getElementById('enabled_countries');
            if (raffle.enabled_countries) {
                try {
                    const savedCountries = JSON.parse(raffle.enabled_countries);
                    for (const option of countriesSelect.options) {
                        option.selected = savedCountries.includes(option.value);
                    }
                } catch (e) {
                    console.error("Error al procesar los países guardados:", e);
                }
            }

            // Cargar configuración de pruebas adicionales.
            if (parseInt(raffle.allow_extra_proofs) === 1) {
                allowExtraProofsCheckbox.checked = true;
                maxProofsContainer.classList.remove('d-none');
            } else {
                allowExtraProofsCheckbox.checked = false;
                maxProofsContainer.classList.add('d-none');
            }
            document.getElementById('max_extra_proofs').value = raffle.max_extra_proofs;

            // Cargar configuración de multi-moneda. (SECCIÓN MODIFICADA)
            if (parseInt(raffle.multi_currency_enabled) === 1) {
                multiCurrencyCheckbox.checked = true;
                multiCurrencyContainer.classList.remove('d-none');
            }
            if (raffle.multi_currency_prices) { // Usamos el nuevo campo
                try {
                    const data = JSON.parse(raffle.multi_currency_prices);
                    multiCurrencyRows.innerHTML = '';
                    for (const currency in data) {
                        addCurrencyRow(currency, data[currency]);
                    }
                } catch (e) { console.error('Error al parsear datos multi-moneda:', e); }
            }
            
            // --- CÓDIGO AÑADIDO: Cargar campos personalizados. ---
            document.getElementById('show_all_numbers').checked = parseInt(raffle.show_all_numbers) === 1;

            if (raffle.custom_fields) {
                try {
                    const fields = JSON.parse(raffle.custom_fields);
                    if (Array.isArray(fields)) {
                        customFieldsContainer.innerHTML = ''; // Limpiar antes de cargar
                        fields.forEach(field => addCustomFieldRowBuilder(field));
                    }
                } catch (e) {
                    console.error('Error al cargar campos personalizados:', e);
                }
            }
        }
    };

    // Inicializar el formulario en modo edición.
    if (raffleId) {
        formTitle.textContent = 'Editar Rifa';
        loadRaffleDetails();
    }

    // Listeners para los elementos existentes.
    if (addComboBtn) addComboBtn.addEventListener('click', () => addComboRow());
    if (comboContainer) comboContainer.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-combo-btn')) e.target.closest('.combo-row').remove();
    });
    allowExtraProofsCheckbox.addEventListener('change', () => {
        if (allowExtraProofsCheckbox.checked) {
            maxProofsContainer.classList.remove('d-none');
        } else {
            maxProofsContainer.classList.add('d-none');
        }
    });

    // Listeners para la sección Multi-Moneda (SECCIÓN ACTUALIZADA)
    multiCurrencyCheckbox.addEventListener('change', () => {
        multiCurrencyContainer.classList.toggle('d-none', !multiCurrencyCheckbox.checked);
    });
    addCurrencyBtn.addEventListener('click', () => addCurrencyRow());
    multiCurrencyRows.addEventListener('click', (e) => {
        if (e.target.closest('.remove-currency-btn')) {
            e.target.closest('.currency-price-row').remove();
        }
        if (e.target.closest('.add-method-btn')) {
            const container = e.target.closest('.currency-price-row').querySelector('.payment-methods-container');
            addPaymentMethodRow(container);
        }
        if (e.target.closest('.remove-method-btn')) {
            e.target.closest('.payment-method-row').remove();
        }
    });

    // Manejar el envío del formulario.
    raffleForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(raffleForm);

        // Recopilar combos.
        const comboDeals = [];
        document.querySelectorAll('.combo-row').forEach(row => {
            const quantity = row.querySelector('.combo-quantity').value;
            const price = row.querySelector('.combo-price').value;
            if (quantity && price) comboDeals.push({ quantity, price });
        });
        formData.set('combo_deals', JSON.stringify(comboDeals));
        
        // --- CÓDIGO MODIFICADO: Recopilar la nueva estructura de multi-moneda ---
        const multiCurrencyData = {};
        document.querySelectorAll('.currency-price-row').forEach(row => {
            const currency = row.querySelector('.currency-select').value;
            const price = row.querySelector('.currency-price').value;
            if (currency && price) {
                const methods = [];
                row.querySelectorAll('.payment-method-row').forEach(methodRow => {
                    const name = methodRow.querySelector('.method-name').value;
                    const icon = methodRow.querySelector('.method-icon').value;
                    const instructions = methodRow.querySelector('.method-instructions').value;
                    if (name && instructions) {
                        methods.push({ name, icon, instructions });
                    }
                });
                multiCurrencyData[currency] = { price: parseFloat(price), methods };
            }
        });

        formData.append('multi_currency_prices', JSON.stringify(multiCurrencyData));
        // AÑADE ESTE BLOQUE EN SU LUGAR
        formData.set('multi_currency_enabled', multiCurrencyCheckbox.checked ? '1' : '0');

        // --- FIN DEL CÓDIGO MODIFICADO ---

        // --- CÓDIGO AÑADIDO: Recopilar campos personalizados. ---
        const customFields = [];
        document.querySelectorAll('.custom-field-builder-row').forEach(row => {
            const name = row.querySelector('.field-name').value.trim();
            const label = row.querySelector('.field-label').value.trim();
            const type = row.querySelector('.field-type').value;
            const required = row.querySelector('.field-required').checked;
            if (name && label) {
                customFields.push({ name, label, type, required });
            }
        });
        formData.append('custom_fields', JSON.stringify(customFields));

        if (!document.getElementById('show_all_numbers').checked) {
            formData.append('show_all_numbers', '0');
        }
        // --- FIN DE CÓDIGO AÑADIDO ---

        const result = await apiCall('save_raffle', 'POST', formData);

        if (result.success) {
            alert(result.message);
            // Si la rifa es nueva y se crearon los boletos con éxito, pregunta al usuario si quiere generarlos.
            if (!raffleId && confirm('¿Deseas generar los boletos para esta nueva rifa ahora?')) {
                await apiCall('generate_numbers', 'POST', { raffle_id: result.raffle_id });
            }
            window.location.href = 'raffles.php';
        } else {
            alert(`Error: ${result.message}`);
        }
    });
}

   // --- Lógica para la página "Dashboard de Rifa" (dashboard.php) ---
    if (page === 'dashboard.php') {
        const raffleId = urlParams.get('id');
        if (raffleId) {
            // --- SECCIÓN 1: Elementos del DOM y Variables (Originales y Nuevos) ---
            
            // Elementos originales que ya tenías
            const salesTableBody = document.getElementById('sales-table-body');
            const filterButtons = document.querySelectorAll('.filter-btn');

            // NUEVO: Elementos para el modal de edición de ventas
            const saleDetailsModal = new bootstrap.Modal(document.getElementById('sale-details-modal'));
            const modalLoader = document.getElementById('modal-loader');
            const modalContentContainer = document.getElementById('modal-content-container');
            const saveChangesBtn = document.getElementById('save-sale-changes-btn');
            let currentEditingSaleId = null; // Variable para saber qué venta estamos editando

            // --- SECCIÓN 2: Funciones para Cargar Datos (Originales y Nuevas) ---

            // Función original para cargar las estadísticas (sin cambios)
            const loadStats = async (filter = 'day') => {
                const result = await apiCall('get_dashboard_stats', 'GET', { filter: filter, raffle_id: raffleId });
                if (result.success) {
                    document.getElementById('revenue-stat').textContent = `$${result.revenue}`;
                    document.getElementById('sales-count-stat').textContent = result.sales_count;
                    document.getElementById('pending-count-stat').textContent = result.pending_count;
                    document.getElementById('sold-stat').textContent = `${result.total_sold} / ${result.total_available}`;
                }
            };

            // Función para cargar la tabla de ventas (MODIFICADA)
// Función para cargar la tabla de ventas (MODIFICADA para incluir Cédula)
const loadSales = async () => {
    // PASO 1: Se actualiza el colspan de 8 a 9 para el mensaje de carga
    salesTableBody.innerHTML = '<tr><td colspan="9" class="text-center">Cargando...</td></tr>';
    
    const result = await apiCall('get_sales', 'GET', { raffle_id: raffleId });
    
    if (result.success && result.sales.length > 0) {
        salesTableBody.innerHTML = '';
        result.sales.forEach(sale => {
            const tr = document.createElement('tr');
            let statusBadge = '';
            switch(sale.status) {
                case 'approved': statusBadge = '<span class="badge bg-success">Aprobado</span>'; break;
                case 'rejected': statusBadge = '<span class="badge bg-danger">Rechazado</span>'; break;
                default: statusBadge = '<span class="badge bg-warning text-dark">Pendiente</span>'; break;
            }
            
            let actionButtons = '';
            if (sale.status === 'pending') {
                actionButtons = `<div class="btn-group btn-group-sm"><button class="btn btn-success action-btn" data-action="approve" data-id="${sale.id}"><i class="fa-solid fa-check"></i></button><button class="btn btn-danger action-btn" data-action="reject" data-id="${sale.id}"><i class="fa-solid fa-times"></i></button></div>`;
            }
            
            let proofButton = sale.payment_proof_path ? `<a href="../${sale.payment_proof_path}" target="_blank" class="btn btn-sm btn-outline-info" title="Ver Comprobante"><i class="fa-solid fa-image"></i></a>` : '';

            const formatCurrency = (amount, currency) => new Intl.NumberFormat('es-CO', { style: 'currency', currency: currency, maximumFractionDigits: 0 }).format(amount);
            const totalDisplay = sale.currency_used 
                ? formatCurrency(sale.amount_in_currency, sale.currency_used)
                : `$${parseFloat(sale.total_amount).toLocaleString('es-CO')}`;

            // PASO 2: Se añade la nueva celda <td> para la Cédula
            tr.innerHTML = `
                <td>${sale.client_name}</td>
                <td>${sale.client_cedula || 'N/A'}</td>
                <td><small>${sale.client_email}<br>${sale.client_phone}</small></td>
                <td><small>${sale.numbers ? sale.numbers.split(',').join(', ') : 'N/A'}</small></td>
                <td><strong>${totalDisplay}</strong></td>
                <td>${proofButton}</td>
                <td>${new Date(sale.created_at).toLocaleString('es-CO')}</td>
                <td>${statusBadge}</td>
                <td class="btn-group btn-group-sm">
                    ${actionButtons}
                    <button class="btn btn-info view-details-btn" data-id="${sale.id}" title="Ver/Editar Detalles">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </td>`;
            salesTableBody.appendChild(tr);
        });
    } else {
        // PASO 3: Se actualiza también el colspan del mensaje cuando no hay ventas
        salesTableBody.innerHTML = '<tr><td colspan="9" class="text-center">No se encontraron ventas para esta rifa.</td></tr>';
    }
};

            // --- SECCIÓN 3: Funciones para Manejar Acciones (Originales y Nuevas) ---

            // Función original para aprobar/rechazar (sin cambios)
            const handleSaleAction = async (action, saleId) => {
                const confirmationText = action === 'approve' ? '¿Estás seguro de que quieres APROBAR esta venta?' : '¿Estás seguro de que quieres RECHAZAR esta venta?';
                if (!confirm(confirmationText)) return;
                const result = await apiCall(`${action}_sale`, 'POST', { sale_id: saleId });
                alert(result.message);
                if (result.success) {
                    loadAllData();
                }
            };

            // --- CÓDIGO ACTUALIZADO CON LA NUEVA LÓGICA DE COMPROBANTES ---
            const openSaleDetailsModal = async (saleId) => {
                currentEditingSaleId = saleId;
                modalContentContainer.classList.add('d-none'); // Oculta el contenido
                modalLoader.classList.remove('d-none'); // Muestra el spinner de carga
                saleDetailsModal.show();

                const result = await apiCall('get_sale_details', 'GET', { sale_id: saleId });

                if (result.success) {
                    const sale = result.sale;

                    // --- NUEVO: Lógica para construir la lista de comprobantes con miniaturas ---
                    let proofsHTML = '';
                    if (sale.all_proofs && sale.all_proofs.length > 0) {
                        sale.all_proofs.forEach((proof, index) => {
                            let proofPreview = '';
                            // Si el tipo de archivo es 'image', muestra una miniatura.
                            if (proof.type === 'image') {
                                proofPreview = `<a href="../${proof.file_path}" target="_blank"><img src="../${proof.file_path}" class="proof-thumbnail" alt="Miniatura"></a>`;
                            } else {
                            // Si es un PDF u otro archivo, muestra un ícono.
                                proofPreview = `<a href="../${proof.file_path}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-file-pdf"></i> Ver PDF</a>`;
                            }
                            
                            // Se genera el HTML para cada elemento de la lista.
                            proofsHTML += `
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>${proof.label} ${index > 0 ? '#' + index : ''}</span>
                                    ${proofPreview}
                                </li>
                            `;
                        });
                    } else {
                        proofsHTML = '<li class="list-group-item">No se han subido comprobantes.</li>';
                    }


                    // Lógica para el botón de WhatsApp (sin cambios)
                    let whatsappButtonHTML = '';
                    if (sale.whatsapp_message && sale.client_phone) {
                        let message = sale.whatsapp_message
                            .replace(/\[nombre-cliente\]/g, sale.client_name)
                            .replace(/\[numeros-cliente\]/g, sale.numbers_string)
                            .replace(/\[nombre-rifa\]/g, sale.raffle_name)
                            .replace(/\[pagina-qr\]/g, sale.ticket_url);
                        
                        const encodedMessage = encodeURIComponent(message);
                        const whatsappURL = `https://wa.me/${sale.client_phone_full}?text=${encodedMessage}`;
                        
                        whatsappButtonHTML = `<a href="${whatsappURL}" target="_blank" class="btn btn-success w-100"><i class="fab fa-whatsapp me-2"></i>Enviar Mensaje por WhatsApp</a>`;
                    } else {
                        whatsappButtonHTML = `<button class="btn btn-secondary w-100" disabled>WhatsApp no disponible (sin plantilla o teléfono)</button>`;
                    }
                    
                    // Se construye el formulario del modal, AHORA INCLUYENDO LA LISTA DE COMPROBANTES
                    modalContentContainer.innerHTML = `
                        <form id="edit-sale-form">
                            <div class="mb-3">
                                <label for="client_name" class="form-label">Nombre del Cliente</label>
                                <input type="text" class="form-control" id="client_name" name="client_name" value="${sale.client_name}" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="client_phone" class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" id="client_phone" name="client_phone" value="${sale.client_phone}" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="client_email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="client_email" name="client_email" value="${sale.client_email}" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="numbers" class="form-label">Números Asignados</label>
                                <textarea class="form-control" id="numbers" name="numbers" rows="3" placeholder="Ej: 001, 002, 123">${sale.numbers_string}</textarea>
                                <div class="form-text">Edita, añade o quita números separados por comas.</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Ticket Virtual</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" value="ticket.php?token=${sale.ticket_token}" readonly>
                                    <a href="../ticket.php?token=${sale.ticket_token}" target="_blank" class="btn btn-outline-secondary">Ver</a>
                                </div>
                            </div>
                        </form>
                        
                        <div class="mt-4">
                            <h6>Comprobantes de Pago Subidos</h6>
                            <ul class="list-group">
                                ${proofsHTML}
                            </ul>
                        </div>

                        <div class="mt-4">
                            ${whatsappButtonHTML}
                        </div>
                    `;
                } else {
                    modalContentContainer.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
                }
                modalLoader.classList.add('d-none');
                modalContentContainer.classList.remove('d-none');
            };


            // --- SECCIÓN 4: Event Listeners (Escuchadores de Eventos) ---

            // Listener para la tabla de ventas (MODIFICADO)
            salesTableBody.addEventListener('click', (e) => {
                const approveRejectButton = e.target.closest('.action-btn');
                const viewDetailsButton = e.target.closest('.view-details-btn');

                if (approveRejectButton) {
                    handleSaleAction(approveRejectButton.dataset.action, approveRejectButton.dataset.id);
                } else if (viewDetailsButton) {
                    openSaleDetailsModal(viewDetailsButton.dataset.id);
                }
            });
            const currencySwitcher = document.getElementById('currency-switcher');
if (currencySwitcher) {
    currencySwitcher.addEventListener('change', updateParticipationModal);
}
            
            // Listener original para los filtros (sin cambios)
            filterButtons.forEach(button => {
                button.addEventListener('click', () => {
                    filterButtons.forEach(btn => btn.classList.replace('btn-primary', 'btn-outline-primary'));
                    button.classList.replace('btn-outline-primary', 'btn-primary');
                    loadStats(button.dataset.filter);
                });
            });

            // NUEVO: Listener para el botón "Guardar Cambios" del modal
            saveChangesBtn.addEventListener('click', async () => {
                const form = document.getElementById('edit-sale-form');
                if (!form.checkValidity()) {
                    form.reportValidity();
                    return;
                }

                const formData = new FormData(form);
                const body = Object.fromEntries(formData.entries());
                body.sale_id = currentEditingSaleId;

                const result = await apiCall('update_sale_details', 'POST', body);
                alert(result.message);

                if (result.success) {
                    saleDetailsModal.hide();
                    loadAllData(); // Recarga toda la información del dashboard
                }
            });

            // --- SECCIÓN 5: Carga Inicial (Original) ---

            // Función original para cargar todo al iniciar (sin cambios)
            const loadAllData = () => {
                const activeFilter = document.querySelector('.filter-btn.btn-primary').dataset.filter;
                loadStats(activeFilter);
                loadSales();
            };

            loadAllData();
        }
    }

// --- REEMPLAZA ESTE BLOQUE COMPLETO EN TU ARCHIVO assets/js/admin.js ---
if (page === 'edit_vendor.php') {
    // --- Referencias a todos los elementos del DOM que vamos a controlar ---
    const vendorForm = document.getElementById('vendor-form');
    const vendorId = urlParams.get('id');
    const restrictCheckbox = document.getElementById('restrict_to_assigned_numbers');
    const raffleSelector = document.getElementById('assignment-raffle-selector');
    const manageNumbersBtn = document.getElementById('manage-numbers-btn');
    const assignmentModal = new bootstrap.Modal(document.getElementById('assignment-modal'));
    const assignmentSection = document.getElementById('assignment-section');

    /**
     * Función de notificaciones no intrusivas.
     * Se define aquí para estar disponible en todo el script.
     */
    const showToast = (message, title = 'Notificación', type = 'info') => {
        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
            toastContainer.style.zIndex = '1090'; // Z-index alto para que aparezca sobre el modal.
            document.body.appendChild(toastContainer);
        }
        const toastId = 'toast-' + Math.random().toString(36).substr(2, 9);
        const toastHTML = `<div id="${toastId}" class="toast" role="alert" aria-live="assertive" aria-atomic="true"><div class="toast-header"><strong class="me-auto text-${type === 'error' ? 'danger' : type}">${title}</strong><button type="button" class="btn-close" data-bs-dismiss="toast"></button></div><div class="toast-body">${message}</div></div>`;
        toastContainer.insertAdjacentHTML('beforeend', toastHTML);
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement, { delay: 3000 });
        toast.show();
        toastElement.addEventListener('hidden.bs.toast', () => toastElement.remove());
    };
    
    /**
     * Función que gestiona el estado (habilitado/deshabilitado) de los controles de asignación.
     */
    const updateAssignmentControlsState = () => {
        if (!restrictCheckbox) return;
        const isRestricted = restrictCheckbox.checked;
        raffleSelector.disabled = !isRestricted;
        manageNumbersBtn.disabled = !isRestricted || !raffleSelector.value;
        if (!isRestricted) {
            raffleSelector.value = "";
        }
    };

    // --- PARTE 1: Lógica del formulario principal del vendedor (SIN CAMBIOS) ---
    const initVendorForm = () => {
        const customFieldsContainer = document.getElementById('custom-fields-container');
        const addCustomFieldBtn = document.getElementById('add-custom-field-btn');
        const addCustomFieldRow = (key = '', value = '') => { const row = document.createElement('div'); row.className = 'input-group mb-2 custom-field-row'; row.innerHTML = `<input type="text" name="custom_fields_keys[]" class="form-control" placeholder="Nombre del campo" value="${key}"><input type="text" name="custom_fields_values[]" class="form-control" placeholder="Valor del campo" value="${value}"><button class="btn btn-outline-danger remove-custom-field-btn" type="button">X</button>`; if (customFieldsContainer) customFieldsContainer.appendChild(row); };
        if (addCustomFieldBtn) addCustomFieldBtn.addEventListener('click', () => addCustomFieldRow());
        if (customFieldsContainer) customFieldsContainer.addEventListener('click', (e) => { if (e.target.classList.contains('remove-custom-field-btn')) { e.target.closest('.custom-field-row').remove(); } });
        const loadVendorDetails = async () => { if (!vendorId) return; const result = await apiCall('get_vendor_details', 'GET', { id: vendorId }); if (result.success && result.vendor) { const vendor = result.vendor; document.getElementById('first_name').value = vendor.first_name; document.getElementById('last_name').value = vendor.last_name; document.getElementById('email').value = vendor.email; document.getElementById('phone').value = vendor.phone || ''; document.getElementById('username').value = vendor.username; document.getElementById('unique_code').value = vendor.unique_code; document.getElementById('status').value = vendor.status; document.getElementById('commission_type').value = vendor.commission_type || ''; document.getElementById('commission_value').value = vendor.commission_value || ''; if (restrictCheckbox) { restrictCheckbox.checked = parseInt(vendor.restrict_to_assigned_numbers) === 1; } if(vendor.custom_fields) { for (const key in vendor.custom_fields) { addCustomFieldRow(key, vendor.custom_fields[key]); } } updateAssignmentControlsState(); } else { alert('Error: No se pudieron cargar los datos del vendedor.'); } };
        vendorForm.addEventListener('submit', async (e) => { e.preventDefault(); const formData = new FormData(vendorForm); if (!formData.has('restrict_to_assigned_numbers')) { formData.append('restrict_to_assigned_numbers', '0'); } const result = await apiCall('save_vendor', 'POST', formData); if (result.success) { alert(result.message); window.location.href = 'vendors.php'; } else { alert(`Error: ${result.message}`); } });
        if (vendorId) { loadVendorDetails(); }
    };

    // --- PARTE 2: Lógica del modal de asignación (VERSIÓN FINAL Y DEFINITIVA) ---
    const initAssignmentTool = () => {
        if (!vendorId) {
            if (assignmentSection) assignmentSection.style.display = 'none';
            return;
        }
        if (assignmentSection) assignmentSection.style.display = 'block';

        const modalTitle = document.getElementById('assignment-modal-title');
        const gridContainer = document.getElementById('assignment-grid');
        const gridLoader = document.getElementById('assignment-grid-loader');
        const manualTab = new bootstrap.Tab(document.getElementById('manual-tab'));
        
        // SOLUCIÓN DEFINITIVA (Error 'innerHTML of null'): Creamos el contenedor dinámicamente.
        let randomResultsContainer;
        const randomPanel = document.getElementById('random-panel');
        if (randomPanel) {
            randomResultsContainer = document.createElement('div');
            randomResultsContainer.className = 'mt-3 d-flex flex-wrap gap-2 justify-content-center';
            randomPanel.appendChild(randomResultsContainer);
        }
        
        // MEJORA UX: Añadimos el contador de seleccionados.
        const selectedCounter = document.createElement('span');
        selectedCounter.className = 'fw-bold me-auto';
        const modalFooter = document.querySelector('#assignment-modal .modal-footer');
        if (modalFooter && !modalFooter.querySelector('.fw-bold')) {
            modalFooter.insertBefore(selectedCounter, modalFooter.firstChild);
        }

        let allNumbersData = [];
        let selectedNumberIds = new Set();

        restrictCheckbox.addEventListener('change', updateAssignmentControlsState);
        raffleSelector.addEventListener('change', updateAssignmentControlsState);
        
        const updateSelectedCounter = () => {
            selectedCounter.textContent = `Total Seleccionados: ${selectedNumberIds.size}`;
        };

        const renderGrid = () => {
            gridContainer.innerHTML = '';
            selectedNumberIds.clear();
            const fragment = document.createDocumentFragment();
            allNumbersData.forEach(num => {
                const box = document.createElement('div');
                box.className = 'number-box ' + num.status;
                box.dataset.numberId = num.number_id;
                box.textContent = num.number_value;
                if (num.status === 'assigned_to_current') {
                    selectedNumberIds.add(num.number_id);
                    box.classList.add('selected');
                }
                fragment.appendChild(box);
            });
            gridContainer.appendChild(fragment);
            updateSelectedCounter();
        };

        manageNumbersBtn.addEventListener('click', async () => {
            const raffleId = raffleSelector.value;
            if (!raffleId) return;
            if (randomResultsContainer) randomResultsContainer.innerHTML = '';
            const raffleName = raffleSelector.options[raffleSelector.selectedIndex].text;
            modalTitle.textContent = `Gestionar Números para "${raffleName}"`;
            assignmentModal.show();
            gridLoader.style.display = 'block';
            gridContainer.innerHTML = '';
            const result = await apiCall('get_assignment_data', 'GET', { raffle_id: raffleId, vendor_id: vendorId });
            gridLoader.style.display = 'none';
            if (result.success) {
                allNumbersData = result.numbers;
                renderGrid();
            } else {
                alert('Error: ' + result.message);
            }
        });

        gridContainer.addEventListener('click', (e) => {
            const box = e.target.closest('.number-box');
            if (!box || box.classList.contains('sold') || box.classList.contains('assigned_to_other')) {
                return;
            }
            const numberId = box.dataset.numberId;
            if (selectedNumberIds.has(numberId)) {
                selectedNumberIds.delete(numberId);
            } else {
                selectedNumberIds.add(numberId);
            }
            box.classList.toggle('selected');
            updateSelectedCounter();
        });
        
        document.getElementById('save-assignments-btn').addEventListener('click', async () => {
            const raffleId = raffleSelector.value;
            const body = new FormData();
            body.append('raffle_id', raffleId);
            body.append('vendor_id', vendorId);
            selectedNumberIds.forEach(id => body.append('number_ids[]', id));
            const result = await apiCall('save_vendor_assignments', 'POST', body);
            alert(result.message);
            if (result.success) {
                assignmentModal.hide();
            }
        });

        const updateGridVisuals = () => {
            document.querySelectorAll('#assignment-grid .number-box').forEach(box => {
                if (selectedNumberIds.has(box.dataset.numberId)) {
                    box.classList.add('selected');
                } else {
                    box.classList.remove('selected');
                }
            });
            updateSelectedCounter();
        };
    
        document.getElementById('assign-by-range-btn').addEventListener('click', () => {
            const start = document.getElementById('range-start').value;
            const end = document.getElementById('range-end').value;
            if (start === '' || end === '') {
                alert('Por favor, introduce un rango válido.'); return;
            }
            let count = 0;
            allNumbersData.forEach(num => {
                if (num.number_value >= start && num.number_value <= end) {
                    if (!selectedNumberIds.has(num.number_id)) {
                       selectedNumberIds.add(num.number_id);
                       count++;
                    }
                }
            });
            updateGridVisuals();
            showToast(`${count} número(s) nuevo(s) han sido añadidos a la selección.`, 'Éxito', 'success');
            manualTab.show();
        });

        document.getElementById('assign-random-btn').addEventListener('click', () => {
            const quantity = parseInt(document.getElementById('random-quantity').value, 10);
            if (isNaN(quantity) || quantity <= 0) {
                alert('Introduce una cantidad válida.'); return;
            }
            const availableForRandom = allNumbersData.filter(num => !selectedNumberIds.has(num.number_id));
            if (availableForRandom.length < quantity) {
                alert(`Solo quedan ${availableForRandom.length} números disponibles.`); return;
            }
            availableForRandom.sort(() => 0.5 - Math.random());
            if (randomResultsContainer) randomResultsContainer.innerHTML = '<h6>Números recién seleccionados:</h6>';
            for (let i = 0; i < quantity; i++) {
                const selectedNum = availableForRandom[i];
                selectedNumberIds.add(selectedNum.number_id);
                const badge = document.createElement('span');
                badge.className = 'badge bg-info text-dark';
                badge.textContent = selectedNum.number_value;
                if (randomResultsContainer) randomResultsContainer.appendChild(badge);
            }
            updateGridVisuals();
            showToast(`${quantity} número(s) aleatorio(s) han sido añadidos a la selección.`, 'Éxito', 'success');
        });
        
        // SOLUCIÓN (Bug de pérdida visual): Refresca la cuadrícula cuando vuelves a la pestaña manual.
        document.getElementById('manual-tab').addEventListener('shown.bs.tab', () => {
            updateGridVisuals();
        });
        
        updateAssignmentControlsState(); // Llamada inicial
    };

    // Inicializar ambas partes de la página.
    initVendorForm();
    initAssignmentTool();
}
    // --- INICIO DE NUEVO CÓDIGO PARA payouts.php ---
    if (page === 'payouts.php') {
        const payoutsTableBody = document.getElementById('payouts-table-body');
        const payoutModal = new bootstrap.Modal(document.getElementById('payout-modal'));
        const vendorNameSpan = document.getElementById('vendor-name-modal');
        const payoutVendorIdInput = document.getElementById('payout-vendor-id');
        const savePayoutBtn = document.getElementById('save-payout-btn');
        const payoutForm = document.getElementById('payout-form');

        const formatCurrency = (amount) => new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(amount);

        // Función para cargar la tabla de saldos de los vendedores
        const loadPayouts = async () => {
            payoutsTableBody.innerHTML = '<tr><td colspan="5" class="text-center">Cargando...</td></tr>';
            // Reutilizamos la función que ya obtiene los datos de los vendedores y sus saldos
            const result = await apiCall('get_vendors_list', 'GET');

            if (result.success && result.vendors) {
                payoutsTableBody.innerHTML = '';
                result.vendors.forEach(vendor => {
                    const tr = document.createElement('tr');
                    const canPay = parseFloat(vendor.balance) > 0;
                    tr.innerHTML = `
                        <td>${vendor.first_name} ${vendor.last_name}</td>
                        <td><strong>${formatCurrency(vendor.balance)}</strong></td>
                        <td>${formatCurrency(vendor.pending_commissions)}</td>
                        <td>$${new Intl.NumberFormat('es-CO').format(Math.abs(parseFloat(vendor.balance) - parseFloat(vendor.pending_commissions)))}</td>
                        <td>
                            <button class="btn btn-sm btn-success register-payout-btn" 
                                    data-vendor-id="${vendor.id}" 
                                    data-vendor-name="${vendor.first_name} ${vendor.last_name}"
                                    ${canPay ? '' : 'disabled'}>
                                <i class="fa-solid fa-money-bill-wave me-1"></i> Registrar Pago
                            </button>
                        </td>
                    `;
                    payoutsTableBody.appendChild(tr);
                });
            } else {
                payoutsTableBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error al cargar datos.</td></tr>';
            }
        };
        
        // Listener para abrir el modal al hacer clic en "Registrar Pago"
        payoutsTableBody.addEventListener('click', (e) => {
            const payoutBtn = e.target.closest('.register-payout-btn');
            if (payoutBtn) {
                const vendorId = payoutBtn.dataset.vendorId;
                const vendorName = payoutBtn.dataset.vendorName;

                vendorNameSpan.textContent = vendorName;
                payoutVendorIdInput.value = vendorId;
                payoutForm.reset(); // Limpiamos el formulario
                payoutModal.show();
            }
        });

        // Listener para guardar el pago desde el modal
        savePayoutBtn.addEventListener('click', async () => {
            const formData = new FormData(payoutForm);
            
            savePayoutBtn.disabled = true;
            savePayoutBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Registrando...';

            const result = await apiCall('register_payout', 'POST', formData);
            alert(result.message);

            if (result.success) {
                payoutModal.hide();
                loadPayouts(); // Recargamos la tabla para ver el saldo actualizado
            }
            
            savePayoutBtn.disabled = false;
            savePayoutBtn.innerHTML = 'Confirmar Pago';
        });

        loadPayouts(); // Carga inicial de datos
    }
    // --- FIN DE NUEVO CÓDIGO ---

// Reemplaza el bloque if (page === 'reports.php') completo en assets/js/admin.js

if (page === 'reports.php') {
    const loader = document.getElementById('reports-loader');
    const content = document.getElementById('reports-content');
    const raffleFilter = document.getElementById('raffle-filter');
    
    // Referencias a los KPIs
    const kpiRevenue = document.getElementById('kpi-revenue');
    const kpiTickets = document.getElementById('kpi-tickets');
    const kpiSales = document.getElementById('kpi-sales');
    
    // Referencias para el gráfico y la nueva lista de texto
    const chartCanvas = document.getElementById('revenue-chart');
    const revenueList = document.getElementById('revenue-by-currency-list');
    let revenueChart = null;
    
    const formatCurrency = (amount, currency) => new Intl.NumberFormat('es-CO', { style: 'currency', currency: currency, maximumFractionDigits: 0 }).format(amount);

    // <-- MEJORA: Inicializamos las dos DataTables para los rankings
    const topTicketsTable = new DataTable('#top-buyers-tickets-table', {
        columns: [ {title: '#'}, {title: 'Cliente'}, {title: 'Boletos Comprados'} ],
        responsive: true, language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        order: [[ 2, "desc" ]] // Ordena por la columna de boletos
    });
    const topValueTable = new DataTable('#top-buyers-value-table', {
        columns: [ {title: '#'}, {title: 'Cliente'}, {title: 'Valor Total'} ],
        responsive: true, language: { url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        order: [[ 2, "desc" ]] // Ordena por la columna de valor
    });

    const loadReportsData = async (raffleId = 'all') => {
        loader.classList.remove('d-none');
        content.classList.add('d-none');

        const result = await apiCall('get_reports_data', 'POST', {raffle_id: raffleId});
        loader.classList.add('d-none');
        
        if (result.success) {
            // 1. Poblar KPIs
            const defaultCurrencyForTotal = result.top_by_value.length > 0 ? result.top_by_value[0].default_currency : 'COP';
            kpiRevenue.textContent = formatCurrency(result.kpis.total_revenue, defaultCurrencyForTotal);
            kpiTickets.textContent = result.kpis.total_tickets_sold;
            kpiSales.textContent = result.kpis.total_sales;

            // 2. Construir el gráfico Y la lista de texto de ingresos
            revenueList.innerHTML = '';
            if (revenueChart) revenueChart.destroy();
            
            if (result.revenue_by_currency.length > 0) {
                const chartData = {
                    labels: result.revenue_by_currency.map(item => item.currency_used),
                    datasets: [{
                        data: result.revenue_by_currency.map(item => item.total),
                        backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#0dcaf0'],
                        hoverOffset: 4
                    }]
                };
                revenueChart = new Chart(chartCanvas, { type: 'doughnut', data: chartData });
                
                // <-- MEJORA: Poblar la lista de texto para mayor claridad
                result.revenue_by_currency.forEach(item => {
                    const div = document.createElement('div');
                    div.className = 'd-flex justify-content-between align-items-center border-bottom py-2';
                    div.innerHTML = `<span>Ingresos en <strong>${item.currency_used}</strong></span> <span class="badge bg-success rounded-pill fs-6">${formatCurrency(item.total, item.currency_used)}</span>`;
                    revenueList.appendChild(div);
                });
            } else {
                revenueList.innerHTML = '<p class="text-muted text-center">No hay ingresos registrados.</p>';
            }

            // 3. Poblar tabla de Top Compradores (Boletos)
            topTicketsTable.clear();
            result.top_by_tickets.forEach((item, index) => {
                topTicketsTable.row.add([index + 1, item.client_name, item.ticket_count]);
            });
            topTicketsTable.draw();
            
            // <-- MEJORA: Poblar la nueva tabla de Top Compradores (Valor)
            topValueTable.clear();
            result.top_by_value.forEach((item, index) => {
                topValueTable.row.add([index + 1, item.client_name, formatCurrency(item.total_spent, item.default_currency)]);
            });
            topValueTable.draw();
            
            content.classList.remove('d-none');
        } else {
            content.innerHTML = `<div class="alert alert-danger">${result.message}</div>`;
            content.classList.remove('d-none');
        }
    };

       // Función para cargar las rifas en el selector de filtro
        const loadRaffleFilter = async () => {
            const result = await apiCall('get_all_raffles_for_select', 'GET');
            if (result.success && result.raffles) {
                result.raffles.forEach(raffle => {
                    const option = new Option(raffle.name, raffle.id);
                    raffleFilter.add(option);
                });
            }
        };
    raffleFilter.addEventListener('change', () => loadReportsData(raffleFilter.value));
    loadRaffleFilter();
    loadReportsData();
}



    /**
     * Función genérica para llamadas API desde el panel de admin.
     */
    async function apiCall(action, method = 'POST', body = {}) {
        try {
            let url = `../ajax.php`;
            const options = { method: method.toUpperCase() };

            if (options.method === 'GET') {
                const params = new URLSearchParams(body);
                params.append('action', action);
                url = `${url}?${params.toString()}`;
            } else {
                // Utiliza FormData para manejar correctamente los archivos y otros campos
                // `body` podría ser un objeto o una instancia de FormData
                const isFormData = body instanceof FormData;
                const finalBody = isFormData ? body : new URLSearchParams(body);
                if (!isFormData) {
                    finalBody.append('action', action);
                    options.headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
                } else {
                    finalBody.append('action', action);
                    // No establecer Content-Type para FormData, el navegador lo hace automáticamente
                }

                options.body = finalBody;
            }
            
            const response = await fetch(url, options);
            if (!response.ok) throw new Error(`Error HTTP: ${response.status}`);
            return await response.json();
        } catch (error) {
            console.error('Admin API Error:', error);
            alert('Error de comunicación con el servidor.');
            return { success: false, message: 'Error de red.' };
        }
    }
});