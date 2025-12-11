// File: assets/js/check_tickets.js (Corregido para agrupar por compra)

document.addEventListener('DOMContentLoaded', () => {
    const checkTicketsForm = document.getElementById('check-tickets-form');
    const searchTermInput = document.getElementById('search_term');
    const resultsContainer = document.getElementById('results-container');

    const handleSearchSubmit = async (e) => {
        e.preventDefault();
        const searchTerm = searchTermInput.value.trim();

        if (!searchTerm) {
            alert('Por favor, ingresa un término de búsqueda.');
            return;
        }

        resultsContainer.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Buscando...</span></div></div>';

        try {
            const response = await fetch('ajax.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'check_tickets',
                    search_term: searchTerm
                })
            });
            const data = await response.json();
            displayResults(data);

        } catch (error) {
            console.error('Error en la búsqueda:', error);
            resultsContainer.innerHTML = '<p class="text-center text-danger">Ocurrió un error al realizar la búsqueda.</p>';
        }
    };

    /**
     * MEJORADO: Dibuja los resultados agrupados por rifa y por compra individual.
     * @param {object} data - La respuesta del servidor en formato JSON.
     */
    const displayResults = (data) => {
        resultsContainer.innerHTML = '';

        if (!data.success || data.raffles.length === 0) {
            resultsContainer.innerHTML = '<p class="text-center text-muted">No se encontraron boletos aprobados asociados a ese dato.</p>';
            return;
        }

        // Por cada rifa encontrada...
        data.raffles.forEach(raffle => {
            const raffleCard = document.createElement('div');
            raffleCard.className = 'card shadow-sm mb-4';
            
            let salesHTML = '';
            // ...recorremos cada una de sus ventas.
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

                // Creamos un bloque para cada compra, con su fecha y sus números.
                salesHTML += `
                    <div class="purchase-group ${index > 0 ? 'mt-3 pt-3 border-top' : ''}">
                        <h6 class="px-3"><small class="text-muted">Compra del ${purchaseDate}</small></h6>
                        ${numbersHTML}
                    </div>
                `;
            });

            raffleCard.innerHTML = `
                <div class="card-header">
                    <h5 class="mb-0">${raffle.raffle_name}</h5>
                </div>
                <div class="card-body">
                    ${salesHTML}
                </div>
            `;
            resultsContainer.appendChild(raffleCard);
        });
    };

    if (checkTicketsForm) {
        checkTicketsForm.addEventListener('submit', handleSearchSubmit);
    }
});
