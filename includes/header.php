<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data Management System</title>

    <!--CSS-->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">    
    <link href="https://cdn.datatables.net/v/dt/dt-2.3.3/datatables.min.css" rel="stylesheet" integrity="sha384-C0ogMvg31Mu1GWzYxEEobPIlBlGbp/DY94Le4M9y/HFd9VGLT1zWL7MErNMsM2x6" crossorigin="anonymous">     
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
    
    <!--JS-->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js" integrity="sha384-DfXdz2htPH0lsSSs5nCTpuj/zy4C+OGpamoFVy38MVBnE+IbbVYUew+OrCXaRkfj" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-Fy6S3B9q64WdZWQUiU+q4/2Lc9npb8tCaSX9FK7E8HnRr0Jz8D6OP9dO5Vg3Q9ct" crossorigin="anonymous"></script>
    <script src="https://cdn.datatables.net/v/dt/dt-2.3.3/datatables.min.js" integrity="sha384-qyN6ZT87DHLvgCDC+GYE3myTUDGpz3swpW19cYxOh4oa/8GNSGPMteQwbyM6Ot0D" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php
    // Get the current page filename
    $current_page = basename($_SERVER['PHP_SELF']);

    // Define which pages belong to which section
    $page_sections = [
        'dashboard.php' => 'dashboard',
        'brands.php' => 'brands',
        'categories.php' => 'categories',
        'items.php' => 'items',
        'login.php' => 'login',
        'register.php' => 'register'
    ];

    // Default to current page if not in our mapping
    $current_section = isset($page_sections[$current_page]) ? $page_sections[$current_page] : $current_page;
    ?>
    
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Master Data Management System</a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item <?php echo ($current_section == 'dashboard') ? 'active' : ''; ?>">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item <?php echo ($current_section == 'brands') ? 'active' : ''; ?>">
                        <a class="nav-link" href="brands.php">Brands</a>
                    </li>
                    <li class="nav-item <?php echo ($current_section == 'categories') ? 'active' : ''; ?>">
                        <a class="nav-link" href="categories.php">Categories</a>
                    </li>
                    <li class="nav-item <?php echo ($current_section == 'items') ? 'active' : ''; ?>">
                        <a class="nav-link" href="items.php">Items</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <span class="navbar-text mr-3 text-light">Hello, <b><?php echo $_SESSION['name']; ?></b></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger font-weight-bold" href="logout.php">Logout</a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item <?php echo ($current_page == 'login.php') ? 'active' : ''; ?>">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <li class="nav-item <?php echo ($current_page == 'register.php') ? 'active' : ''; ?>">
                        <a class="nav-link" href="register.php">Register</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-4" style="margin-top: 80px !important;">