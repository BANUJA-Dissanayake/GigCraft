<?php
$pageTitle = "Join GigCraft";
require_once "includes/header.php";

if (isLoggedIn()) {
    header("Location: " . dashboardUrlForRole(currentRole()));
    exit;
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card stat-card p-4">
                <h4 class="fw-bold mb-1">Create Account</h4>
                <p class="text-muted small mb-4">Sign up as a client to post projects or as a freelancer to offer services.</p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" id="regName" class="form-control" placeholder="Your full name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">I want to</label>
                        <select id="regRole" class="form-select">
                            <option value="client">Hire AI Freelancers (Client)</option>
                            <option value="freelancer">Work as a Freelancer</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" id="regEmail" class="form-control" placeholder="you@example.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" id="regPhone" class="form-control" placeholder="+94 77 000 0000">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Country</label>
                        <input type="text" id="regCountry" class="form-control" value="Sri Lanka">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" id="regPassword" class="form-control" placeholder="At least 6 characters">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Confirm Password</label>
                        <input type="password" id="regCpassword" class="form-control" placeholder="Confirm password">
                    </div>
                </div>

                <button type="button" onclick="registerUser()" class="btn btn-primary w-100 mt-4 fw-semibold">
                    Create Account
                </button>
                <div class="text-center mt-3 small">
                    Already have an account? <a href="login.php" class="fw-semibold text-decoration-none">Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once "includes/footer.php"; ?>
