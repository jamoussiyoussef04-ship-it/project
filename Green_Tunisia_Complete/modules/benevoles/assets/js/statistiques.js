// Graphique "Participations par campagne" (page Statistiques du back office)
// Les donnees viennent du PHP via les attributs data-titres et data-valeurs du canvas.
document.addEventListener('DOMContentLoaded', function () {
    var canvas = document.getElementById('graphiqueParticipations');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    var titres = JSON.parse(canvas.getAttribute('data-titres'));
    var valeurs = JSON.parse(canvas.getAttribute('data-valeurs'));

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: titres,
            datasets: [{
                label: 'Nombre de participations',
                data: valeurs,
                backgroundColor: '#198754'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                // Axe vertical en nombres entiers (pas de 0,5 participation)
                y: { beginAtZero: true, ticks: { precision: 0 } }
            }
        }
    });
});
