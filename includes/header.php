<?php
require_once __DIR__ . "/auth.php";
$user = currentUser();
$pageTitle = $pageTitle ?? "GigCraft | Freelance Tech & ML Services";
$currentPage = basename($_SERVER["PHP_SELF"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<header class="sticky-top">
    <nav class="navbar navbar-expand-lg site-navbar py-2">
        <div class="container">
            <a class="site-logo me-3" href="index.php">
                
                <span>Gig<span class="site-logo-accent">Craft</span></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <form action="services.php" method="GET" class="d-flex header-search my-2 my-lg-0 me-auto">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Search gigs (e.g. chatbot, YOLO, forecast)">
                    <button class="btn btn-primary btn-sm px-3" type="submit"><i class="bi bi-search"></i></button>
                </form>

                <ul class="navbar-nav align-items-lg-center ms-lg-3 gap-1">
                    <li class="nav-item">
                        <a class="nav-link site-nav-link <?= $currentPage === 'services.php' ? 'active' : '' ?>" href="services.php">Explore Gigs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link site-nav-link <?= $currentPage === 'projects.php' ? 'active' : '' ?>" href="projects.php">Buyer Requests</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link site-nav-link <?= $currentPage === 'freelancers.php' ? 'active' : '' ?>" href="freelancers.php">Sellers</a>
                    </li>

                    <?php if ($user): ?>
                        <li class="nav-item ms-lg-1">
                            <a href="<?= e(dashboardUrlForRole($user['role'])) ?>" class="btn btn-primary btn-sm">
                                <?= e(ucfirst($user['role'])) ?> Dashboard
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle site-nav-link" href="#" data-bs-toggle="dropdown">
                                <?= e($user['full_name']) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text small text-muted">Role: <?= e(ucfirst($user['role'])) ?></span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= e(dashboardUrlForRole($user['role'])) ?>">Dashboard</a></li>
                                <li><a class="dropdown-item text-danger" href="logout.php">Sign Out</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link site-nav-link" href="register.php">Become a Seller</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link site-nav-link" href="login.php">Sign In</a>
                        </li>
                        <li class="nav-item ms-lg-1">
                            <a href="register.php" class="btn btn-outline-primary btn-sm px-3">Join</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
    <div id="appToast" class="toast align-items-center border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-medium" id="appToastBody">Saved.</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<main class="flex-grow-1">
