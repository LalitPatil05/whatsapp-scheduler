<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WhatsApp Scheduler</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .navbar-brand { font-weight: bold; }
        .sidebar { min-height: 100vh; }
        .demo-alert {
            background: #ffc107;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            text-align: center;
            font-weight: bold;
        }
        @media (max-width: 768px) {
            .sidebar { min-height: auto; }
        }
    </style>
</head>
<body>
    <?php if(isset($_SESSION['user_id'])): ?>
    
    <!-- Demo Mode Alert -->
    <?php if(isset($_SESSION['demo_mode'])): ?>
    <div class="demo-alert">
        🚀 DEMO MODE - Data will reset on page refresh
    </div>
    <?php endif; ?>
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fab fa-whatsapp"></i> WhatsApp Scheduler
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                </span>
                <a class="nav-link" href="<?php echo dirname($_SERVER['PHP_SELF']) == '/whatsapp-scheduler' ? 'logout.php' : '../logout.php'; ?>">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="/whatsapp-scheduler/index.php">
                                <i class="fas fa-home"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/whatsapp-scheduler/compose.php">
                                <i class="fas fa-edit"></i> Compose Message
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/whatsapp-scheduler/contacts.php">
                                <i class="fas fa-address-book"></i> Contacts
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/whatsapp-scheduler/templates.php">
                                <i class="fas fa-sticky-note"></i> Templates
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/whatsapp-scheduler/schedule.php">
                                <i class="fas fa-clock"></i> Scheduled
                            </a>
                        <li class="nav-item">
                            <a class="nav-link" href="/whatsapp-scheduler/bulk/compose.php">
                                <i class="fas fa-users"></i> Bulk Message
                            </a>
                        <li class="nav-item">
                            <a class="nav-link" href="/whatsapp-scheduler/campaigns/index.php">
                                <i class="fas fa-rocket"></i> Campaigns
                            </a>
                        <li class="nav-item">
                            <a class="nav-link" href="/whatsapp-scheduler/analytics/">
                                <i class="fas fa-chart-bar"></i> Analytics
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/whatsapp-scheduler/history.php">
                                <i class="fas fa-history"></i> History
                            </a>
                        </li>
                        <li class="nav-item">
                        <a class="nav-link" href="/whatsapp-scheduler/admin/settings.php">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                    </li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <?php endif; ?>