<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Essential CRM'; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo APP_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo APP_URL; ?>">
                <i class="fas fa-atom"></i> Essential CRM
            </a>
            
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_URL; ?>/pages/dashboard.php">
                            <i class="fas fa-chart-line"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_URL; ?>/pages/leads.php">
                            <i class="fas fa-building"></i> Leads
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_URL; ?>/pages/todays-25.php">
                            <i class="fas fa-tasks"></i> Today's 25
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_URL; ?>/pages/meeting-mode.php">
                            <i class="fas fa-handshake"></i> Meeting Mode
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo APP_URL; ?>/pages/tasks.php">
                            <i class="fas fa-check-square"></i> Do List
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" 
                           data-toggle="dropdown">
                            <i class="fas fa-cog"></i> More
                        </a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="<?php echo APP_URL; ?>/pages/templates.php">
                                <i class="fas fa-file-alt"></i> Templates
                            </a>
                            <a class="dropdown-item" href="<?php echo APP_URL; ?>/pages/documents.php">
                                <i class="fas fa-folder"></i> Documents
                            </a>
                            <a class="dropdown-item" href="<?php echo APP_URL; ?>/pages/analytics.php">
                                <i class="fas fa-chart-bar"></i> Analytics
                            </a>
                        </div>
                    </li>
                </ul>
                
                <span class="navbar-text text-white">
                    <i class="fas fa-calendar"></i> <?php echo date('M j, Y'); ?>
                </span>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid mt-4">
