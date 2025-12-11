// File: assets/js/catalog.js (Nuevo archivo para index.php)

document.addEventListener('DOMContentLoaded', () => {
    const catalogContainer = document.getElementById('raffle-catalog');

    /**
     * Pide al servidor la lista de rifas activas.
     */
    const fetchActiveRaffles = async () => {
        try {
            const response = await fetch('ajax.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'get_active_raffles' })
            });
            const data = await response.json();

            if (data.success && data.raffles) {
                displayRaffles(data.raffles);
            } else {
                catalogContainer.innerHTML = '<p class="text-center text-muted">No hay rifas activas en este momento.</p>';
            }
        } catch (error) {
            console.error('Error al cargar las rifas:', error);
            catalogContainer.innerHTML = '<p class="text-center text-danger">Error al cargar las rifas.</p>';
        }
    };

    /**
     * Dibuja las tarjetas de las rifas en la página.
     * @param {Array} raffles - Un array de objetos, cada uno representando una rifa.
     */
    const displayRaffles = (raffles) => {
        catalogContainer.innerHTML = '';
        raffles.forEach(raffle => {
            const col = document.createElement('div');
            col.className = 'col-md-6 col-lg-4';
            
            const card = document.createElement('div');
            card.className = 'card h-100 shadow-sm';
            
            card.innerHTML = `
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">${raffle.name}</h5>
                    <p class="card-text text-muted flex-grow-1">${raffle.description}</p>
                    <a href="raffle.php?id=${raffle.id}" class="btn btn-primary mt-auto">Ver Boletos</a>
                </div>
            `;
            col.appendChild(card);
            catalogContainer.appendChild(col);
        });
    };

    // Inicia la carga de rifas al abrir la página.
    fetchActiveRaffles();
});
