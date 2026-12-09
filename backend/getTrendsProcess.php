<?php
require_once "../includes/auth.php";
requireBackendRole(["manager", "admin"]);

$catId = (int) ($_POST["category_id"] ?? 0);
$months = (int) ($_POST["months"] ?? 6);
if (!in_array($months, [3, 6, 12], true)) {
    $months = 6;
}

$catJoin = "";
$catWhere = "";
if ($catId > 0) {
    $catJoin = " LEFT JOIN projects p_f ON ct.project_id = p_f.id LEFT JOIN services s_f ON ct.service_id = s_f.id ";
    $catWhere = " AND COALESCE(p_f.category_id, s_f.category_id) = $catId ";
}

$kpiRow = Database::search("SELECT
    COALESCE(SUM(pay.amount), 0) AS gmv,
    COALESCE(SUM(pay.platform_fee), 0) AS fees,
    COALESCE(AVG(ct.agreed_amount), 0) AS avg_contract,
    COUNT(DISTINCT ct.id) AS total_contracts,
    SUM(CASE WHEN ct.status = 'completed' THEN 1 ELSE 0 END) AS completed_contracts
    FROM contracts ct
    LEFT JOIN payments pay ON pay.contract_id = ct.id AND pay.status IN ('escrow','released')
    $catJoin
    WHERE ct.started_at >= DATE_SUB(NOW(), INTERVAL $months MONTH) $catWhere")->fetch_assoc();

$totalC = (int) ($kpiRow["total_contracts"] ?? 0);
$compC = (int) ($kpiRow["completed_contracts"] ?? 0);
$completionRate = $totalC > 0 ? round(($compC / $totalC) * 100, 1) : 0;

$monthlyRes = Database::search("SELECT
    DATE_FORMAT(ct.started_at, '%Y-%m') AS ym,
    DATE_FORMAT(ct.started_at, '%b %Y') AS month_label,
    COALESCE(SUM(pay.amount), 0) AS revenue,
    COUNT(DISTINCT ct.id) AS contracts
    FROM contracts ct
    LEFT JOIN payments pay ON pay.contract_id = ct.id AND pay.status IN ('escrow','released')
    $catJoin
    WHERE ct.started_at >= DATE_SUB(NOW(), INTERVAL $months MONTH) $catWhere
    GROUP BY ym, month_label
    ORDER BY ym ASC");

$monthly = [];
while ($m = $monthlyRes->fetch_assoc()) {
    $monthly[] = $m;
}

$catRes = Database::search("SELECT c.name,
    (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id) AS projects,
    (SELECT COUNT(*) FROM services s WHERE s.category_id = c.id) AS services,
    COALESCE((SELECT AVG((p.budget_min + p.budget_max)/2) FROM projects p WHERE p.category_id = c.id), 0) AS avg_budget
    FROM categories c
    WHERE c.status = 'active'
    ORDER BY (projects + services) DESC");

$categories = [];
while ($c = $catRes->fetch_assoc()) {
    $categories[] = $c;
}

$topRes = Database::search("SELECT u.full_name, fp.rating_avg, fp.total_earned,
    (SELECT COUNT(*) FROM contracts ct WHERE ct.freelancer_id = u.id AND ct.status = 'completed') AS completed_count
    FROM users u
    JOIN freelancer_profiles fp ON fp.user_id = u.id
    WHERE u.role = 'freelancer'
    ORDER BY fp.total_earned DESC, fp.rating_avg DESC
    LIMIT 5");

$topFreelancers = [];
while ($f = $topRes->fetch_assoc()) {
    $topFreelancers[] = $f;
}

jsonResponse("success", "Trends loaded.", [
    "kpis" => [
        "gmv" => round((float)$kpiRow["gmv"], 2),
        "fees" => round((float)$kpiRow["fees"], 2),
        "avg_contract" => round((float)$kpiRow["avg_contract"], 2),
        "completion_rate" => $completionRate
    ],
    "monthly" => $monthly,
    "categories" => $categories,
    "top_freelancers" => $topFreelancers
]);
?>
