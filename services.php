<?php
$pageTitle = "Explore Gigs | GigCraft";
require_once "includes/header.php";

$catFilter = (int) ($_GET["category"] ?? 0);
$q = trim($_GET["q"] ?? "");
$sort = $_GET["sort"] ?? "newest";

$sql = "SELECT s.*, c.name AS category_name,
        u.full_name AS freelancer_name, fp.rating_avg, fp.total_reviews
        FROM services s
        JOIN categories c ON s.category_id = c.id
        JOIN users u ON s.freelancer_id = u.id
        LEFT JOIN freelancer_profiles fp ON fp.user_id = u.id
        WHERE s.status = 'active'";

if ($catFilter > 0) {
    $sql .= " AND s.category_id = " . $catFilter;
}
if ($q !== "") {
    $escQ = Database::escape($q);
    $sql .= " AND (s.title LIKE '%$escQ%' OR s.description LIKE '%$escQ%' OR s.tech_stack LIKE '%$escQ%')";
}

switch ($sort) {
    case "price_asc":
        $sql .= " ORDER BY s.price ASC";
        break;
    case "price_desc":
        $sql .= " ORDER BY s.price DESC";
        break;
    case "top_rated":
        $sql .= " ORDER BY fp.rating_avg DESC, fp.total_reviews DESC";
        break;
    default:
        $sql .= " ORDER BY s.created_at DESC";
        break;
}

$services = Database::search($sql);
$categories = Database::search("SELECT * FROM categories WHERE status = 'active' ORDER BY name ASC");
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h3 class="fw-bold mb-0">Explore Gigs</h3>
            <small class="text-muted">Browse ready-to-order services from verified sellers.</small>
        </div>
        <?php if (currentRole() === "freelancer"): ?>
            <a href="freelancer_dashboard.php" class="btn btn-primary btn-sm">Create a New Gig</a>
        <?php endif; ?>
    </div>

    <form method="GET" class="card stat-card p-3 mb-4">
        <div class="row g-2">
            <div class="col-md-4">
                <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search gigs (e.g. Chatbot, YOLO, OCR)...">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="0">All Categories</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $catFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="sort" class="form-select">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="top_rated" <?= $sort === 'top_rated' ? 'selected' : '' ?>>Best Selling / Top Rated</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Apply</button>
                <a href="services.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="row g-3">
        <?php if ($services && $services->num_rows > 0): ?>
            <?php while ($srv = $services->fetch_assoc()): ?>
                <div class="col-sm-6 col-lg-3">
                    <?php renderGigCard($srv); ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card stat-card p-5 text-center text-muted">No gigs matched your search.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
