<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/php/db.php';

$order_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed | GlowCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --gc-green: #1a6a3b;
            --gc-green-light: #e8f3ec;
            --gc-text-main: #1a1a1a;
            --gc-text-muted: #6b7280;
            --gc-bg: #fcfcfc;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--gc-bg);
            background-image: radial-gradient(#e5e7eb 1px, transparent 1px);
            background-size: 24px 24px;
            color: var(--gc-text-main);
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .success-container {
            width: 100%;
            max-width: 520px;
            padding: 20px;
            animation: fadeUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .success-card {
            background: #ffffff;
            border-radius: 2px; /* Sharp, elegant corners */
            padding: 3.5rem 2.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08), 0 0 0 1px rgba(0, 0, 0, 0.02);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        /* Elegant top border accent */
        .success-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #14532d 0%, #22c55e 50%, #14532d 100%);
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Minimalist Icon */
        .icon-circle {
            width: 64px;
            height: 64px;
            background: var(--gc-green-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--gc-green);
        }

        .icon-circle i {
            font-size: 1.75rem;
        }

        .title {
            font-family: 'Cormorant Garamond', serif;
            font-weight: 600;
            font-size: 2.75rem;
            color: var(--gc-text-main);
            margin-bottom: 0.5rem;
            letter-spacing: -0.01em;
        }

        .subtitle {
            font-size: 0.95rem;
            color: var(--gc-text-muted);
            margin-bottom: 2rem;
            line-height: 1.6;
            font-weight: 300;
        }

        .order-badge {
            display: inline-block;
            background: #f3f4f6;
            color: var(--gc-text-main);
            padding: 0.5rem 1.25rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
            letter-spacing: 0.05em;
            margin-bottom: 2.5rem;
            border: 1px solid #e5e7eb;
        }

        .divider {
            height: 1px;
            background: #f3f4f6;
            margin: 2rem 0;
            width: 100%;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .btn-primary {
            background-color: var(--gc-green);
            color: white;
            border: 1px solid var(--gc-green);
            padding: 1rem;
            border-radius: 4px; /* Matching sharp style */
            font-weight: 500;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
        }

        .btn-primary:hover {
            background-color: #14532d;
            border-color: #14532d;
            color: white;
        }

        .btn-secondary {
            background-color: transparent;
            color: var(--gc-text-main);
            border: 1px solid #e5e7eb;
            padding: 1rem;
            border-radius: 4px;
            font-weight: 500;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            transition: all 0.3s ease;
            text-decoration: none;
            display: block;
        }

        .btn-secondary:hover {
            background-color: #f9fafb;
            border-color: #d1d5db;
            color: var(--gc-text-main);
        }

        /* Confetti-style subtle decoration */
        .sparkle {
            position: absolute;
            color: var(--gc-green);
            opacity: 0.1;
            font-size: 4rem;
        }
        .sparkle-1 { top: 10px; left: 10px; transform: rotate(-15deg); }
        .sparkle-2 { bottom: 10px; right: 10px; transform: rotate(15deg); }
    </style>
</head>
<body>

    <div class="success-container">
        <div class="success-card">
            
            <i class="bi bi-flower2 sparkle sparkle-1"></i>
            <i class="bi bi-droplet-half sparkle sparkle-2"></i>

            <div class="icon-circle">
                <i class="bi bi-check2"></i>
            </div>

            <h1 class="title">Order Received</h1>
            
            <p class="subtitle">
                We are preparing your skincare essentials with care.<br>
                A confirmation email has been sent to you.
            </p>

            <div class="order-badge">
                ORDER NUMBER: #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT); ?>
            </div>

            <div class="divider"></div>

            <div class="action-buttons">
                <a href="products.php" class="btn-primary">
                    Continue Shopping
                </a>
                <a href="index.php" class="btn-secondary">
                    Back to Home
                </a>
            </div>

        </div>
    </div>

</body>
</html>