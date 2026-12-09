<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . "/connection.php";

function currentUser() {
    return $_SESSION["u"] ?? null;
}

function isLoggedIn() {
    return isset($_SESSION["u"]);
}

function currentRole() {
    return $_SESSION["u"]["role"] ?? null;
}

function e($str) {
    return htmlspecialchars((string) $str, ENT_QUOTES, "UTF-8");
}

function dashboardUrlForRole($role) {
    switch ($role) {
        case "client":
            return "client_dashboard.php";
        case "freelancer":
            return "freelancer_dashboard.php";
        case "admin":
            return "admin_dashboard.php";
        case "manager":
            return "manager_dashboard.php";
        default:
            return "index.php";
    }
}

function requireRole($allowedRoles = []) {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
    if (!empty($allowedRoles) && !in_array(currentRole(), $allowedRoles, true)) {
        header("Location: " . dashboardUrlForRole(currentRole()));
        exit;
    }
}

function requireBackendRole($allowedRoles = []) {
    if (!isLoggedIn()) {
        jsonResponse("error", "Please login first.");
    }
    if (!empty($allowedRoles) && !in_array(currentRole(), $allowedRoles, true)) {
        jsonResponse("error", "You do not have permission for this action.");
    }
}

function jsonResponse($status, $message, $extra = []) {
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(array_merge(["status" => $status, "message" => $message], $extra));
    exit;
}

function statusBadgeClass($status) {
    switch ($status) {
        case "active":
        case "open":
        case "completed":
        case "released":
        case "accepted":
        case "resolved_freelancer":
            return "bg-success-subtle text-success border border-success-subtle";
        case "in_progress":
        case "submitted":
        case "escrow":
        case "under_review":
        case "resolved_client":
            return "bg-primary-subtle text-primary border border-primary-subtle";
        case "pending":
        case "paused":
            return "bg-warning-subtle text-warning-emphasis border border-warning-subtle";
        case "disputed":
        case "suspended":
        case "rejected":
        case "failed":
        case "cancelled":
            return "bg-danger-subtle text-danger border border-danger-subtle";
        default:
            return "bg-secondary-subtle text-secondary border border-secondary-subtle";
    }
}

function renderGigCard($srv) {
    $rating = number_format((float) ($srv["rating_avg"] ?? 5.0), 1);
    $reviews = (int) ($srv["total_reviews"] ?? 0);
    $sid = (int) $srv["id"];
    $fid = (int) $srv["freelancer_id"];
    $sellerInitial = strtoupper(substr($srv["freelancer_name"], 0, 1));
    $imgPath = !empty($srv["image_url"]) ? $srv["image_url"] : "uploads/gigs/gig_rag_chatbot.png";
    ?>
    <div class="gig-card h-100 d-flex flex-column">
        <a href="service_details.php?id=<?= $sid ?>" class="text-decoration-none">
            <div class="gig-img-wrap">
                <img src="<?= e($imgPath) ?>" alt="<?= e($srv["title"]) ?>">
                <span class="gig-cat-tag"><?= e($srv["category_name"]) ?></span>
                <span class="gig-delivery-tag"><i class="bi bi-clock me-1"></i><?= (int)$srv["delivery_days"] ?>d</span>
            </div>
        </a>
        <div class="p-3 d-flex flex-column flex-grow-1">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="gig-seller-avatar"><?= e($sellerInitial) ?></span>
                <div class="small lh-1">
                    <a href="freelancer_profile.php?id=<?= $fid ?>" class="fw-bold text-dark text-decoration-none">
                        <?= e($srv["freelancer_name"]) ?>
                    </a>
                    <div class="text-muted" style="font-size: 0.72rem;">Verified Seller</div>
                </div>
            </div>
            <a href="service_details.php?id=<?= $sid ?>" class="gig-title-link mb-2">
                <?= e($srv["title"]) ?>
            </a>
            <div class="mt-auto small text-warning fw-bold">
                <i class="bi bi-star-fill"></i> <?= $rating ?>
                <span class="text-muted fw-normal">(<?= $reviews ?>)</span>
            </div>
        </div>
        <div class="gig-card-footer d-flex justify-content-between align-items-center">
            <button type="button" class="gig-heart-btn" data-gig-id="<?= $sid ?>" onclick="toggleSaveGig(this, <?= $sid ?>)" title="Save gig">
                <i class="bi bi-heart-fill"></i>
            </button>
            <a href="service_details.php?id=<?= $sid ?>" class="text-decoration-none text-end">
                <span class="gig-price-label d-block">Starting at</span>
                <span class="gig-price-val">$<?= number_format((float)$srv["price"], 0) ?></span>
            </a>
        </div>
    </div>
    <?php
}
?>
