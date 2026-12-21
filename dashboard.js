// Sarawak Crafts Admin Dashboard
// Three dynamic charts using filtered database data.

const data = window.dashboardData || {};

function showEmptyState(canvasId, messageId, hasData) {

    const canvas = document.getElementById(canvasId);
    const message = document.getElementById(messageId);

    if (canvas) {
        canvas.hidden = !hasData;
    }

    if (message) {
        message.hidden = hasData;
    }
}


// ================================
// 1. SALES OVERVIEW
// ================================

const sales = data.sales || [];

showEmptyState(
    'salesChart',
    'salesChartEmpty',
    sales.length > 0
);

if (sales.length > 0) {

    new Chart(document.getElementById('salesChart'), {

        type: 'line',

        data: {

            labels: sales.map(item => item.month_label),

            datasets: [{

                label: 'Sales (RM)',

                data: sales.map(item => Number(item.total_sales)),

                borderColor: '#286c55',
                backgroundColor: 'rgba(40, 108, 85, 0.15)',

                fill: true,
                tension: 0.4,

                borderWidth: 3

            }]

        },

        options: {

            responsive: true,

            plugins: {

                legend: {
                    display: true
                },

                tooltip: {

                    callbacks: {

                        label: context =>
                            'RM ' + Number(context.raw).toFixed(2)

                    }

                }

            },

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {

                        callback: value => 'RM ' + value

                    }

                }

            }

        }

    });

}


// ================================
// 2. SALES BY CATEGORY
// ================================

const categories = data.categories || [];

showEmptyState(
    'categoryChart',
    'categoryChartEmpty',
    categories.length > 0
);

if (categories.length > 0) {

    new Chart(document.getElementById('categoryChart'), {

        type: 'doughnut',

        data: {

            labels: categories.map(item => item.category_name),

            datasets: [{

                data: categories.map(item => Number(item.total_sales)),

                backgroundColor: [
                    '#286c55',
                    '#e2a84b',
                    '#6495a5',
                    '#c87956',
                    '#8c78a5',
                    '#86a878'
                ],

                borderWidth: 2

            }]

        },

        options: {

            responsive: true,

            plugins: {

                legend: {
                    position: 'bottom'
                },

                tooltip: {

                    callbacks: {

                        label: context =>
                            context.label + ': RM ' +
                            Number(context.raw).toFixed(2)

                    }

                }

            }

        }

    });

}


// ================================
// 3. ORDERS BY STATUS
// ================================

const orders = data.orders || [];

showEmptyState(
    'ordersChart',
    'ordersChartEmpty',
    orders.length > 0
);

if (orders.length > 0) {

    new Chart(document.getElementById('ordersChart'), {

        type: 'bar',

        data: {

            labels: orders.map(item => item.status),

            datasets: [{

                label: 'Number of Orders',

                data: orders.map(item => Number(item.total)),

                backgroundColor: '#286c55',

                borderRadius: 6

            }]

        },

        options: {

            responsive: true,

            plugins: {

                legend: {
                    display: false
                }

            },

            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0
                    }

                }

            }

        }

    });

}