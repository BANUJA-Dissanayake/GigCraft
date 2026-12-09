<?php
$pageTitle = "Buyer Requests | GigCraft";
require_once "includes/header.php";

$catFilter = (int) ($_GET["category"] ?? 0);
$q = trim($_GET["q"] ?? "");

$sql = "SELECT p.*, c.name AS category_name, u.full_name AS client_name,
        (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.id) AS proposal_count
        FROM projects p
        JOIN categories c ON p.category_id = c.id
        JOIN users u ON p.client_id = u.id
        WHERE p.status = 'open'";

if ($catFilter > 0) {
    $sql .= " AND p.category_id = " . $catFilter;
}
if ($q !== "") {
    $escQ = Database::escape($q);
    $sql .= " AND (p.title LIKE '%$escQ%' OR p.description LIKE '%$escQ%' OR p.required_skills LIKE '%$escQ%')";
}
$sql .= " ORDER BY p.created_at DESC";

$projects = Database::search($sql);
$categories = Database::search("SELECT * FROM categories WHERE status = 'active' ORDER BY name ASC");
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-0">Buyer Requests</h3>
            <small class="text-muted">Custom AI projects posted by buyers looking for offers.</small>
        </div>
        <?php if (currentRole() === "client"): ?>
            <a href="client_dashboard.php" class="btn btn-primary btn-sm">Post a Project</a>
        <?php endif; ?>
    </div>

    <form method="GET" class="card stat-card p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search by title or skills...">
            </div>
            <div class="col-md-4">
                <select name="category" class="form-select">
                    <option value="0">All Categories</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $catFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">Filter</button>
                <a href="projects.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="row g-3">
        <?php if ($projects && $projects->num_rows > 0): ?>
            <?php while ($proj = $projects->fetch_assoc()): ?>
                <div class="col-md-6">
                    <div class="card stat-card card-hover h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="cat-pill"><?= e($proj['category_name']) ?></span>
                            <span class="fw-bold text-success">$<?= number_format($proj['budget_min'], 0) ?> - $<?= number_format($proj['budget_max'], 0) ?></span>
                        </div>
                        <h5 class="fw-bold mb-2">
                            <a href="project_details.php?id=<?= (int)$proj['id'] ?>" class="text-decoration-none text-dark">
                                <?= e($proj['title']) ?>
                            </a>
                        </h5>
                        <p class="text-muted small mb-3"><?= e(mb_strimwidth($proj['description'], 0, 150, "...")) ?></p>

                        <?php if (!empty($proj['required_skills'])): ?>
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                <?php foreach (explode(",", $proj['required_skills']) as $sk): ?>
                                    <span class="badge skill-badge"><?= e(trim($sk)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center small">
                            <span class="text-muted">
                                <?= e($proj['client_name']) ?> &bull; <?= (int)$proj['proposal_count'] ?> proposals
                            </span>
                            <a href="project_details.php?id=<?= (int)$proj['id'] ?>" class="btn btn-outline-primary btn-sm">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="card stat-card p-5 text-center text-muted">
                    No open projects found.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
