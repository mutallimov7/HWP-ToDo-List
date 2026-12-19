// Charts of the statistics page. The numbers come from PHP (SQL GROUP BY), in #chart-data.
(function () {
    const data = JSON.parse(document.getElementById('chart-data').textContent);

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#4b5563';
    // only the duration is changed: replacing the whole object breaks the animations of Chart.js
    if (reduceMotion) {
        Chart.defaults.animation = false;
    } else {
        Chart.defaults.animation.duration = 600;
    }
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;

    // smooth hover: the element that is under the mouse changes in 300 ms
    if (!reduceMotion) {
        Chart.defaults.transitions.active.animation.duration = 300;
        Chart.defaults.transitions.active.animation.easing = 'easeOutCubic';
    }
    Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(31, 41, 55, .92)';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;
    Chart.defaults.plugins.tooltip.animation = { duration: reduceMotion ? 0 : 150 };
    // the mouse becomes a hand when it is on a slice, a bar or a point
    Chart.defaults.onHover = (event, elements) => {
        event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
    };

    // a lighter version of a color (used for the bars under the mouse)
    function lighten(hex, amount) {
        const n = parseInt(hex.slice(1), 16);
        const mix = (c) => Math.round(c + (255 - c) * amount);
        return `rgb(${mix(n >> 16)}, ${mix((n >> 8) & 255)}, ${mix(n & 255)})`;
    }

    const statusColors   = ['#94a3b8', '#4a6fa5', '#2e8b57', '#b85c5c'];
    const priorityColors = ['#8b0000', '#dc3545', '#e0a800', '#17a2b8', '#28a745'];
    const integerAxis    = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef1f5' } };

    new Chart(document.getElementById('chart-status'), {
        type: 'doughnut',
        data: {
            labels: data.status.labels,
            datasets: [{ data: data.status.values, backgroundColor: statusColors, borderWidth: 2, borderColor: '#fff', hoverOffset: 14 }]
        },
        options: { cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('chart-priority'), {
        type: 'bar',
        data: {
            labels: data.priority.labels,
            datasets: [{ label: 'Tasks', data: data.priority.values, backgroundColor: priorityColors, hoverBackgroundColor: priorityColors.map((c) => lighten(c, .3)), borderRadius: 6 }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: integerAxis, x: { grid: { display: false } } } }
    });

    new Chart(document.getElementById('chart-category'), {
        type: 'doughnut',
        data: {
            labels: data.category.labels,
            datasets: [{ data: data.category.values, backgroundColor: data.category.colors, borderWidth: 2, borderColor: '#fff', hoverOffset: 14 }]
        },
        options: { cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('chart-completion'), {
        type: 'bar',
        data: {
            labels: data.category.labels,
            datasets: [{ label: 'Completed (%)', data: data.category.rates, backgroundColor: data.category.colors, hoverBackgroundColor: data.category.colors.map((c) => lighten(c, .3)), borderRadius: 6 }]
        },
        options: {
            indexAxis: 'y',
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => c.parsed.x + ' % completed' } } },
            scales: { x: { min: 0, max: 100, ticks: { callback: (v) => v + '%' }, grid: { color: '#eef1f5' } }, y: { grid: { display: false } } }
        }
    });

    new Chart(document.getElementById('chart-monthly'), {
        type: 'line',
        data: {
            labels: data.monthly.labels,
            datasets: [
                { label: 'Created', data: data.monthly.created, borderColor: '#4a6fa5', backgroundColor: 'rgba(74,111,165,.12)', fill: true, tension: .3,
                  pointRadius: 3, pointHoverRadius: 8, pointBackgroundColor: '#fff', pointBorderWidth: 2, pointHoverBorderWidth: 3, borderWidth: 2.5 },
                { label: 'Completed', data: data.monthly.completed, borderColor: '#2e8b57', backgroundColor: 'rgba(46,139,87,.12)', fill: true, tension: .3,
                  pointRadius: 3, pointHoverRadius: 8, pointBackgroundColor: '#fff', pointBorderWidth: 2, pointHoverBorderWidth: 3, borderWidth: 2.5 }
            ]
        },
        options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } }, scales: { y: integerAxis, x: { grid: { display: false } } } }
    });
})();
