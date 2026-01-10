<?php
session_start();
include 'db.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] == 'guest') {
        header("Location: guest_dashboard.php");
        exit();
    } elseif ($_SESSION['user_type'] == 'admin') {
        header("Location: admin_dashboard.php");
        exit();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - NAROCAFRA HOTEL</title>
    <meta name="description" content="Learn about Narocafra Hotel's history, mission, and commitment to luxury hospitality.">
    <meta name="keywords" content="about Narocafra Hotel, luxury hotel story, hotel mission, hospitality excellence">
    <meta property="og:title" content="About Us - NAROCAFRA HOTEL">
    <meta property="og:description" content="Discover our story of luxury, excellence, and commitment to creating unforgettable experiences.">
    <meta property="og:image" content="https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1600&q=80">
    <meta property="og:url" content="https://yourwebsite.com/about.php">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    :root {
        --primary: #1a1a1a;
        --secondary: #2d2d2d;
        --accent: #c19a6b;
        --gold: #d4af37;
        --light: #f8f8f8;
        --dark: #121212;
        --gray: #666666;
        --light-gray: #e0e0e0;
        --success: #28a745;
        --danger: #dc3545;
        --shadow: 0 4px 20px rgba(0,0,0,0.08);
        --radius: 8px;
        --transition: all 0.3s ease;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Montserrat', sans-serif;
        background: var(--light);
        color: var(--dark);
        line-height: 1.6;
        overflow-x: hidden;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    /* Header & Navigation */
    header {
        background: rgba(26, 26, 26, 0.95);
        padding: 20px 0;
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
        backdrop-filter: blur(10px);
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }

    .nav-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .logo {
        color: white;
        font-size: 28px;
        font-weight: 700;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 12px;
        font-family: 'Playfair Display', serif;
        letter-spacing: 1px;
    }

    .logo i {
        color: var(--gold);
        font-size: 24px;
    }

    .nav-links {
        display: flex;
        gap: 30px;
        align-items: center;
    }

    .nav-links a {
        color: white;
        text-decoration: none;
        font-weight: 500;
        padding: 8px 0;
        position: relative;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .nav-links a::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 0;
        height: 2px;
        background: var(--gold);
        transition: var(--transition);
    }

    .nav-links a:hover::after,
    .nav-links a.active::after {
        width: 100%;
    }

    /* Dropdown Styles */
    .dropdown {
        position: relative;
        display: inline-block;
    }

    .btn-login {
        background: var(--gold);
        color: var(--primary);
        font-weight: 600;
        padding: 10px 25px;
        border: none;
        border-radius: var(--radius);
        cursor: pointer;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: var(--transition);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-login:hover {
        background: #e0b340;
        transform: translateY(-2px);
    }

    .dropdown-content {
        display: none;
        position: absolute;
        background: white;
        min-width: 220px;
        box-shadow: var(--shadow);
        z-index: 1;
        border-radius: var(--radius);
        top: 100%;
        right: 0;
        margin-top: 10px;
        overflow: hidden;
        border: 1px solid var(--light-gray);
    }

    .dropdown-content a {
        color: var(--dark) !important;
        padding: 12px 20px;
        text-decoration: none;
        display: block;
        transition: var(--transition);
        font-size: 13px;
        border-bottom: 1px solid var(--light-gray);
    }

    .dropdown-content a:last-child {
        border-bottom: none;
    }

    .dropdown-content a:hover {
        background: var(--light);
        color: var(--gold) !important;
        padding-left: 25px;
    }

    .dropdown:hover .dropdown-content {
        display: block;
    }

    /* Hero Section - About */
    .about-hero {
        background: linear-gradient(rgba(26, 26, 26, 0.2), rgba(26, 26, 26, 0.1)),
                    url('https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1600&q=80');
        background-size: cover;
        background-position: center;
        height: 60vh;
        min-height: 500px;
        display: flex;
        align-items: center;
        color: white;
        margin-top: 80px;
        position: relative;
    }

    .about-hero-content {
        max-width: 800px;
        padding: 40px;
        background: rgba(26, 26, 26, 0.7);
        backdrop-filter: blur(10px);
        border-radius: var(--radius);
        margin-left: 10%;
        animation: fadeInUp 1s ease-out;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(40px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .about-hero h1 {
        font-size: 48px;
        margin-bottom: 20px;
        font-weight: 700;
        line-height: 1.2;
        font-family: 'Playfair Display', serif;
        color: white;
    }

    .about-hero p {
        font-size: 18px;
        opacity: 0.9;
        color: rgba(255,255,255,0.9);
        max-width: 600px;
    }

    /* About Content */
    .about-content {
        padding: 80px 0;
    }

    .section-title {
        text-align: center;
        margin-bottom: 50px;
    }

    .section-title h2 {
        font-size: 36px;
        color: var(--primary);
        margin-bottom: 15px;
        font-family: 'Playfair Display', serif;
        font-weight: 600;
    }

    .section-title p {
        color: var(--gray);
        max-width: 600px;
        margin: 0 auto;
        font-size: 16px;
    }

    /* Our Story Section */
    .our-story {
        background: white;
        border-radius: var(--radius);
        padding: 50px;
        box-shadow: var(--shadow);
        margin-bottom: 60px;
        border: 1px solid var(--light-gray);
    }

    .story-content {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 50px;
        align-items: center;
    }

    .story-text h3 {
        font-size: 28px;
        color: var(--primary);
        margin-bottom: 20px;
        font-family: 'Playfair Display', serif;
    }

    .story-text p {
        margin-bottom: 20px;
        color: var(--dark);
        line-height: 1.8;
    }

    .story-image img {
        width: 100%;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
    }

    /* Mission & Vision */
    .mission-vision {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        margin: 60px 0;
    }

    .mv-card {
        background: white;
        padding: 40px 30px;
        border-radius: var(--radius);
        text-align: center;
        box-shadow: var(--shadow);
        transition: var(--transition);
        border: 1px solid var(--light-gray);
    }

    .mv-card:hover {
        transform: translateY(-10px);
        border-color: var(--gold);
    }

    .mv-icon {
        background: var(--gold);
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 25px;
    }

    .mv-icon i {
        font-size: 32px;
        color: white;
    }

    .mv-card h3 {
        font-size: 24px;
        color: var(--primary);
        margin-bottom: 15px;
        font-family: 'Playfair Display', serif;
    }

    .mv-card p {
        color: var(--gray);
        line-height: 1.6;
    }

    /* Values Section */
    .values-section {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        padding: 80px 0;
        margin: 60px 0;
    }

    .values-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
        margin-top: 40px;
    }

    .value-card {
        background: rgba(255,255,255,0.1);
        padding: 30px;
        border-radius: var(--radius);
        text-align: center;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
        transition: var(--transition);
    }

    .value-card:hover {
        transform: translateY(-5px);
        background: rgba(255,255,255,0.15);
        border-color: var(--gold);
    }

    .value-icon {
        font-size: 40px;
        color: var(--gold);
        margin-bottom: 20px;
    }

    .value-card h4 {
        font-size: 20px;
        margin-bottom: 15px;
        font-family: 'Playfair Display', serif;
    }

    .value-card p {
        opacity: 0.9;
        line-height: 1.6;
    }

    /* Footer */
    footer {
        background: var(--primary);
        color: white;
        padding: 60px 0 30px;
    }

    .footer-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 40px;
        margin-bottom: 40px;
    }

    .footer-column h3 {
        font-size: 18px;
        margin-bottom: 20px;
        color: var(--gold);
        font-family: 'Playfair Display', serif;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .footer-column p {
        color: rgba(255,255,255,0.7);
        margin-bottom: 20px;
        font-size: 14px;
        line-height: 1.6;
    }

    .footer-links {
        list-style: none;
    }

    .footer-links li {
        margin-bottom: 10px;
    }

    .footer-links a {
        color: rgba(255,255,255,0.7);
        text-decoration: none;
        transition: var(--transition);
        font-size: 14px;
    }

    .footer-links a:hover {
        color: var(--gold);
        padding-left: 5px;
    }

    .social-links {
        display: flex;
        gap: 15px;
        margin-top: 20px;
    }

    .social-links a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        color: white;
        transition: var(--transition);
    }

    .social-links a:hover {
        background: var(--gold);
        color: var(--primary);
        transform: translateY(-3px);
    }

    .footer-bottom {
        text-align: center;
        padding-top: 30px;
        border-top: 1px solid rgba(255,255,255,0.1);
        color: rgba(255,255,255,0.5);
        font-size: 14px;
    }

    /* Call to Action */
    .cta-section {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        text-align: center;
        padding: 80px 0;
        margin-top: 60px;
    }

    .cta-content h2 {
        font-size: 36px;
        margin-bottom: 20px;
        font-family: 'Playfair Display', serif;
    }

    .cta-content p {
        font-size: 18px;
        opacity: 0.9;
        margin-bottom: 30px;
        max-width: 600px;
        margin-left: auto;
        margin-right: auto;
        line-height: 1.6;
    }

    .btn-primary {
        display: inline-block;
        background: var(--gold);
        color: var(--primary);
        padding: 15px 40px;
        border-radius: var(--radius);
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        transition: var(--transition);
        border: none;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .btn-primary:hover {
        background: #e0b340;
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }

    .btn-secondary {
        display: inline-block;
        background: transparent;
        color: var(--gold);
        padding: 15px 40px;
        border-radius: var(--radius);
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
        transition: var(--transition);
        border: 2px solid var(--gold);
        cursor: pointer;
        margin-left: 15px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .btn-secondary:hover {
        background: rgba(212, 175, 55, 0.1);
        transform: translateY(-3px);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .nav-links {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--primary);
            flex-direction: column;
            padding: 20px;
            gap: 15px;
            box-shadow: var(--shadow);
        }
        
        .nav-links.active {
            display: flex;
        }
        
        .about-hero {
            margin-top: 70px;
            min-height: 400px;
        }
        
        .about-hero-content {
            margin: 20px;
            padding: 30px;
        }
        
        .about-hero h1 {
            font-size: 32px;
        }
        
        .story-content {
            grid-template-columns: 1fr;
            gap: 30px;
        }
        
        .our-story {
            padding: 30px;
        }
        
        .mission-vision {
            grid-template-columns: 1fr;
        }
        
        .mobile-menu-btn {
            display: block;
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 5px;
        }
        
        .dropdown-content {
            position: static;
            width: 100%;
            margin-top: 10px;
        }
        
        .btn-secondary {
            margin-left: 0;
            margin-top: 15px;
            width: 100%;
        }
    }

    @media (min-width: 769px) {
        .mobile-menu-btn {
            display: none;
        }
    }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container nav-container">
            <a href="index.php" class="logo">
                <i class="fas fa-hotel"></i>
                NAROCAFRA HOTEL
            </a>
            
            <button class="mobile-menu-btn">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="index.php#rooms">Rooms</a>
                <a href="about.php" class="active">About</a>
                <a href="index.php#contact">Contact</a>
                
                <?php if (isset($_SESSION['user_type'])): ?>
                    <!-- If logged in, show profile dropdown -->
                    <div class="dropdown">
                        <button class="btn-login">
                            <i class="fas fa-user-circle"></i> 
                            <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
                        </button>
                        <div class="dropdown-content">
                            <?php if ($_SESSION['user_type'] == 'guest'): ?>
                                <a href="guest_dashboard.php">My Dashboard</a>
                                <a href="my_bookings.php">My Bookings</a>
                                <a href="profile.php">My Profile</a>
                            <?php else: ?>
                                <a href="admin_dashboard.php">Admin Dashboard</a>
                                <a href="manage_rooms.php">Manage Rooms</a>
                                <a href="manage_reservations.php">Reservations</a>
                            <?php endif; ?>
                            <a href="logout.php">Logout</a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- If not logged in, show login button -->
                    <button class="btn-login" onclick="window.location.href='index.php'">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="about-hero">
        <div class="about-hero-content">
            <h1>Our Story of Calm & Comfort</h1>
            <p>A thoughtfully designed stay where simplicity, warmth, and quiet luxury come together</p>
        </div>
    </section>

    <!-- About Content -->
    <div class="about-content">
        <div class="container">
            <!-- Our Story Section -->
            <section class="our-story">
                <div class="story-content">
                    <div class="story-text">
                        <h3>Welcome to Narocafra Hotel</h3>
                        <p>Narocafra Hotel is a space where calm meets comfort. Designed with a soft, modern aesthetic, our hotel offers a relaxing escape from the busy rhythm of the city.</p>
                        <p>Every corner is thoughtfully styled to create a peaceful and cozy atmosphere clean lines, warm tones, and subtle details that invite guests to slow down and feel at ease. Our approach to hospitality is simple: comfort, balance, and genuine care..</p>
                        <p>At Narocafra Hotel, we believe that a beautiful space creates a beautiful experience quiet, effortless, and memorable.</p>
                    </div>
                    <div class="story-image">
                        <img src="https://images.unsplash.com/photo-1561501900-3701fa6a0864?auto=format&fit=crop&w=800&q=80" alt="Narocafra Hotel Lobby">
                    </div>
                </div>
            </section>

            <!-- Mission & Vision -->
            <div class="mission-vision">
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h3>Our Mission</h3>
                    <p>To create a calm and comfortable space where guests can relax, unwind, and feel genuinely cared for through thoughtful service and well-designed accommodations.</p>
                </div>
                
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3>Our Vision</h3>
                    <p>To become a hotel known for its serene atmosphere, timeless aesthetic, and meaningful guest experiences that feel effortless and personal.</p>
                </div>
                
                <div class="mv-card">
                    <div class="mv-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h3>Our Promise</h3>
                    <p>We promise a peaceful stay, warm hospitality, and attention to detail that makes every moment feel simple, smooth, and memorable.</p>
                </div>
            </div>

            <!-- Values Section -->
            <section class="values-section">
                <div class="container">
                    <div class="section-title">
                        <h2 style="color: white;">Our Core Values</h2>
                        <p style="color: rgba(255,255,255,0.8);">The principles that guide everything we do</p>
                    </div>
                    
                    <div class="values-grid">
                        <div class="value-card">
                            <div class="value-icon">
                                <i class="fas fa-heart"></i>
                            </div>
                            <h4>Excellence</h4>
                            <p>We pursue perfection in every detail, from room service to guest experiences.</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <h4>Hospitality</h4>
                            <p>Warm, genuine service that makes every guest feel valued and special.</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">
                                <i class="fas fa-leaf"></i>
                            </div>
                            <h4>Sustainability</h4>
                            <p>Commitment to eco-friendly practices and responsible luxury.</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <h4>Innovation</h4>
                            <p>Continuously evolving to offer cutting-edge amenities and services.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Call to Action -->
            <section class="cta-section">
                <div class="container">
                    <div class="cta-content">
                        <h2>Experience Narocafra Luxury</h2>
                        <p>Join us for an unforgettable stay where every moment is crafted with care and excellence. Book your luxury experience today.</p>
                        <a href="index.php#rooms" class="btn-primary">View Our Rooms</a>
                        <a href="index.php#contact" class="btn-secondary">Contact Us</a>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>NAROCAFRA HOTEL</h3>
                    <p>Experience luxury redefined. Book your stay with us for an unforgettable experience.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="index.php#rooms">Rooms</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="index.php#contact">Contact</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Contact Info</h3>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i> 123 Luxury Street, Manila</li>
                        <li><i class="fas fa-phone"></i> +63 123 456 7890</li>
                        <li><i class="fas fa-envelope"></i> info@narocafrahotel.com</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> NAROCAFRA HOTEL. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
    // Mobile menu toggle
    document.addEventListener('DOMContentLoaded', function() {
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const navLinks = document.querySelector('.nav-links');
        
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function() {
                navLinks.classList.toggle('active');
            });
        }
        
        // Close mobile menu when clicking on a link
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', function() {
                navLinks.classList.remove('active');
            });
        });
        
        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href !== '#') {
                    e.preventDefault();
                    const target = document.querySelector(href);
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                        
                        // Close mobile menu if open
                        if (window.innerWidth <= 768) {
                            navLinks.classList.remove('active');
                        }
                    }
                }
            });
        });
    });
    </script>
</body>
</html>