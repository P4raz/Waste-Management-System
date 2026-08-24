<?php
// =============================================
// LANDING PAGE - COMPLETE REWRITE
// =============================================

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../includes/config.php';

// =============================================
// AUTHENTICATION CHECK - Fix for redirect
// =============================================
// Check if user is logged in
$isLoggedIn = false;
$userData = null;

if (isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0) {
    $db = db();
    $userData = $db->fetch(
        "SELECT user_id, full_name, email, role, is_active, is_verified FROM users WHERE user_id = ?",
        [$_SESSION['user_id']]
    );
    
    // If user exists and is active, redirect to dashboard
    if ($userData && isset($userData['is_active']) && $userData['is_active'] == 1) {
        $isLoggedIn = true;
        header('Location: dashboard.php');
        exit;
    } else {
        // User doesn't exist or is inactive - clear session
        $_SESSION = array();
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 86400, '/');
        }
        session_destroy();
        // Start fresh session
        session_start();
    }
}

// Get all areas for display
$db = db();
$areas = $db->fetchAll("SELECT area_id, area_name FROM areas WHERE is_active = 1 ORDER BY area_name");
if (!is_array($areas)) {
    $areas = array();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lusaka Waste Management System - Smart Waste Solutions</title>
    
    <!-- Font Awesome 6 (Free) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        /* =============================================
           COMPLETE LANDING PAGE STYLES
           ============================================= */
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #ffffff;
            color: #1a1a1a;
            overflow-x: hidden;
        }
        
        /* =============================================
           NAVIGATION
           ============================================= */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 1px 20px rgba(0, 0, 0, 0.08);
            padding: 0 40px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: all 0.3s ease;
            height: 80px;
            display: flex;
            align-items: center;
        }
        
        .navbar.scrolled {
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.12);
            background: rgba(255, 255, 255, 0.98);
        }
        
        .navbar-container {
            max-width: 1280px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        
        .navbar-brand .brand-icon {
            font-size: 32px;
            color: #2e7d32;
            background: rgba(46, 125, 50, 0.1);
            padding: 8px;
            border-radius: 12px;
        }
        
        .navbar-brand .brand-text {
            font-size: 22px;
            font-weight: 800;
            color: #1a1a1a;
            letter-spacing: -0.5px;
        }
        
        .navbar-brand .brand-text span {
            color: #2e7d32;
        }
        
        .navbar-menu {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .navbar-menu a {
            color: #4a4a4a;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .navbar-menu a:hover {
            background: rgba(46, 125, 50, 0.08);
            color: #2e7d32;
        }
        
        .navbar-menu a.active {
            color: #2e7d32;
            background: rgba(46, 125, 50, 0.1);
        }
        
        .navbar-menu .btn-nav-primary {
            background: #2e7d32;
            color: white;
            padding: 10px 24px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .navbar-menu .btn-nav-primary:hover {
            background: #1b5e20;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.3);
        }
        
        .navbar-menu .btn-nav-secondary {
            background: transparent;
            color: #2e7d32;
            border: 2px solid #2e7d32;
            padding: 8px 22px;
            border-radius: 10px;
            font-weight: 600;
        }
        
        .navbar-menu .btn-nav-secondary:hover {
            background: #2e7d32;
            color: white;
            transform: translateY(-2px);
        }
        
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: #1a1a1a;
            cursor: pointer;
            padding: 8px;
        }
        
        /* =============================================
           HERO SECTION
           ============================================= */
        .hero {
            padding: 160px 20px 100px;
            background: linear-gradient(165deg, #f8faf8 0%, #e8f5e9 40%, #c8e6c9 100%);
            position: relative;
            overflow: hidden;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(46, 125, 50, 0.08) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .hero::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(46, 125, 50, 0.05) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .hero .container {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
            position: relative;
            z-index: 1;
        }
        
        .hero-content h1 {
            font-size: 52px;
            font-weight: 900;
            line-height: 1.1;
            margin-bottom: 24px;
            color: #1a1a1a;
            letter-spacing: -1.5px;
        }
        
        .hero-content h1 .highlight {
            background: linear-gradient(135deg, #2e7d32, #4caf50);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-content p {
            font-size: 18px;
            line-height: 1.7;
            color: #4a4a4a;
            margin-bottom: 36px;
            max-width: 520px;
        }
        
        .hero-buttons {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }
        
        .btn-hero-primary {
            background: #2e7d32;
            color: white;
            padding: 16px 36px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 30px rgba(46, 125, 50, 0.3);
        }
        
        .btn-hero-primary:hover {
            background: #1b5e20;
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(46, 125, 50, 0.4);
        }
        
        .btn-hero-secondary {
            background: rgba(255, 255, 255, 0.9);
            color: #2e7d32;
            padding: 16px 36px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            border: 2px solid rgba(46, 125, 50, 0.2);
        }
        
        .btn-hero-secondary:hover {
            background: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-color: #2e7d32;
        }
        
        .hero-stats {
            display: flex;
            gap: 40px;
            margin-top: 48px;
            padding-top: 40px;
            border-top: 1px solid rgba(46, 125, 50, 0.15);
        }
        
        .hero-stat .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: #2e7d32;
            display: block;
        }
        
        .hero-stat .stat-label {
            font-size: 14px;
            color: #6c757d;
            font-weight: 500;
        }
        
        .hero-visual {
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }
        
        .hero-visual .visual-box {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(20px);
            padding: 40px;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 480px;
            border: 1px solid rgba(255, 255, 255, 0.8);
        }
        
        .feature-preview-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            border-radius: 12px;
            transition: all 0.3s ease;
            cursor: default;
        }
        
        .feature-preview-item:hover {
            background: rgba(46, 125, 50, 0.05);
            transform: translateX(4px);
        }
        
        .feature-preview-item .fp-icon {
            width: 48px;
            height: 48px;
            background: rgba(46, 125, 50, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #2e7d32;
            flex-shrink: 0;
        }
        
        .feature-preview-item .fp-content h4 {
            font-size: 15px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 2px;
        }
        
        .feature-preview-item .fp-content p {
            font-size: 13px;
            color: #6c757d;
            margin: 0;
        }
        
        /* Floating elements */
        .float-element {
            position: absolute;
            font-size: 24px;
            opacity: 0.3;
            animation: float 6s ease-in-out infinite;
        }
        
        .float-element-1 { top: 10%; left: 5%; animation-delay: 0s; }
        .float-element-2 { bottom: 15%; right: 8%; animation-delay: 2s; }
        .float-element-3 { top: 20%; right: 20%; animation-delay: 4s; font-size: 32px; }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }
        
        /* =============================================
           FEATURES SECTION
           ============================================= */
        .features {
            padding: 100px 20px;
            background: #ffffff;
        }
        
        .features .container {
            max-width: 1280px;
            margin: 0 auto;
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }
        
        .section-header .section-tag {
            display: inline-block;
            background: rgba(46, 125, 50, 0.1);
            color: #2e7d32;
            padding: 6px 18px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 16px;
        }
        
        .section-header h2 {
            font-size: 40px;
            font-weight: 800;
            color: #1a1a1a;
            margin-bottom: 12px;
            letter-spacing: -1px;
        }
        
        .section-header p {
            font-size: 18px;
            color: #6c757d;
            max-width: 560px;
            margin: 0 auto;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }
        
        .feature-card {
            background: #f8faf8;
            padding: 40px 30px;
            border-radius: 20px;
            transition: all 0.4s ease;
            border: 1px solid rgba(0, 0, 0, 0.04);
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #2e7d32, #4caf50);
            opacity: 0;
            transition: all 0.4s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            background: #ffffff;
        }
        
        .feature-card:hover::before {
            opacity: 1;
        }
        
        .feature-card .icon-wrapper {
            width: 64px;
            height: 64px;
            background: rgba(46, 125, 50, 0.1);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #2e7d32;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .feature-card:hover .icon-wrapper {
            background: #2e7d32;
            color: white;
            transform: scale(1.05) rotate(-5deg);
        }
        
        .feature-card h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 12px;
            color: #1a1a1a;
        }
        
        .feature-card p {
            font-size: 15px;
            line-height: 1.7;
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        .feature-card .feature-link {
            color: #2e7d32;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .feature-card .feature-link:hover {
            gap: 12px;
        }
        
        /* =============================================
           AREAS SECTION
           ============================================= */
        .areas-section {
            padding: 100px 20px;
            background: #f8faf8;
        }
        
        .areas-section .container {
            max-width: 1280px;
            margin: 0 auto;
        }
        
        .areas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-top: 40px;
        }
        
        .area-tag {
            background: white;
            padding: 18px 24px;
            border-radius: 14px;
            text-align: center;
            font-weight: 500;
            color: #1a1a1a;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.06);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .area-tag i {
            color: #2e7d32;
            font-size: 16px;
        }
        
        .area-tag:hover {
            background: #2e7d32;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.2);
        }
        
        .area-tag:hover i {
            color: white;
        }
        
        /* =============================================
           CTA SECTION
           ============================================= */
        .cta-section {
            padding: 100px 20px;
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            position: relative;
            overflow: hidden;
        }
        
        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.05) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .cta-section .container {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        .cta-section h2 {
            font-size: 42px;
            font-weight: 800;
            color: white;
            margin-bottom: 16px;
            letter-spacing: -1px;
        }
        
        .cta-section p {
            font-size: 18px;
            color: rgba(255, 255, 255, 0.85);
            margin-bottom: 36px;
            max-width: 560px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .cta-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-cta-primary {
            background: white;
            color: #2e7d32;
            padding: 16px 40px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
        }
        
        .btn-cta-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
        }
        
        .btn-cta-secondary {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            padding: 16px 40px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            border: 2px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
        }
        
        .btn-cta-secondary:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-3px);
            border-color: white;
        }
        
        /* =============================================
           FOOTER
           ============================================= */
        .footer {
            background: #0d1b0d;
            color: rgba(255, 255, 255, 0.7);
            padding: 60px 20px 30px;
        }
        
        .footer .container {
            max-width: 1280px;
            margin: 0 auto;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
            padding-bottom: 40px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        
        .footer-brand .brand-text {
            font-size: 24px;
            font-weight: 800;
            color: white;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .footer-brand .brand-text i {
            color: #4caf50;
        }
        
        .footer-brand p {
            font-size: 14px;
            line-height: 1.8;
            max-width: 320px;
        }
        
        .footer h4 {
            color: white;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        
        .footer a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            display: block;
            padding: 6px 0;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .footer a:hover {
            color: white;
            padding-left: 4px;
        }
        
        .footer-social {
            display: flex;
            gap: 12px;
            margin-top: 16px;
        }
        
        .footer-social a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            font-size: 18px;
        }
        
        .footer-social a:hover {
            background: rgba(46, 125, 50, 0.3);
            color: white;
            padding-left: 0;
        }
        
        .footer-bottom {
            text-align: center;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.4);
        }
        
        /* =============================================
           RESPONSIVE DESIGN
           ============================================= */
        @media (max-width: 1024px) {
            .hero .container {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 40px;
            }
            
            .hero-content p {
                margin-left: auto;
                margin-right: auto;
            }
            
            .hero-buttons {
                justify-content: center;
            }
            
            .hero-stats {
                justify-content: center;
            }
            
            .hero-visual .visual-box {
                max-width: 100%;
            }
            
            .footer-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .navbar {
                padding: 0 20px;
                height: 70px;
            }
            
            .navbar-menu {
                display: none;
                position: absolute;
                top: 70px;
                left: 0;
                right: 0;
                background: white;
                padding: 20px;
                flex-direction: column;
                box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
                gap: 4px;
            }
            
            .navbar-menu.open {
                display: flex;
            }
            
            .navbar-menu a {
                width: 100%;
                text-align: center;
                padding: 12px;
            }
            
            .mobile-toggle {
                display: block;
            }
            
            .hero {
                padding: 120px 20px 60px;
            }
            
            .hero-content h1 {
                font-size: 34px;
            }
            
            .hero-content p {
                font-size: 16px;
            }
            
            .hero-stats {
                flex-wrap: wrap;
                gap: 20px;
                justify-content: center;
            }
            
            .section-header h2 {
                font-size: 30px;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
            
            .areas-grid {
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            }
            
            .cta-section h2 {
                font-size: 30px;
            }
            
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .footer-brand p {
                max-width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            .hero-content h1 {
                font-size: 28px;
            }
            
            .btn-hero-primary,
            .btn-hero-secondary {
                width: 100%;
                justify-content: center;
            }
            
            .hero-buttons {
                flex-direction: column;
            }
            
            .cta-buttons {
                flex-direction: column;
            }
            
            .btn-cta-primary,
            .btn-cta-secondary {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<!-- =============================================
NAVIGATION
============================================= -->
<nav class="navbar" id="navbar">
    <div class="navbar-container">
        <a href="index.php" class="navbar-brand">
            <i class="fas fa-trash-alt brand-icon"></i>
            <div class="brand-text">Waste<span>Alert</span></div>
        </a>
        
        <button class="mobile-toggle" id="mobileToggle" aria-label="Toggle menu">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="navbar-menu" id="navbarMenu">
            <a href="index.php" class="active"><i class="fas fa-home"></i> Home</a>
            <a href="#features"><i class="fas fa-star"></i> Features</a>
            <a href="#areas"><i class="fas fa-map-marker-alt"></i> Areas</a>
            <a href="login.php" class="btn-nav-secondary"><i class="fas fa-sign-in-alt"></i> Sign In</a>
            <a href="register.php" class="btn-nav-primary"><i class="fas fa-user-plus"></i> Get Started</a>
        </div>
    </div>
</nav>

<!-- =============================================
HERO SECTION
============================================= -->
<section class="hero" id="home">
    <div class="container">
        <div class="hero-content" data-aos="fade-up" data-aos-duration="800">
            <h1>
                Smart Waste Management <br>
                for <span class="highlight">Lusaka</span>
            </h1>
            <p>
                Stay informed about waste collection schedules, receive emergency alerts, 
                and report issues in your community. Together, we keep Lusaka clean.
            </p>
            <div class="hero-buttons">
                <a href="register.php" class="btn-hero-primary">
                    <i class="fas fa-rocket"></i> Get Started
                </a>
                <a href="#features" class="btn-hero-secondary">
                    <i class="fas fa-chevron-right"></i> Learn More
                </a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <span class="stat-number">12+</span>
                    <span class="stat-label">Areas Covered</span>
                </div>
                <div class="hero-stat">
                    <span class="stat-number">2,500+</span>
                    <span class="stat-label">Active Users</span>
                </div>
                <div class="hero-stat">
                    <span class="stat-number">98%</span>
                    <span class="stat-label">Satisfaction Rate</span>
                </div>
            </div>
        </div>
        
        <div class="hero-visual" data-aos="fade-left" data-aos-duration="800" data-aos-delay="200">
            <div class="visual-box">
                <div class="feature-preview-item">
                    <div class="fp-icon"><i class="fas fa-bell"></i></div>
                    <div class="fp-content">
                        <h4>Real-time Alerts</h4>
                        <p>Get instant notifications</p>
                    </div>
                </div>
                <div class="feature-preview-item">
                    <div class="fp-icon"><i class="fas fa-calendar-check"></i></div>
                    <div class="fp-content">
                        <h4>Collection Schedule</h4>
                        <p>Know when waste is collected</p>
                    </div>
                </div>
                <div class="feature-preview-item">
                    <div class="fp-icon"><i class="fas fa-flag"></i></div>
                    <div class="fp-content">
                        <h4>Report Issues</h4>
                        <p>Quickly report problems</p>
                    </div>
                </div>
                <div class="feature-preview-item">
                    <div class="fp-icon"><i class="fas fa-recycle"></i></div>
                    <div class="fp-content">
                        <h4>Recycling Tips</h4>
                        <p>Learn sustainable practices</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Floating decoration elements -->
    <div class="float-element float-element-1"><i class="fas fa-leaf"></i></div>
    <div class="float-element float-element-2"><i class="fas fa-recycle"></i></div>
    <div class="float-element float-element-3"><i class="fas fa-trash-alt"></i></div>
</section>

<!-- =============================================
FEATURES SECTION
============================================= -->
<section class="features" id="features">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="section-tag"><i class="fas fa-star"></i> Features</span>
            <h2>Everything You Need</h2>
            <p>Stay connected with your community's waste management system</p>
        </div>
        
        <div class="features-grid">
            <div class="feature-card" data-aos="fade-up" data-aos-delay="100">
                <div class="icon-wrapper"><i class="fas fa-bell"></i></div>
                <h3>Smart Notifications</h3>
                <p>Receive real-time alerts about collection schedules, emergencies, and community updates directly to your device.</p>
                <a href="register.php" class="feature-link">
                    Learn More <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="feature-card" data-aos="fade-up" data-aos-delay="200">
                <div class="icon-wrapper"><i class="fas fa-calendar-alt"></i></div>
                <h3>Collection Schedule</h3>
                <p>Access your area's waste collection schedule anytime. Get reminders before collection day to never miss a pickup.</p>
                <a href="register.php" class="feature-link">
                    Learn More <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="feature-card" data-aos="fade-up" data-aos-delay="300">
                <div class="icon-wrapper"><i class="fas fa-flag"></i></div>
                <h3>Report Issues</h3>
                <p>Quickly report missed collections, illegal dumping, or other waste-related problems in your community.</p>
                <a href="register.php" class="feature-link">
                    Learn More <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="feature-card" data-aos="fade-up" data-aos-delay="400">
                <div class="icon-wrapper"><i class="fas fa-recycle"></i></div>
                <h3>Recycling Initiatives</h3>
                <p>Stay informed about recycling programs in Lusaka. Learn how you can contribute to a cleaner, greener city.</p>
                <a href="register.php" class="feature-link">
                    Learn More <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="feature-card" data-aos="fade-up" data-aos-delay="500">
                <div class="icon-wrapper"><i class="fas fa-users"></i></div>
                <h3>Community Engagement</h3>
                <p>Connect with your community. Share tips, participate in clean-up drives, and make Lusaka cleaner together.</p>
                <a href="register.php" class="feature-link">
                    Learn More <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="feature-card" data-aos="fade-up" data-aos-delay="600">
                <div class="icon-wrapper"><i class="fas fa-chart-line"></i></div>
                <h3>Real-time Analytics</h3>
                <p>See the impact of waste management efforts in your area. Track collection efficiency and community participation.</p>
                <a href="register.php" class="feature-link">
                    Learn More <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- =============================================
AREAS SECTION
============================================= -->
<section class="areas-section" id="areas">
    <div class="container">
        <div class="section-header" data-aos="fade-up">
            <span class="section-tag"><i class="fas fa-map-marked-alt"></i> Coverage</span>
            <h2>Areas We Serve</h2>
            <p>Currently covering these urban areas in Lusaka</p>
        </div>
        
        <div class="areas-grid">
            <?php foreach ($areas as $area): ?>
                <div class="area-tag" data-aos="fade-up" data-aos-delay="<?php echo rand(50, 300); ?>">
                    <i class="fas fa-location-dot"></i>
                    <?php echo htmlspecialchars(isset($area['area_name']) ? $area['area_name'] : ''); ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center; margin-top: 40px;" data-aos="fade-up">
            <p style="color: #6c757d; font-size: 15px;">
                <i class="fas fa-plus-circle" style="color: #2e7d32;"></i> 
                More areas coming soon
            </p>
        </div>
    </div>
</section>

<!-- =============================================
CTA SECTION
============================================= -->
<section class="cta-section" data-aos="fade-up">
    <div class="container">
        <h2>Ready to Get Started?</h2>
        <p>Join thousands of Lusaka residents who are already using WasteAlert to stay informed about waste management in their community.</p>
        <div class="cta-buttons">
            <a href="register.php" class="btn-cta-primary">
                <i class="fas fa-user-plus"></i> Create Free Account
            </a>
            <a href="login.php" class="btn-cta-secondary">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </a>
        </div>
    </div>
</section>

<!-- =============================================
FOOTER
============================================= -->
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <div class="brand-text">
                    <i class="fas fa-trash-alt"></i> WasteAlert
                </div>
                <p>
                    Smart waste management solutions for Lusaka. 
                    Keeping our city clean, one notification at a time.
                </p>
                <div class="footer-social">
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            
            <div>
                <h4>Quick Links</h4>
                <a href="index.php"><i class="fas fa-chevron-right"></i> Home</a>
                <a href="#features"><i class="fas fa-chevron-right"></i> Features</a>
                <a href="#areas"><i class="fas fa-chevron-right"></i> Areas</a>
                <a href="register.php"><i class="fas fa-chevron-right"></i> Register</a>
            </div>
            
            <div>
                <h4>Support</h4>
                <a href="#"><i class="fas fa-chevron-right"></i> Help Center</a>
                <a href="#"><i class="fas fa-chevron-right"></i> FAQs</a>
                <a href="#"><i class="fas fa-chevron-right"></i> Contact Us</a>
                <a href="#"><i class="fas fa-chevron-right"></i> Privacy Policy</a>
            </div>
            
            <div>
                <h4>Contact</h4>
                <a href="mailto:info@wastealert.lusaka"><i class="fas fa-envelope"></i> info@wastealert.lusaka</a>
                <a href="tel:+260970000000"><i class="fas fa-phone"></i> +260 970 000 000</a>
                <a href="#"><i class="fas fa-map-marker-alt"></i> Lusaka, Zambia</a>
                <a href="#"><i class="fas fa-clock"></i> Mon-Fri: 7:00 - 17:00</a>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> WasteAlert Lusaka. All rights reserved. <br> Made with <i class="fas fa-heart" style="color: #e74c3c;"></i> for a cleaner Lusaka.</p>
        </div>
    </div>
</footer>

<!-- =============================================
SCRIPTS
============================================= -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    // Initialize AOS animations
    AOS.init({
        duration: 800,
        once: true,
        offset: 100
    });
    
    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.getElementById('navbar');
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
    
    // Mobile menu toggle
    document.getElementById('mobileToggle').addEventListener('click', function() {
        const menu = document.getElementById('navbarMenu');
        menu.classList.toggle('open');
        
        // Toggle icon
        const icon = this.querySelector('i');
        if (menu.classList.contains('open')) {
            icon.className = 'fas fa-times';
        } else {
            icon.className = 'fas fa-bars';
        }
    });
    
    // Close mobile menu on link click
    document.querySelectorAll('#navbarMenu a').forEach(function(link) {
        link.addEventListener('click', function() {
            document.getElementById('navbarMenu').classList.remove('open');
            document.querySelector('.mobile-toggle i').className = 'fas fa-bars';
        });
    });
    
    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
        anchor.addEventListener('click', function(e) {
            var target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
</script>
</body>
</html>