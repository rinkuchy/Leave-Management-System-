<?php
session_start();
// require_once 'config.php'; // Not needed for this page unless you add DB content later
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - Leave Management System</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <!-- INTERNAL CSS -->
    <style>
        /* General Styles */
        body {
            margin: 0;
            font-family: 'Arial', sans-serif;
            background-color: #f9fafc;
            color: #333;
        }

        /* Navbar */
        header .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #007bff;
            padding: 10px 20px;
            color: #fff;
        }

        header .navbar h1 {
            font-size: 24px;
        }

        header .navbar nav {
            display: flex;
            gap: 15px;
        }

        header .navbar nav a {
            color: #fff;
            text-decoration: none;
            font-size: 14px;
            padding: 5px 10px;
            border-radius: 4px;
        }

        header .navbar nav a:hover,
        header .navbar nav a.active {
            background-color: #0056b3;
        }

        /* About Us Section */
        .about-us {
            padding: 40px 20px;
            background-color: #fff;
        }

        .about-us .container {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }

        .about-us h2 {
            font-size: 32px;
            margin-bottom: 20px;
            color: #007bff;
        }

        .about-us p {
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 30px;
            color: #666;
        }

        /* Content Sections */
        .content {
            margin-top: 30px;
        }

        .content .section {
            margin-bottom: 30px;
            text-align: left;
        }

        .content .section h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #333;
        }

        .content .section p {
            font-size: 14px;
            line-height: 1.6;
            color: #555;
        }

        .content .section ul {
            list-style: none;
            padding: 0;
        }

        .content .section ul li {
            font-size: 14px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }

        .content .section ul li i {
            margin-right: 8px;
            color: #28a745;
        }

        /* Footer */
        footer {
            text-align: center;
            margin-top: 40px;
            padding: 10px 0;
            background-color: #f4f4f4;
            font-size: 14px;
            color: #555;
        }

        footer p {
            margin: 0;
        }
    </style>
</head>

<body>
    <header>
        <div class="navbar">
            <h1><i class="fas fa-calendar-alt"></i> Leave Management System</h1>
            <nav>
                <a href="index.php">Home</a>
                <a href="aboutus.php" class="active">About Us</a>
                <a href="admin_login.php">Admin Login</a>
            </nav>
        </div>
    </header>

    <section class="about-us">
        <div class="container">
            <h2>About Us</h2>
            <p>Welcome to the <strong>Leave Management System</strong>, your all-in-one platform for managing leaves and attendance efficiently and effectively.</p>
            
            <div class="content">
                <div class="section">
                    <h3>Our Mission</h3>
                    <p>To provide organizations with a seamless, user-friendly platform for managing leave requests, tracking attendance, and improving workplace transparency.</p>
                </div>

                <div class="section">
                    <h3>Our Vision</h3>
                    <p>To become the leading leave management solution, empowering businesses to thrive with better time-off management.</p>
                </div>

                <div class="section">
                    <h3>Why Choose Us?</h3>
                    <ul>
                        <li><i class="fas fa-check"></i> User-Friendly Interface</li>
                        <li><i class="fas fa-check"></i> Secure and Reliable</li>
                        <li><i class="fas fa-check"></i> Scalable Solution</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Leave Management System. All Rights Reserved.</p>
    </footer>

</body>
</html>
