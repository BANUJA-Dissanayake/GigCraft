<?php
$pageTitle = "Seller Dashboard | GigCraft";
require_once "includes/header.php";
requireRole(["freelancer"]);

$fid = (int) currentUser()["id"];

$fpRes = Database::search("SELECT * FROM freelancer_profiles WHERE user_id = $fid");
$profile = $fpRes ? $fpRes->fetch_assoc() : null;
if (!$profile) {
    $profile = [
        "headline" => "", "bio" => "", "hourly_rate" => 40, "experience_years" => 1,
        "portfolio_url" => "", "github_url" => "", "availability" => "available",
        "rating_avg" => 0, "total_reviews" => 0, "total_earned" => 0
    ];
}

$allSkills = Database::search("SELECT * FROM skills ORDER BY name ASC");
$mySkillsRes = Database::search("SELECT skill_id FROM freelancer_skills WHERE freelancer_id = $fid");
$mySkillIds = [];
while ($r = $mySkillsRes->fetch_assoc()) {
    $mySkillIds[] = (int) $r["skill_id"];
}

$categories = Database::search("SELECT * FROM categories WHERE status='active' ORDER BY name ASC");
$myServices = Database::search("SELECT s.*, c.name AS category_name FROM services s JOIN categories c ON s.category_id = c.id WHERE s.freelancer_id = $fid ORDER BY s.created_at DESC");
$myProposals = Database::search("SELECT pr.*, p.title AS project_title, p.status AS project_status
    FROM proposals pr JOIN projects p ON pr.project_id = p.id
    WHERE pr.freelancer_id = $fid ORDER BY pr.created_at DESC");

$myContracts = Database::search("SELECT ct.*, u.full_name AS client_name, pay.status AS payment_status, pay.net_amount
    FROM contracts ct
    JOIN users u ON ct.client_id = u.id
    LEFT JOIN payments pay ON pay.contract_id = ct.id
    WHERE ct.freelancer_id = $fid
    ORDER BY ct.started_at DESC");
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0">Freelancer Dashboard</h3>
            <small class="text-muted">Update your profile, list services, send proposals, and deliver work.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="freelancer_profile.php?id=<?= $fid ?>" class="btn btn-outline-dark btn-sm">My Public Profile</a>
            <a href="projects.php" class="btn btn-primary btn-sm">Browse Projects</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Total Earned</small>
                <div class="fs-4 fw-bold text-success">$<?= number_format((float)$profile['total_earned'], 2) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Rating</small>
                <div class="fs-4 fw-bold text-warning">
                    <i class="bi bi-star-fill"></i> <?= number_format((float)$profile['rating_avg'], 1) ?>
                    <small class="text-muted fs-6">(<?= (int)$profile['total_reviews'] ?>)</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">My Services</small>
                <div class="fs-4 fw-bold"><?= $myServices ? $myServices->num_rows : 0 ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card p-3">
                <small class="text-muted">Proposals Sent</small>
                <div class="fs-4 fw-bold text-primary"><?= $myProposals ? $myProposals->num_rows : 0 ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card stat-card p-4 mb-4">
                <h5 class="fw-bold mb-3">Profile &amp; Skills</h5>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Headline</label>
                    <input type="text" id="fpHeadline" class="form-control" value="<?= e($profile['headline']) ?>" placeholder="e.g. ML & Python Developer">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Rate ($/hr)</label>
                        <input type="number" id="fpRate" class="form-control" value="<?= e($profile['hourly_rate']) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Experience (Yrs)</label>
                        <input type="number" id="fpExp" class="form-control" value="<?= e($profile['experience_years']) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Availability</label>
                        <select id="fpAvailability" class="form-select">
                            <option value="available" <?= $profile['availability'] === 'available' ? 'selected' : '' ?>>Available</option>
                            <option value="busy" <?= $profile['availability'] === 'busy' ? 'selected' : '' ?>>Busy</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Portfolio URL</label>
                        <input type="url" id="fpPortfolio" class="form-control" value="<?= e($profile['portfolio_url']) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">GitHub URL</label>
                        <input type="url" id="fpGithub" class="form-control" value="<?= e($profile['github_url']) ?>">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Bio</label>
                    <textarea id="fpBio" rows="3" class="form-control"><?= e($profile['bio']) ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Skills</label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php while ($sk = $allSkills->fetch_assoc()): ?>
                            <label class="badge skill-badge p-2 cursor-pointer">
                                <input type="checkbox" class="form-check-input me-1 skill-checkbox" value="<?= (int)$sk['id'] ?>"
                                    <?= in_array((int)$sk['id'], $mySkillIds, true) ? 'checked' : '' ?>>
                                <?= e($sk['name']) ?>
                            </label>
                        <?php endwhile; ?>
                    </div>
                </div>
                <button type="button" onclick="saveFreelancerProfile()" class="btn btn-dark w-100 fw-semibold">Save Profile</button>
            </div>

            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">Create a New Gig</h5>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Gig Title</label>
                    <input type="text" id="srvTitle" class="form-control" placeholder="e.g. I will build a custom PDF chatbot">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Category</label>
                    <select id="srvCategory" class="form-select">
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Price ($)</label>
                        <input type="number" id="srvPrice" class="form-control" value="400">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Delivery Days</label>
                        <input type="number" id="srvDays" class="form-control" value="5">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tools / Tech Stack</label>
                    <input type="text" id="srvTech" class="form-control" placeholder="PyTorch, HuggingFace, FastAPI">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Gig Cover Image</label>
                    <input type="file" id="srvImage" class="form-control form-control-sm" accept="image/*" onchange="previewGigImage(this)">
                    <img id="srvImagePreview" class="gig-preview-box mt-2" alt="Preview">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Description</label>
                    <textarea id="srvDesc" rows="3" class="form-control" placeholder="Describe what the buyer gets..."></textarea>
                </div>
                <button type="button" onclick="addService()" class="btn btn-primary w-100 fw-semibold">Publish Gig</button>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card stat-card p-4 mb-4">
                <h5 class="fw-bold mb-3">My Contracts</h5>
                <?php if ($myContracts && $myContracts->num_rows > 0): ?>
                    <div class="d-grid gap-3">
                        <?php while ($ct = $myContracts->fetch_assoc()):
                            $cid = (int)$ct['id'];
                            $msgs = Database::search("SELECT m.*, u.full_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.contract_id = $cid ORDER BY m.created_at ASC");
                        ?>
                            <div class="border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                    <div>
                                        <h6 class="fw-bold mb-0"><?= e($ct['title']) ?></h6>
                                        <small class="text-muted">Client: <?= e($ct['client_name']) ?> &bull; Amount: $<?= number_format($ct['agreed_amount'], 2) ?>
                                            <?php if ($ct['net_amount']): ?>(Your payout: <strong>$<?= number_format($ct['net_amount'], 2) ?></strong>)<?php endif; ?>
                                        </small>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <span class="badge <?= statusBadgeClass($ct['status']) ?>"><?= e(ucfirst($ct['status'])) ?></span>
                                        <?php if ($ct['payment_status']): ?>
                                            <span class="badge <?= statusBadgeClass($ct['payment_status']) ?>">Payment: <?= e(ucfirst($ct['payment_status'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (in_array($ct['status'], ['active', 'submitted'], true)): ?>
                                    <div class="bg-light rounded p-3 mb-2">
                                        <div class="small fw-bold mb-2">Submit Work</div>
                                        <input type="url" id="delivLink_<?= $cid ?>" class="form-control form-control-sm mb-2" value="<?= e($ct['deliverable_link'] ?? '') ?>" placeholder="GitHub repo or demo link">
                                        <textarea id="delivNotes_<?= $cid ?>" rows="2" class="form-control form-control-sm mb-2" placeholder="Notes for the client..."><?= e($ct['deliverable_notes'] ?? '') ?></textarea>
                                        <div class="d-flex gap-2">
                                            <button type="button" onclick="submitContractWork(<?= $cid ?>)" class="btn btn-success btn-sm">Submit Work</button>
                                            <button class="btn btn-outline-danger btn-sm" data-bs-toggle="collapse" data-bs-target="#flDispute_<?= $cid ?>">Open Dispute</button>
                                        </div>
                                    </div>

                                    <div class="collapse mb-2" id="flDispute_<?= $cid ?>">
                                        <div class="bg-danger-subtle rounded p-3">
                                            <input type="text" id="dispReason_<?= $cid ?>" class="form-control form-control-sm mb-2" placeholder="Reason">
                                            <textarea id="dispDesc_<?= $cid ?>" rows="2" class="form-control form-control-sm mb-2" placeholder="Describe the issue..."></textarea>
                                            <button type="button" onclick="openDispute(<?= $cid ?>)" class="btn btn-danger btn-sm">Submit Dispute</button>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-2 pt-2 border-top">
                                    <?php if ($msgs && $msgs->num_rows > 0): ?>
                                        <div class="small mb-2 d-grid gap-1">
                                            <?php while ($m = $msgs->fetch_assoc()): ?>
                                                <div><strong><?= e($m['full_name']) ?>:</strong> <?= e($m['message']) ?></div>
                                            <?php endwhile; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="input-group input-group-sm">
                                        <input type="text" id="msgInput_<?= $cid ?>" class="form-control" placeholder="Message client...">
                                        <button type="button" onclick="sendContractMessage(<?= $cid ?>)" class="btn btn-outline-secondary">Send</button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No contracts yet.</p>
                <?php endif; ?>
            </div>

            <div class="card stat-card p-4 mb-4">
                <h5 class="fw-bold mb-3">My Gigs</h5>
                <?php if ($myServices && $myServices->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr class="small text-muted">
                                    <th>Gig</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($s = $myServices->fetch_assoc()):
                                    $thumb = !empty($s['image_url']) ? $s['image_url'] : 'uploads/gigs/gig_rag_chatbot.png';
                                ?>
                                    <tr>
                                        <td class="small">
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= e($thumb) ?>" alt="" style="width:52px;height:34px;object-fit:cover;border-radius:3px;">
                                                <a href="service_details.php?id=<?= (int)$s['id'] ?>" class="fw-semibold text-dark text-decoration-none">
                                                    <?= e($s['title']) ?>
                                                </a>
                                            </div>
                                        </td>
                                        <td class="small"><?= e($s['category_name']) ?></td>
                                        <td class="small fw-bold">$<?= number_format($s['price'], 0) ?></td>
                                        <td><span class="badge <?= statusBadgeClass($s['status']) ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                                        <td>
                                            <button type="button" onclick="toggleService(<?= (int)$s['id'] ?>)" class="btn btn-outline-secondary btn-sm">
                                                <?= $s['status'] === 'active' ? 'Pause' : 'Activate' ?>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No gigs created yet.</p>
                <?php endif; ?>
            </div>

            <div class="card stat-card p-4">
                <h5 class="fw-bold mb-3">My Proposals</h5>
                <?php if ($myProposals && $myProposals->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr class="small text-muted">
                                    <th>Project</th>
                                    <th>Bid</th>
                                    <th>Delivery</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($pr = $myProposals->fetch_assoc()): ?>
                                    <tr>
                                        <td class="small"><a href="project_details.php?id=<?= (int)$pr['project_id'] ?>" class="text-decoration-none fw-semibold"><?= e($pr['project_title']) ?></a></td>
                                        <td class="small fw-bold">$<?= number_format($pr['bid_amount'], 0) ?></td>
                                        <td class="small"><?= (int)$pr['delivery_days'] ?> days</td>
                                        <td><span class="badge <?= statusBadgeClass($pr['status']) ?>"><?= e(ucfirst($pr['status'])) ?></span></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted small mb-0">No proposals sent yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
