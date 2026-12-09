<?php
$pageTitle = "Gig Details | GigCraft";
require_once "includes/header.php";

$sid = (int) ($_GET["id"] ?? 0);
$res = Database::search("SELECT s.*, c.name AS category_name,
    u.full_name AS freelancer_name, u.country, fp.headline, fp.bio, fp.rating_avg, fp.total_reviews
    FROM services s
    JOIN categories c ON s.category_id = c.id
    JOIN users u ON s.freelancer_id = u.id
    LEFT JOIN freelancer_profiles fp ON fp.user_id = u.id
    WHERE s.id = $sid LIMIT 1");

$srv = $res ? $res->fetch_assoc() : null;
if (!$srv) {
    echo '<div class="container py-5"><div class="alert alert-danger">Gig not found.</div></div>';
    require_once "includes/footer.php";
    exit;
}

$fid = (int) $srv["freelancer_id"];
$reviews = Database::search("SELECT r.*, u.full_name AS client_name
    FROM reviews r
    JOIN users u ON r.client_id = u.id
    WHERE r.freelancer_id = $fid
    ORDER BY r.created_at DESC LIMIT 5");

$imgPath = !empty($srv["image_url"]) ? $srv["image_url"] : "uploads/gigs/gig_rag_chatbot.png";
?>

<div class="container py-4">
    <nav class="small mb-3">
        <a href="services.php" class="text-decoration-none text-muted">Explore Gigs</a>
        <span class="mx-1 text-muted">/</span>
        <a href="services.php?category=<?= (int)$srv['category_id'] ?>" class="text-decoration-none text-muted"><?= e($srv['category_name']) ?></a>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <h2 class="fw-bold mb-3"><?= e($srv['title']) ?></h2>

            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="avatar-circle" style="width:40px;height:40px;font-size:1rem;">
                    <?= e(strtoupper(substr($srv['freelancer_name'], 0, 1))) ?>
                </div>
                <div>
                    <a href="freelancer_profile.php?id=<?= $fid ?>" class="fw-bold text-dark text-decoration-none">
                        <?= e($srv['freelancer_name']) ?>
                    </a>
                    <span class="text-muted small ms-1">&bull; <?= e($srv['country']) ?></span>
                    <div class="small text-warning fw-semibold">
                        <i class="bi bi-star-fill"></i> <?= number_format((float)$srv['rating_avg'], 1) ?>
                        <span class="text-muted fw-normal">(<?= (int)$srv['total_reviews'] ?> reviews)</span>
                    </div>
                </div>
            </div>

            <!-- Real Gig Cover Image -->
            <img src="<?= e($imgPath) ?>" alt="<?= e($srv['title']) ?>" class="gig-detail-img mb-4">

            <div class="mb-4">
                <h5 class="fw-bold mb-2">About This Gig</h5>
                <p class="text-secondary" style="white-space: pre-line;"><?= e($srv['description']) ?></p>

                <?php if (!empty($srv['tech_stack'])): ?>
                    <div class="mt-3">
                        <div class="small fw-bold text-muted mb-1">Tools &amp; Technologies</div>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach (explode(",", $srv['tech_stack']) as $tool): ?>
                                <span class="badge skill-badge"><?= e(trim($tool)) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card stat-card p-4 mb-4">
                <h5 class="fw-bold mb-3">About The Seller</h5>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="avatar-circle"><?= e(strtoupper(substr($srv['freelancer_name'], 0, 1))) ?></div>
                    <div>
                        <a href="freelancer_profile.php?id=<?= $fid ?>" class="fw-bold text-dark text-decoration-none"><?= e($srv['freelancer_name']) ?></a>
                        <div class="small text-muted"><?= e($srv['headline']) ?></div>
                    </div>
                </div>
                <p class="small text-muted mb-0"><?= e($srv['bio']) ?></p>
            </div>

            <div>
                <h5 class="fw-bold mb-3">Seller Reviews</h5>
                <?php if ($reviews && $reviews->num_rows > 0): ?>
                    <div class="d-grid gap-2">
                        <?php while ($rev = $reviews->fetch_assoc()): ?>
                            <div class="card stat-card p-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <strong><?= e($rev['client_name']) ?></strong>
                                    <span class="text-warning"><?= str_repeat("★", (int)$rev['rating']) ?></span>
                                </div>
                                <p class="small text-muted mb-0"><?= e($rev['comment']) ?></p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small">No reviews yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card stat-card p-4 sticky-top" style="top: 86px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold text-uppercase small text-muted">Standard Package</span>
                    <span class="fs-4 fw-bold text-dark">$<?= number_format($srv['price'], 0) ?></span>
                </div>

                <p class="small text-muted mb-3"><?= e(mb_strimwidth($srv['description'], 0, 100, "...")) ?></p>

                <ul class="list-unstyled small d-grid gap-2 mb-4">
                    <li><i class="bi bi-clock me-2 text-dark"></i><strong><?= (int)$srv['delivery_days'] ?>-day delivery</strong></li>
                    <li><i class="bi bi-check2 text-primary me-2"></i>Source code &amp; documentation</li>
                    <li><i class="bi bi-shield-check text-primary me-2"></i>Escrow payment protection</li>
                </ul>

                <?php if (currentRole() === "client"): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Method</label>
                        <select id="servicePayMethod_<?= (int)$srv['id'] ?>" class="form-select form-select-sm">
                            <option value="card">Card</option>
                            <option value="paypal">PayPal</option>
                            <option value="bank_transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <button type="button" onclick="orderService(<?= (int)$srv['id'] ?>)" class="btn btn-primary w-100 py-2">
                        Continue ($<?= number_format($srv['price'], 0) ?>)
                    </button>
                <?php elseif (!isLoggedIn()): ?>
                    <a href="login.php" class="btn btn-primary w-100 py-2">Sign In to Order</a>
                <?php else: ?>
                    <div class="alert alert-light border small text-center mb-0">
                        Switch to a Client account to order this gig.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
