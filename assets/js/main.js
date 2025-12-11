// File: assets/js/main.js (Versión con Paginación Compacta Aplicada)

/**
 * Valida el campo de teléfono, mostrando ayuda para Venezuela
 * y limitando la longitud a 10 dígitos.
 */
const handlePhoneValidation = () => {
    const countrySelect = document.querySelector('#phone-input-container select[name="country_code"]');
    const phoneInput = document.querySelector('#phone-input-container input[name="phone"]');
    const helperText = document.getElementById('phone-helper-text');

    // Si no se usan prefijos de país (o los elementos no existen), no hacemos nada.
    if (!countrySelect || !phoneInput || !helperText) {
        return;
    }

    // Función que actualiza la UI y las validaciones
    const updateValidationRules = () => {
        if (countrySelect.value === '58') { // '58' es el código de Venezuela
            helperText.style.display = 'block'; // Muestra el mensaje de ayuda
            phoneInput.setAttribute('maxlength', '10'); // Limita a 10 dígitos
            phoneInput.setAttribute('pattern', '\\d{10}'); // Patrón HTML5 para 10 dígitos exactos
        } else {
            helperText.style.display = 'none'; // Oculta el mensaje
            phoneInput.removeAttribute('maxlength'); // Quita el límite
            phoneInput.removeAttribute('pattern'); // Quita el patrón
        }
    };

    // Añadimos un listener al SELECT. Cada vez que cambie de país, se ejecuta la validación.
    countrySelect.addEventListener('change', updateValidationRules);

    // Añadimos un listener al INPUT para forzar solo números y aplicar el maxlength en tiempo real
    phoneInput.addEventListener('input', (e) => {
        // Elimina cualquier caracter que no sea un número
        let cleanedValue = e.target.value.replace(/[^0-9]/g, '');

        // Si es Venezuela y se excede de 10, corta el string
        if (countrySelect.value === '58' && cleanedValue.length > 10) {
            cleanedValue = cleanedValue.slice(0, 10);
        }
        
        e.target.value = cleanedValue;
    });

    // Ejecutamos la función una vez al inicio, por si Venezuela está seleccionado por defecto.
    updateValidationRules();
};


