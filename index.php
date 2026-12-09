<?php
$pageTitle = "GigCraft | Freelance Tech & ML Gigs";
require_once "includes/header.php";

$services = Database::search("SELECT s.*, c.name AS category_name,
    u.full_name AS freelancer_name, fp.rating_avg, fp.total_reviews
    FROM services s
    JOIN categories c ON s.category_id = c.id
    JOIN users u ON s.freelancer_id = u.id
    LEFT JOIN freelancer_profiles fp ON fp.user_id = u.id
    WHERE s.status = 'active'
    ORDER BY s.created_at DESC LIMIT 8");

$categories = Database::search("SELECT c.*, (SELECT COUNT(*) FROM services s WHERE s.category_id = c.id AND s.status='active') AS gig_count
    FROM categories c WHERE c.status='active' ORDER BY c.id ASC");
?>

<section class="hero-section py-5">
    <div class="container py-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h1 class="display-5 fw-bold mb-3">
                    Hire skilled freelancers for your tech &amp; ML projects
                </h1>
                <form action="services.php" method="GET" class="d-flex hero-search mb-3">
                    <input type="text" name="q" class="form-control" placeholder='Try "RAG chatbot" or "YOLOv8"'>
                    <button type="submit" class="btn btn-primary fw-semibold">Search</button>
                </form>
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <span class="fw-semibold me-1">Popular:</span>
                    <a href="services.php?q=Chatbot" class="popular-tag">RAG Chatbot</a>
                    <a href="services.php?q=YOLO" class="popular-tag">YOLOv8 Vision</a>
                    <a href="services.php?q=Forecast" class="popular-tag">Forecasting</a>
                    <a href="services.php?q=OCR" class="popular-tag">OCR Scanner</a>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="bg-white text-dark rounded-2 p-4 shadow-sm">
                    <div class="small text-muted fw-semibold text-uppercase mb-2">Custom Project?</div>
                    <h5 class="fw-bold mb-2">Post a Buyer Request</h5>
                    <p class="small text-muted mb-3">Describe your project requirements, set a budget, and review offers from freelancers.</p>
                    <div class="d-flex gap-2">
                        <a href="<?= isLoggedIn() && currentRole() === 'client' ? 'client_dashboard.php' : 'projects.php' ?>" class="btn btn-primary btn-sm flex-grow-1">
                            <?= isLoggedIn() && currentRole() === 'client' ? 'Post a Project' : 'View Buyer Requests' ?>
                        </a>
                        <a href="freelancers.php" class="btn btn-outline-secondary btn-sm">Browse Sellers</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Popular Gigs -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="fw-bold mb-0">Popular Gigs</h3>
            <a href="services.php" class="text-decoration-none fw-semibold small text-primary">Explore all gigs &rarr;</a>
        </div>
        <div class="row g-3">
            <?php while ($srv = $services->fetch_assoc()): ?>
                <div class="col-sm-6 col-lg-3">
                    <?php renderGigCard($srv); ?>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- Categories & Value Strip -->
<section class="mint-band py-5">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-5">
                <h3 class="fw-bold mb-3">Simple, safe freelance hiring</h3>
                <div class="d-grid gap-3">
                    <div>
                        <div class="fw-bold"><i class="bi bi-check-circle text-primary me-2"></i>Clear upfront pricing</div>
                        <small class="text-muted">Order fixed-price gigs or post custom requests with competitive bids.</small>
                    </div>
                    <div>
                        <div class="fw-bold"><i class="bi bi-check-circle text-primary me-2"></i>Escrow payment protection</div>
                        <small class="text-muted">Payments are held safely until you review and approve the final delivery.</small>
                    </div>
                    <div>
                        <div class="fw-bold"><i class="bi bi-check-circle text-primary me-2"></i>Verified seller portfolios</div>
                        <small class="text-muted">Browse real ratings, reviews, and past deliveries before hiring.</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="row g-2">
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <div class="col-sm-6">
                            <a href="services.php?category=<?= (int)$cat['id'] ?>" class="card stat-card card-hover p-3 text-decoration-none text-dark d-flex flex-row align-items-center gap-3">
                                <i class="bi <?= e($cat['icon']) ?> fs-4 text-primary"></i>
                                <div>
                                    <div class="fw-semibold small"><?= e($cat['name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;"><?= (int)$cat['gig_count'] ?> active gigs</div>
                                </div>
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once "includes/footer.php"; ?>
