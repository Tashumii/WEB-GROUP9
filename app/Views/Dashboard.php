<?php

$pageTitle    = 'Dashboard';
$pageSubtitle = 'Overview of your shop activity';
$activePage   = 'dashboard';

include APPPATH . 'Views/includes/header.php';
?>

<!-- stat cards -->
<section class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="ui-card stat">
            <div class="stat-label">Today's revenue</div>
            <div class="stat-value" id="todayRevenue">…</div>
            <div class="stat-note" id="todayNote">&nbsp;</div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="ui-card stat">
            <div class="stat-label">Revenue this month</div>
            <div class="stat-value" id="monthRevenue">…</div>
            <div class="stat-note" id="monthNote">&nbsp;</div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="ui-card stat">
            <div class="stat-label">Low stock items</div>
            <div class="stat-value" id="lowStockCount">…</div>
            <div class="stat-note" id="lowStockNote">Needs restocking</div>
        </div>
    </div>
</section>

<div class="row g-3">

    <!-- recent sales -->
    <div class="col-xl-8">
        <section class="ui-card h-100">
            <div class="ui-card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h6 mb-0">Recent sales</h2>
                    <a href="<?= site_url('sales') ?>" class="btn btn-pill">View all</a>
                </div>
                <div class="table-responsive">
                    <table class="table sales-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Time</th>
                                <th scope="col">Item</th>
                                <th scope="col">Type</th>
                                <th scope="col" class="text-end">Qty</th>
                                <th scope="col" class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody id="recentSalesBody"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <!-- stock alerts -->
    <div class="col-xl-4">
        <section class="ui-card h-100">
            <div class="ui-card-body">
                <h2 class="d-block mb-2 h6">Stock alerts</h2>
                <div id="stockAlerts"></div>
                <hr class="my-3">

                <!-- insights -->
                <h2 class="d-block mb-2 h6">Insights &amp; recommendations</h2>
                <div id="insights" style="font-size:.82rem;"></div>
              </div>
        </section>
    </div>

</div>

<script>
(function () {
    function localDateString(date) {
        var year = date.getFullYear();
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    }

    function friendlyDate(value) {
        var parts = value.split('-');
        var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
    }

    var today = new Date();
    var todayStr = localDateString(today);
    var monthStart = todayStr.slice(0, 8) + '01';

    document.getElementById('todayNote').textContent = friendlyDate(todayStr);

    Promise.all([
        Api.get('analytics', { date_from: todayStr, date_to: todayStr }),
        Api.get('analytics', { date_from: monthStart, date_to: todayStr }),
        Api.get('sales', { date_from: monthStart, date_to: todayStr }),
        Api.get('products')
    ]).then(function (results) {
        var todayStats = results[0];
        var monthStats = results[1];
        var salesData = results[2];
        var productsData = results[3];

        document.getElementById('todayRevenue').textContent = peso(todayStats.kpi.total_revenue || 0);
        document.getElementById('monthRevenue').textContent = peso(monthStats.kpi.total_revenue || 0);
        document.getElementById('monthNote').textContent = 'Since ' + friendlyDate(monthStart);

        var lowStock = (productsData.products || []).filter(function (product) {
            return product.status === 'active' && Number(product.stock) <= 10;
        });
        document.getElementById('lowStockCount').textContent = lowStock.length;
        document.getElementById('lowStockNote').textContent = lowStock.length ? 'Needs restocking' : 'All stocked up';

        var alerts = document.getElementById('stockAlerts');
        alerts.innerHTML = '';
        if (!lowStock.length) {
            alerts.innerHTML = '<p class="text-muted mb-0" style="font-size:.82rem;">No low stock items.</p>';
        } else {
            lowStock.forEach(function (product, index) {
                var row = document.createElement('div');
                row.className = 'd-flex justify-content-between align-items-center py-2' + (index < lowStock.length - 1 ? ' border-bottom' : '');
                row.innerHTML =
                    '<span class="fw-semibold" style="font-size:.82rem;">' + escapeHtml(product.name) + '</span>' +
                    '<span class="status-badge status-low">' + Number(product.stock) + ' left</span>';
                alerts.appendChild(row);
            });
        }

        var insights = document.getElementById('insights');
        if (insights) {
            var tips = [];
            if (lowStock.length) {
                tips.push('Restock ' + lowStock.length + ' low-stock item(s) to avoid missed sales.');
            }
            if ((todayStats.kpi.total_revenue || 0) === 0) {
                tips.push('No sales recorded today yet — consider promoting top items.');
            }
            if ((monthStats.kpi.total_revenue || 0) > 0) {
                tips.push('Month revenue: ' + peso(monthStats.kpi.total_revenue) + '. Keep an eye on best sellers.');
            }
            if (monthStats.kpi.best_product) {
                tips.push('Best product this month: ' + monthStats.kpi.best_product.name + ' (' + peso(monthStats.kpi.best_product.revenue) + ').');
            }
            if (monthStats.kpi.best_service) {
                tips.push('Best service this month: ' + monthStats.kpi.best_service.name + ' (' + peso(monthStats.kpi.best_service.revenue) + ').');
            }
            if (productsData.top_product) {
                tips.push('All-time top product: ' + productsData.top_product.name + ' (' + peso(productsData.top_product.revenue) + ').');
            }
            if (!tips.length) tips.push('All good — no urgent actions.');
            insights.innerHTML = '<ul class="mb-0 ps-3">' + tips.map(function (t) { return '<li>' + escapeHtml(t) + '</li>'; }).join('') + '</ul>';
        }

        var recentBody = document.getElementById('recentSalesBody');
        recentBody.innerHTML = '';
        var recent = (salesData.sales || []).slice(0, 5);
        if (!recent.length) {
            recentBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No sales recorded this month.</td></tr>';
        } else {
            recent.forEach(function (sale) {
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td>' + escapeHtml(sale.date) + '</td>' +
                    '<td>' + escapeHtml(sale.time) + '</td>' +
                    '<td class="fw-semibold">' + escapeHtml(sale.item_name) + '</td>' +
                    '<td>' + escapeHtml(sale.type) + '</td>' +
                    '<td class="text-end">' + Number(sale.quantity) + '</td>' +
                    '<td class="text-end fw-semibold">' + peso(sale.total) + '</td>';
                recentBody.appendChild(tr);
            });
        }
    }).catch(function (err) {
        document.getElementById('todayRevenue').textContent = '—';
        document.getElementById('monthRevenue').textContent = '—';
        document.getElementById('lowStockCount').textContent = '—';
        document.getElementById('recentSalesBody').innerHTML =
            '<tr><td colspan="6" class="text-center text-danger py-4">' + escapeHtml(err.message) + '</td></tr>';
    });
})();
</script>

<?php include APPPATH . 'Views/includes/footer.php'; ?>