document.addEventListener('DOMContentLoaded', () => {
    /**
     * Diccionario para traducir códigos de moneda a nombres amigables.
     */
    const currencyFriendlyNames = {
        "COP": "Peso Colombiano",
        "USD": "Dólar Americano",
        "VES": "Bolívares",
        "EUR": "Euro",
        "MXN": "Peso Mexicano",
        "CLP": "Peso Chileno"
    };

    // --- Funciones de ayuda para Cookies (Referidos) ---
    const setCookie = (name, value, days) => {
        let expires = "";
        if (days) {
            const date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "") + expires + "; path=/";
    };

    const getCookie = (name) => {
        const nameEQ = name + "=";
        const ca = document.cookie.split(';');
        for (let i = 0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) == ' ') c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
        }
        return null;
    };

    // --- Estado de la Aplicación ---
    let allNumbers = [],
        selectedNumbers = new Set(),
        raffleConfig = {},
        currentPage = 1;
    const ITEMS_PER_PAGE = 500;
    // <-- CAMBIO: Se eliminaron las variables 'RANGE_SIZE' y 'currentRange' de la paginación antigua.

    const urlParams = new URLSearchParams(window.location.search);
    const raffleId = urlParams.get('id');

    if (!raffleId) {
        console.error("No se encontró el ID de la rifa en la URL.");
        return;
    }

    // --- Referencias a elementos del DOM ---
    const numberGrid = document.getElementById('number-grid');
    const fab = document.getElementById('floating-action-button');
    const fabButton = document.getElementById('fab-button');
    const selectedCountSpan = document.getElementById('selected-count');
    const participationForm = document.getElementById('participation-form');
    const modalSelectedNumbers = document.getElementById('modal-selected-numbers');
    const modalTotalValue = document.getElementById('modal-total-value');
    const minPurchaseInfo = document.getElementById('min-purchase-info');
    const randomButton = document.getElementById('random-button');
    const luckModalSelectedNumbers = document.getElementById('luck-modal-selected-numbers');
    const luckModalTakeNumbers = document.getElementById('luck-modal-take-numbers');
    const searchInput = document.getElementById('search-input');
    const searchResult = document.getElementById('search-result');
    // <-- CAMBIO: Se eliminaron las referencias al DOM de la paginación antigua (rangePaginationContainer, paginationContainer, etc.).
    const newPaginationContainer = document.getElementById('new-pagination-container'); // <-- CAMBIO: Se añadió la referencia al nuevo contenedor de paginación.

    // --- Lógica Principal y de UI ---
    const apiCall = async (action, body = {}) => {
        try {
            const formData = new URLSearchParams();
            formData.append('action', action);
            formData.append('raffle_id', raffleId);
            for (const key in body) {
                if (Array.isArray(body[key])) {
                    body[key].forEach(value => formData.append(key + '[]', value));
                } else {
                    formData.append(key, body[key]);
                }
            }
            const response = await fetch('ajax.php', {
                method: 'POST',
                body: formData
            });
            if (!response.ok) throw new Error(`Error HTTP: ${response.status}`);
            return await response.json();
        } catch (error) {
            console.error('Error en llamada API:', error);
            showToast('Error de conexión con el servidor.', 'Error de Red', 'error');
            return {
                success: false,
                message: 'Error de red.'
            };
        }
    };

    const toastElement = document.getElementById('liveToast');
    const toast = new bootstrap.Toast(toastElement);
    const showToast = (message, title = 'Notificación', type = 'info') => {
        document.getElementById('toast-title').textContent = title;
        document.getElementById('toast-body').innerHTML = message;
        toastElement.className = 'toast';
        toastElement.classList.add(type);
        toast.show();
    };

    const fetchAndDisplayNumbers = async () => {
        const urlParamsRef = new URLSearchParams(window.location.search);
        const refCode = urlParamsRef.get('ref');
        if (refCode) {
            setCookie('vendor_ref_code', refCode, 7);
        }

        numberGrid.innerHTML = '<div class="spinner-container"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted">Cargando...</p></div>';

        const data = await apiCall('get_numbers');

        if (data.success && data.numbers) {
            allNumbers = data.numbers;
            raffleConfig = data.raffle;
            raffleConfig.min_purchase = parseInt(raffleConfig.min_purchase) || 1;
            minPurchaseInfo.textContent = raffleConfig.min_purchase > 1 ? `Mínimo de compra: ${raffleConfig.min_purchase} boletos.` : '';

            selectedNumbers.clear();
            allNumbers.forEach(num => {
                if (num.status === 'selected') selectedNumbers.add(num.number_value);
            });

            const searchTermInputModal = document.getElementById('search_term_modal');
            const modalDescription = document.querySelector('#checkTicketsModal .modal-body p');
            if (searchTermInputModal && modalDescription) {
                let placeholderText = 'Teléfono o Email';
                let descriptionText = 'Ingresa el dato con el que realizaste la compra para ver tus números.';
                switch (raffleConfig.search_by_field) {
                    case 'phone':
                        placeholderText = 'Número de Teléfono';
                        descriptionText = 'Ingresa el número de teléfono que usaste en tu compra.';
                        break;
                    case 'email':
                        placeholderText = 'Correo Electrónico';
                        descriptionText = 'Ingresa el correo electrónico que usaste en tu compra.';
                        break;
                }
                searchTermInputModal.placeholder = placeholderText;
                modalDescription.textContent = descriptionText;
            }

            const phoneInputContainer = document.getElementById('phone-input-container');
            if (phoneInputContainer) {
                if (!raffleConfig.enabled_countries) {
                    phoneInputContainer.innerHTML = `<input type="tel" class="form-control" name="phone" placeholder="Teléfono" required>`;
                } else {
                    try {
                        const countryData = {
                            
                            "VE": { name: "Venezuela", prefix: "58" },
                            "CO": { name: "Colombia", prefix: "57" },
                            "MX": { name: "México", prefix: "52" },
                            "US": { name: "EE.UU.", prefix: "1" },
                            "ES": { name: "España", prefix: "34" },
                            "EC": { name: "Ecuador", prefix: "593" },
                            "PE": { name: "Perú", prefix: "51" },
                            "CL": { name: "Chile", prefix: "56" }
                        };
                        const enabledCodes = JSON.parse(raffleConfig.enabled_countries);
                        if (Array.isArray(enabledCodes) && enabledCodes.length > 0) {
                            let optionsHTML = '';
                            enabledCodes.forEach(code => {
                                const country = countryData[code];
                                if (country) {
                                    optionsHTML += `<option value="${country.prefix}">${country.name} (+${country.prefix})</option>`;
                                }
                            });
                            phoneInputContainer.innerHTML = `
                                <div class="input-group">
                                    <select class="form-select" name="country_code" style="max-width: 120px;">${optionsHTML}</select>
                                    <input type="tel" class="form-control" name="phone" placeholder="Número de telefono" required>
                                </div>
                            `;
                        } else {
                            phoneInputContainer.innerHTML = `<input type="tel" class="form-control" name="phone" placeholder="Teléfono" required>`;
                        }
                    } catch (e) {
                        console.error("Error al procesar países habilitados:", e);
                        phoneInputContainer.innerHTML = `<input type="tel" class="form-control" name="phone" placeholder="Teléfono" required>`;
                    }
                }
                
                // INICIO DE LA MODIFICACIÓN
                // Llamamos a nuestra nueva función justo después de crear los campos.
                handlePhoneValidation(); 
                // FIN DE LA MODIFICACIÓN
            }

            const customFieldsContainer = document.getElementById('custom-fields-container');
            customFieldsContainer.innerHTML = '';
            if (raffleConfig.custom_fields) {
                try {
                    const fields = raffleConfig.custom_fields;
                    if (Array.isArray(fields)) {
                        fields.forEach(field => {
                            const isRequired = field.required ? 'required' : '';
                            const fieldHTML = `
                                <div class="mb-3">
                                    <label for="custom_${field.name}" class="form-label">${field.label}${isRequired ? ' *' : ''}</label>
                                    <input type="${field.type}" class="form-control" id="custom_${field.name}" name="custom_fields[${field.name}]" ${isRequired}>
                                </div>
                            `;
                            customFieldsContainer.insertAdjacentHTML('beforeend', fieldHTML);
                        });
                    }
                } catch (e) {
                    console.error("Error al renderizar campos personalizados:", e);
                }
            }

            // <-- CAMBIO: Se reemplazan las llamadas a 'setupRangePagination' y 'updateForRange' por una sola llamada a 'renderPage(1)' para iniciar la nueva paginación.
            renderPage(1);
            updateProgress();
            updateFab();
        } else {
            numberGrid.innerHTML = `<p class="text-center text-muted p-5">No hay números disponibles para esta rifa.</p>`;
        }
    };

    // <-- CAMBIO: Se AÑADE la nueva función para controlar la paginación compacta.
    const updatePaginationControls = () => {
        if (!newPaginationContainer || !allNumbers.length) {
            newPaginationContainer.innerHTML = '';
            return;
        }

        const totalPages = Math.ceil(allNumbers.length / ITEMS_PER_PAGE);

        if (totalPages <= 1) {
            newPaginationContainer.innerHTML = '';
            return;
        }

        newPaginationContainer.innerHTML = `
            <button id="pagination-first" class="btn btn-primary btn-circle" title="Primera Página">
                <i class="fa-solid fa-angles-left"></i>
            </button>
            <button id="pagination-prev" class="btn btn-primary btn-circle" title="Página Anterior">
                <i class="fa-solid fa-angle-left"></i>
            </button>
            <span class="pagination-info fw-bold text-muted">
                Pag: ${currentPage}/${totalPages}
            </span>
            <button id="pagination-next" class="btn btn-primary btn-circle" title="Página Siguiente">
                <i class="fa-solid fa-angle-right"></i>
            </button>
            <button id="pagination-last" class="btn btn-primary btn-circle" title="Última Página">
                <i class="fa-solid fa-angles-right"></i>
            </button>
        `;

        document.getElementById('pagination-first').disabled = currentPage === 1;
        document.getElementById('pagination-prev').disabled = currentPage === 1;
        document.getElementById('pagination-next').disabled = currentPage === totalPages;
        document.getElementById('pagination-last').disabled = currentPage === totalPages;

        document.getElementById('pagination-first').addEventListener('click', () => {
            if (currentPage !== 1) renderPage(1);
        });
        document.getElementById('pagination-prev').addEventListener('click', () => {
            if (currentPage > 1) renderPage(currentPage - 1);
        });
        document.getElementById('pagination-next').addEventListener('click', () => {
            if (currentPage < totalPages) renderPage(currentPage + 1);
        });
        document.getElementById('pagination-last').addEventListener('click', () => {
            if (currentPage !== totalPages) renderPage(totalPages);
        });
    };

    const renderPage = (page) => {
        currentPage = page;
        numberGrid.innerHTML = '';
        const start = (page - 1) * ITEMS_PER_PAGE;
        const end = start + ITEMS_PER_PAGE;
        const pageNumbers = allNumbers.slice(start, end);
        const fragment = document.createDocumentFragment();
        pageNumbers.forEach(num => {
            const box = document.createElement('div');
            box.className = 'number-box';
            box.dataset.number = num.number_value;
            box.textContent = num.number_value;
            updateBoxStatus(box, num.status);
            fragment.appendChild(box);
        });
        numberGrid.appendChild(fragment);
        // <-- CAMBIO: Se AÑADE la llamada para actualizar los controles de paginación cada vez que se renderiza una página. Se elimina 'updateActiveSubPageLink()'.
        updatePaginationControls();
    };

    const updateBoxStatus = (box, status) => {
        box.classList.remove('available', 'selected', 'reserved', 'sold');
        box.classList.add(status);
    };

    const deselectNumberAndUpdateUI = async (numberValue) => {
        const result = await apiCall('deselect_number', {
            number: numberValue
        });
        if (result.success) {
            selectedNumbers.delete(numberValue);
            const numberData = allNumbers.find(n => n.number_value === numberValue);
            if (numberData) numberData.status = 'available';
            const boxOnGrid = numberGrid.querySelector(`.number-box[data-number="${numberValue}"]`);
            if (boxOnGrid) {
                updateBoxStatus(boxOnGrid, 'available');
            }
            updateFab();
            updateLuckModalNumbers();
            updateParticipationModal();
            showToast(`Número ${numberValue} liberado.`, 'Deseleccionado', 'info');
        }
    };

    const handleNumberClick = async (e) => {
        const box = e.target.closest('.number-box');
        if (!box) return;
        const numberValue = box.dataset.number;
        const isSelected = box.classList.contains('selected');
        if (isSelected) {
            await deselectNumberAndUpdateUI(numberValue);
        } else {
            if (!box.classList.contains('available')) return;
            const result = await apiCall('select_number', {
                number: numberValue
            });
            if (result.success) {
                selectedNumbers.add(numberValue);
                updateBoxStatus(box, 'selected');
                const numberData = allNumbers.find(n => n.number_value === numberValue);
                if (numberData) numberData.status = 'selected';
                showToast(`Número ${numberValue} seleccionado.`, 'Seleccionado', 'success');
                updateFab();
                updateLuckModalNumbers();
                updateParticipationModal();
            } else {
                showToast(result.message, 'Error', 'error');
                box.classList.remove('available');
                box.classList.add('reserved');
            }
        }
    };

    const handleFormSubmit = async (e) => {
        e.preventDefault();
        if (selectedNumbers.size < raffleConfig.min_purchase) {
            showToast(`Debes tener al menos ${raffleConfig.min_purchase} boletos para continuar.`, 'Mínimo de Compra', 'error');
            return;
        }
        const formData = new FormData(e.target);
        formData.append('action', 'submit_participation');
        formData.append('raffle_id', raffleId);

        const activePaymentIcon = document.querySelector('.payment-icon.active');
        if (activePaymentIcon && activePaymentIcon.dataset.currency) {
            formData.append('currency_used', activePaymentIcon.dataset.currency);
        } else {
            formData.append('currency_used', raffleConfig.currency);
        }

        const numbersArray = Array.from(selectedNumbers);
        numbersArray.forEach(num => formData.append('numbers[]', num));

        const vendorRefCode = getCookie('vendor_ref_code');
        if (vendorRefCode) {
            formData.append('ref_code', vendorRefCode);
        }

        const response = await fetch('ajax.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.success && result.ticket_token) {
            window.location.href = `ticket.php?token=${result.ticket_token}`;
        } else {
            showToast(result.message || 'Ocurrió un error inesperado.', 'Error de Envío', 'error');
            const submitButton = e.target.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.innerHTML = 'Aceptar y Continuar';
            }
        }
    };

    const handleRandomClick = async () => {
        const result = await apiCall('select_number', {
            number: 'random'
        });
        if (result.success) {
            const newNumber = result.number;
            selectedNumbers.add(newNumber);
            const numberData = allNumbers.find(n => n.number_value === newNumber);
            if (numberData) numberData.status = 'selected';
            updateFab();
            updateLuckModalNumbers();
            const boxOnGrid = numberGrid.querySelector(`.number-box[data-number="${newNumber}"]`);
            if (boxOnGrid) updateBoxStatus(boxOnGrid, 'selected');
            showToast(`Número aleatorio ${newNumber} seleccionado.`, '¡Suerte!', 'success');
        } else {
            showToast(result.message || 'No hay números disponibles.', 'Sin Suerte', 'error');
        }
    };

    const updateLuckModalNumbers = () => {
        if (!luckModalSelectedNumbers) return;
        luckModalSelectedNumbers.innerHTML = '';
        const numbersArray = Array.from(selectedNumbers).sort((a, b) => parseInt(a) - parseInt(b));
        numbersArray.forEach(num => {
            const badge = document.createElement('span');
            badge.className = 'badge bg-primary d-flex align-items-center';
            badge.innerHTML = `<span>${num}</span><button type="button" class="btn-close btn-close-white ms-2" data-number="${num}" style="font-size: 0.6em;"></button>`;
            luckModalSelectedNumbers.appendChild(badge);
        });
    };

    const handleSearch = () => {
        if (!searchResult || !searchInput) return;
        const digits = raffleConfig.digits || 4;
        if (searchInput.value.length < digits) {
            searchResult.innerHTML = '';
            return;
        }
        const query = searchInput.value.padStart(digits, '0');
        const numberData = allNumbers.find(n => n.number_value === query);
        searchResult.innerHTML = '';
        if (numberData) {
            let statusText = '',
                statusClass = '',
                buttonHTML = '';
            let currentStatus = numberData.status;
            if (selectedNumbers.has(query)) currentStatus = 'selected';
            switch (currentStatus) {
                case 'available':
                    statusText = 'Disponible';
                    statusClass = 'success';
                    buttonHTML = `<button class="btn btn-sm btn-success take-searched-number" data-number="${query}">Tomar</button>`;
                    break;
                case 'selected':
                    statusText = 'Seleccionado por ti';
                    statusClass = 'primary';
                    buttonHTML = `<button class="btn btn-sm btn-danger deselect-searched-number" data-number="${query}">Liberar</button>`;
                    break;
                default:
                    statusText = 'No Disponible';
                    statusClass = 'secondary';
                    break;
            }
            searchResult.innerHTML = `<div class="alert alert-${statusClass} search-result-box"><span>Número <strong>${query}</strong>: ${statusText}</span> ${buttonHTML}</div>`;
        } else {
            searchResult.innerHTML = `<div class="alert alert-danger">Número <strong>${query}</strong> no encontrado.</div>`;
        }
    };

    const updateFab = () => {
        const count = selectedNumbers.size;
        const minPurchase = raffleConfig.min_purchase || 1;
        const minMet = count >= minPurchase;

        if (count > 0) {
            selectedCountSpan.textContent = `COMPRAR ${count} NÚMERO${count > 1 ? 'S' : ''}`;
        } else {
            selectedCountSpan.textContent = 'COMPRAR BOLETOS';
        }

        fabButton.disabled = !minMet;

        if (minMet || count === 0) {
            fabButton.title = 'Confirmar participación';
        } else {
            const remaining = minPurchase - count;
            fabButton.title = `Selecciona ${remaining} número${remaining > 1 ? 's' : ''} más para cumplir el mínimo de ${minPurchase}.`;
        }
    };

    const updateParticipationModal = () => {
        modalSelectedNumbers.innerHTML = '';
        const numbersArray = Array.from(selectedNumbers).sort((a, b) => parseInt(a) - parseInt(b));
        if (numbersArray.length === 0) {
            modalSelectedNumbers.innerHTML = '<p class="text-muted">No has seleccionado ningún número.</p>';
        } else {
            numbersArray.forEach(num => {
                const badge = document.createElement('span');
                badge.className = 'badge bg-primary d-flex align-items-center';
                badge.innerHTML = `<span>${num}</span><button type="button" class="btn-close btn-close-white ms-2" data-number="${num}"></button>`;
                modalSelectedNumbers.appendChild(badge);
            });
        }

        const iconsContainer = document.getElementById('payment-icons');
        const iconsWrapper = document.getElementById('payment-icons-container');
        const instructionsContainer = document.getElementById('payment-instructions-container');

        iconsContainer.innerHTML = '';
        instructionsContainer.classList.add('d-none');

        let isFirstIcon = true;

        if (parseInt(raffleConfig.multi_currency_enabled) === 1 && raffleConfig.multi_currency_prices) {
            try {
                const paymentData = (typeof raffleConfig.multi_currency_prices === 'string') ?
                    JSON.parse(raffleConfig.multi_currency_prices) :
                    raffleConfig.multi_currency_prices || {};

                for (const currency in paymentData) {
                    const currencyInfo = paymentData[currency];
                    if (!currencyInfo || !currencyInfo.methods) continue;

                    const basePrice = parseFloat(currencyInfo.price);

                    currencyInfo.methods.forEach(method => {
                        const iconImg = document.createElement('img');
                        iconImg.src = method.icon;
                        iconImg.alt = method.name;
                        iconImg.className = 'payment-icon';

                        iconImg.dataset.instructions = method.instructions;
                        iconImg.dataset.currency = currency;
                        iconImg.dataset.price = basePrice;

                        if (isFirstIcon) {
                            iconImg.classList.add('active');

                            document.getElementById('payment-instructions-content').innerHTML = `<strong>Instrucciones para ${method.name}:</strong><br>${method.instructions.replace(/\n/g, '<br>')}`;
                            instructionsContainer.classList.remove('d-none');

                            const totalValue = calculateTotalPrice(selectedNumbers.size, basePrice);
                            modalTotalValue.textContent = formatCurrency(totalValue, currency);

                            isFirstIcon = false;
                        }

                        iconsContainer.appendChild(iconImg);
                    });
                }

                if (iconsContainer.hasChildNodes()) {
                    iconsWrapper.classList.remove('d-none');
                } else {
                    iconsWrapper.classList.add('d-none');
                }

            } catch (e) {
                console.error("Error al procesar datos de pago:", e);
                iconsWrapper.classList.add('d-none');
            }
        } else {
            const basePrice = parseFloat(raffleConfig.ticket_price);
            const totalValue = calculateTotalPrice(selectedNumbers.size, basePrice);
            modalTotalValue.textContent = formatCurrency(totalValue, raffleConfig.currency);
            iconsWrapper.classList.add('d-none');
        }
    };

    const calculateTotalPrice = (quantity, basePrice) => {
        const price = parseFloat(basePrice);
        const deals = raffleConfig.combo_deals ? (typeof raffleConfig.combo_deals === 'string' ? JSON.parse(raffleConfig.combo_deals) : raffleConfig.combo_deals) : [];

        if (deals.length === 0) return quantity * price;

        deals.sort((a, b) => parseInt(b.quantity) - parseInt(a.quantity));
        let totalPrice = 0;
        let remainingQty = quantity;

        deals.forEach(deal => {
            const dealQty = parseInt(deal.quantity);
            const dealPrice = parseFloat(deal.price);
            if (remainingQty >= dealQty) {
                const numDeals = Math.floor(remainingQty / dealQty);
                totalPrice += numDeals * dealPrice;
                remainingQty %= dealQty;
            }
        });

        totalPrice += remainingQty * price;
        return totalPrice;
    };

    const formatCurrency = (amount, currencyCode = 'USD') => {
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: currencyCode,
            maximumFractionDigits: 0
        }).format(amount);
    };

    // Pega esto en assets/js/main.js, reemplazando la función original

    const updateProgress = () => {
        const soldCount = allNumbers.filter(n => n.status === 'sold').length;
        const totalCount = allNumbers.length;
        const percentage = totalCount > 0 ? (soldCount / totalCount) * 100 : 0;
        const progressBar = document.getElementById('progress-bar');
        const progressText = document.getElementById('progress-text');

        // CORRECCIÓN:
        // Cambiamos Math.round(percentage) por percentage.toFixed(2)
        // toFixed(2) mostrará dos decimales (ej: "0.50%")
        const percentageText = percentage.toFixed(2);

        if (progressBar) progressBar.style.width = `${percentage}%`; // La barra visual ya acepta decimales
        if (progressBar) progressBar.setAttribute('aria-valuenow', percentage);
        
        // Aplicamos el texto con decimales
        if (progressText) progressText.textContent = `${percentageText}% vendido`;
    };

    // <-- CAMBIO: Se ELIMINARON las funciones 'setupRangePagination', 'updateForRange', 'setupSubPagination', 'updateActiveSubPageLink', y 'updateScrollButtons'.

    // --- Listeners de Eventos ---
    if (participationForm) {
        participationForm.addEventListener('submit', handleFormSubmit);
    }
    if (numberGrid) {
        numberGrid.addEventListener('click', handleNumberClick);
    }
    const participationModalEl = document.getElementById('participationModal');
    if (participationModalEl) {
        participationModalEl.addEventListener('show.bs.modal', updateParticipationModal);
    }
    if (randomButton) {
        randomButton.addEventListener('click', handleRandomClick);
    }
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const digits = raffleConfig.digits || 4;
            if (searchInput.value.length > digits) searchInput.value = searchInput.value.slice(0, digits);
            if (searchInput.value.length === digits) handleSearch();
            else searchResult.innerHTML = '';
        });
    }
    if (luckModalSelectedNumbers) {
        luckModalSelectedNumbers.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-close')) deselectNumberAndUpdateUI(e.target.dataset.number);
        });
    }
    if (luckModalTakeNumbers) {
        luckModalTakeNumbers.addEventListener('click', () => {
            if (selectedNumbers.size < raffleConfig.min_purchase) {
                showToast(`Debes seleccionar al menos ${raffleConfig.min_purchase} boletos.`, 'Mínimo de Compra', 'error');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('luckModal')).hide();
            new bootstrap.Modal(document.getElementById('participationModal')).show();
        });
    }
    if (searchResult) {
        searchResult.addEventListener('click', async (e) => {
            const targetButton = e.target.closest('.take-searched-number, .deselect-searched-number');
            if (targetButton) {
                const number = targetButton.dataset.number;
                if (targetButton.classList.contains('take-searched-number')) {
                    const result = await apiCall('select_number', {
                        number: number
                    });
                    if (result.success) {
                        selectedNumbers.add(number);
                        const numberData = allNumbers.find(n => n.number_value === number);
                        if (numberData) numberData.status = 'selected';
                        showToast(`Número ${number} seleccionado.`, 'Seleccionado', 'success');
                    }
                } else {
                    await deselectNumberAndUpdateUI(number);
                }
                updateFab();
                handleSearch();
                const boxOnGrid = numberGrid.querySelector(`.number-box[data-number="${number}"]`);
                if (boxOnGrid) updateBoxStatus(boxOnGrid, selectedNumbers.has(number) ? 'selected' : 'available');
            }
        });
    }
    if (modalSelectedNumbers) {
        modalSelectedNumbers.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-close')) deselectNumberAndUpdateUI(e.target.dataset.number);
        });
    }
    // <-- CAMBIO: Se ELIMINARON los listeners para 'rangePaginationContainer', 'paginationContainer', 'scrollLeftBtn', y 'scrollRightBtn'.

    const paymentIconsContainer = document.getElementById('payment-icons');
    if (paymentIconsContainer) {
        paymentIconsContainer.addEventListener('click', (e) => {
            const icon = e.target.closest('.payment-icon');
            if (!icon) return;

            paymentIconsContainer.querySelectorAll('.payment-icon').forEach(i => i.classList.remove('active'));
            icon.classList.add('active');

            const instructionsContainer = document.getElementById('payment-instructions-container');
            const instructionsContent = document.getElementById('payment-instructions-content');
            const instructions = icon.dataset.instructions;
            const methodName = icon.alt;

            instructionsContent.innerHTML = `<strong>Instrucciones para ${methodName}:</strong><br>${instructions.replace(/\n/g, '<br>')}`;
            instructionsContainer.classList.remove('d-none');

            const selectedCurrency = icon.dataset.currency;
            const basePrice = parseFloat(icon.dataset.price);

            const totalValue = calculateTotalPrice(selectedNumbers.size, basePrice);
            modalTotalValue.textContent = formatCurrency(totalValue, selectedCurrency);
        });
    }

    // --- LÓGICA PARA EL MODAL DE BÚSQUEDA DE BOLETOS ---
    const checkTicketsFormModal = document.getElementById('check-tickets-form');
    const searchTermInputModal = document.getElementById('search_term_modal');
    const resultsContainerModal = document.getElementById('results-container-modal');
    if (checkTicketsFormModal) {
        checkTicketsFormModal.addEventListener('submit', async (e) => {
            e.preventDefault();
            const searchTerm = searchTermInputModal.value.trim();
            if (!searchTerm) {
                alert('Por favor, ingresa un término de búsqueda.');
                return;
            }
            resultsContainerModal.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Buscando...</span></div></div>';
            try {
                const response = await fetch('ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: new URLSearchParams({
                        action: 'check_tickets',
                        search_term: searchTerm
                    })
                });
                const data = await response.json();
                displayModalResults(data);
            } catch (error) {
                console.error('Error en la búsqueda:', error);
                resultsContainerModal.innerHTML = '<p class="text-center text-danger">Ocurrió un error al realizar la búsqueda.</p>';
            }
        });
    }

    function displayModalResults(data) {
        resultsContainerModal.innerHTML = '';
        if (!data.success || data.raffles.length === 0) {
            resultsContainerModal.innerHTML = '<p class="text-center text-muted py-4">No se encontraron boletos aprobados asociados a ese dato.</p>';
            return;
        }
        data.raffles.forEach(raffle => {
            const raffleCard = document.createElement('div');
            raffleCard.className = 'card shadow-sm mb-3';
            let salesHTML = '';
            raffle.sales.forEach((sale, index) => {
                const purchaseDate = new Date(sale.purchase_date).toLocaleString('es-CO', {
                    dateStyle: 'long',
                    timeStyle: 'short'
                });
                let numbersHTML = '<div class="number-grid p-3">';
                sale.numbers.forEach(number => {
                    numbersHTML += `<div class="number-box sold">${number}</div>`;
                });
                numbersHTML += '</div>';
                salesHTML += `
                    <div class="purchase-group ${index > 0 ? 'mt-3 pt-3 border-top' : ''}">
                        <h6 class="px-3"><small class="text-muted">Compra del ${purchaseDate}</small></h6>
                        ${numbersHTML}
                    </div>
                `;
            });
            raffleCard.innerHTML = `
                <div class="card-header">
                    <h6 class="mb-0">${raffle.raffle_name}</h6>
                </div>
                <div class="card-body">
                    ${salesHTML}
                </div>
            `;
            resultsContainerModal.appendChild(raffleCard);
        });
    }

    const fabContainer = document.querySelector('.floating-action-button-container');
    const pageFooter = document.querySelector('.page-footer');

    if (fabContainer && pageFooter) {
        const fabObserverCallback = (entries) => {
            entries.forEach(entry => {
                const initialBottomPosition = '20px';
                if (entry.isIntersecting) {
                    const footerHeight = entry.boundingClientRect.height;
                    fabContainer.style.bottom = `${footerHeight + 20}px`;
                } else {
                    fabContainer.style.bottom = initialBottomPosition;
                }
            });
        };

        const fabObserver = new IntersectionObserver(fabObserverCallback, {
            root: null,
            threshold: 0.01
        });

        fabObserver.observe(pageFooter);
    }

    // --- Carga Inicial ---
    fetchAndDisplayNumbers();
});