<?php
$pageTitle = "Reports & Trends | GigCraft";
require_once "includes/header.php";
requireRole(["manager", "admin"]);

$categories = Database::search("SELECT id, name FROM categories ORDER BY name ASC");
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-0">Reports &amp; Trends</h3>
            <small class="text-muted">View monthly revenue, category demand, and freelancer performance.</small>
        </div>
        <div class="d-flex gap-2">
            <select id="trendCategory" class="form-select form-select-sm" onchange="loadManagerTrends()">
                <option value="0">All Categories</option>
                <?php while ($cat = $categories->fetch_assoc()): ?>
                    <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                <?php endwhile; ?>
            </select>
            <select id="trendMonths" class="form-select form-select-sm" onchange="loadManagerTrends()">
                <option value="6">Last 6 Months</option>
                <option value="3">Last 3 Months</option>
                <option value="12">Last 12 Months</option>
            </select>
            <button type="button" onclick="exportTrendsCSV()" class="btn btn-outline-dark btn-sm text-nowrap">
                Export CSV
            </button>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Total Volume</small>
                <div class="fs-4 fw-bold text-success" id="kpiGmv">$0.00</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Platform Fees (10%)</small>
                <div class="fs-4 fw-bold text-primary" id="kpiFees">$0.00</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Completion Rate</small>
                <div class="fs-4 fw-bold" id="kpiCompletion">0%</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Avg Contract Value</small>
                <div class="fs-4 fw-bold text-dark" id="kpiAvg">$0.00</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card stat-card p-4 h-100">
                <h5 class="fw-bold mb-3">Monthly Revenue &amp; Contracts</h5>
                <canvas id="revenueTrendChart" height="120"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card stat-card p-4 h-100">
                <h5 class="fw-bold mb-3">Category Share</h5>
                <canvas id="categoryDemandChart" height="220"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card stat-card p-4 h-100">
                <h5 class="fw-bold mb-3">Top Freelancers</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr class="small text-muted">
                                <th>Freelancer</th><th>Rating</th><th>Completed</th><th>Earned</th>
                            </tr>
                        </thead>
                        <tbody id="topFreelancersBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card stat-card p-4 h-100">
                <h5 class="fw-bold mb-3">Category Summary</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr class="small text-muted">
                                <th>Category</th><th>Projects</th><th>Services</th><th>Avg Budget</th>
                            </tr>
                        </thead>
                        <tbody id="categoryStatsBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
var revenueChart = null;
var categoryChart = null;
var lastTrendData = null;

function loadManagerTrends() {
    var form = new FormData();
    form.append("category_id", document.getElementById("trendCategory").value);
    form.append("months", document.getElementById("trendMonths").value);

    var xhr = new XMLHttpRequest();
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var res = JSON.parse(xhr.responseText);
            if (res.status !== "success") return;
            lastTrendData = res;

            document.getElementById("kpiGmv").textContent = "$" + Number(res.kpis.gmv).toLocaleString(undefined, { minimumFractionDigits: 2 });
            document.getElementById("kpiFees").textContent = "$" + Number(res.kpis.fees).toLocaleString(undefined, { minimumFractionDigits: 2 });
            document.getElementById("kpiCompletion").textContent = res.kpis.completion_rate + "%";
            document.getElementById("kpiAvg").textContent = "$" + Number(res.kpis.avg_contract).toLocaleString(undefined, { minimumFractionDigits: 2 });

            renderRevenueChart(res.monthly);
            renderCategoryChart(res.categories);
            renderTables(res.top_freelancers, res.categories);
        }
    };
    xhr.open("POST", "backend/getTrendsProcess.php", true);
    xhr.send(form);
}

function renderRevenueChart(monthly) {
    var ctx = document.getElementById("revenueTrendChart").getContext("2d");
    if (revenueChart) revenueChart.destroy();

    revenueChart = new Chart(ctx, {
        type: "bar",
        data: {
            labels: monthly.map(function (m) { return m.month_label; }),
            datasets: [
                {
                    label: "Revenue ($)",
                    data: monthly.map(function (m) { return Number(m.revenue); }),
                    backgroundColor: "rgba(29, 191, 115, 0.8)",
                    borderRadius: 4,
                    yAxisID: "y"
                },
                {
                    label: "Contracts",
                    data: monthly.map(function (m) { return Number(m.contracts); }),
                    type: "line",
                    borderColor: "#222325",
                    backgroundColor: "#222325",
                    tension: 0.3,
                    yAxisID: "y1"
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, title: { display: true, text: "USD ($)" } },
                y1: { beginAtZero: true, position: "right", grid: { drawOnChartArea: false }, title: { display: true, text: "Contracts" } }
            }
        }
    });
}

function renderCategoryChart(categories) {
    var ctx = document.getElementById("categoryDemandChart").getContext("2d");
    if (categoryChart) categoryChart.destroy();

    categoryChart = new Chart(ctx, {
        type: "doughnut",
        data: {
            labels: categories.map(function (c) { return c.name; }),
            datasets: [{
                data: categories.map(function (c) { return Number(c.projects) + Number(c.services); }),
                backgroundColor: ["#1dbf73", "#0a4226", "#222325", "#f59e0b", "#62646a", "#19a463"]
            }]
        },
        options: { responsive: true, plugins: { legend: { position: "bottom" } } }
    });
}

function renderTables(freelancers, categories) {
    var flBody = document.getElementById("topFreelancersBody");
    flBody.innerHTML = freelancers.map(function (f) {
        return "<tr>" +
            "<td class='small fw-semibold'>" + f.full_name + "</td>" +
            "<td class='small text-warning'>★ " + Number(f.rating_avg).toFixed(1) + "</td>" +
            "<td class='small'>" + f.completed_count + "</td>" +
            "<td class='small fw-bold text-success'>$" + Number(f.total_earned).toFixed(2) + "</td>" +
            "</tr>";
    }).join("") || "<tr><td colspan='4' class='text-muted small'>No data</td></tr>";

    var catBody = document.getElementById("categoryStatsBody");
    catBody.innerHTML = categories.map(function (c) {
        return "<tr>" +
            "<td class='small fw-semibold'>" + c.name + "</td>" +
            "<td class='small'>" + c.projects + "</td>" +
            "<td class='small'>" + c.services + "</td>" +
            "<td class='small fw-bold'>$" + Number(c.avg_budget).toFixed(0) + "</td>" +
            "</tr>";
    }).join("");
}

function exportTrendsCSV() {
    if (!lastTrendData) return;
    var rows = [["Month", "Revenue_USD", "Contracts"]];
    lastTrendData.monthly.forEach(function (m) {
        rows.push([m.month_label, m.revenue, m.contracts]);
    });
    var csv = rows.map(function (r) { return r.join(","); }).join("\n");
    var blob = new Blob([csv], { type: "text/csv" });
    var a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = "platform_trends.csv";
    a.click();
}

document.addEventListener("DOMContentLoaded", loadManagerTrends);
</script>

<?php require_once "includes/footer.php"; ?>
