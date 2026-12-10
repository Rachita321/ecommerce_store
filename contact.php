<?php

/* =========================================================
   GLOWCARE — CONTACT PAGE
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Contact | GlowCare</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

<link rel="stylesheet" href="css/navbar.css">
<link rel="stylesheet" href="css/contact.css">
<link rel="stylesheet" href="css/footer.css">

</head>

<body>

<?php include "includes/header.php"; ?>


<!-- ================= HERO ================= -->

<section class="contact-hero">

    <img src="images/contact-banner.jpg" alt="GlowCare Contact" class="contact-hero-image">

    <div class="contact-hero-overlay">

        <h1>Contact GlowCare</h1>

        <p>
            Have questions about skincare, your order, or our products?
            Our friendly team is always ready to help you.
        </p>

    </div>

</section>



<!-- ================= CONTACT ================= -->

<section class="contact-section">

<div class="container">

<div class="contact-wrapper">


<!-- LEFT SIDE -->

<div class="contact-info">

<h2>Get In Touch</h2>

<div class="info-box">

<i class="fas fa-map-marker-alt"></i>

<div>

<h3>Office</h3>

<p>
GlowCare Pvt. Ltd.<br>
New Baneshwor<br>
Kathmandu, Nepal
</p>

</div>

</div>

<div class="info-box">

<i class="fas fa-phone"></i>

<div>

<h3>Phone</h3>

<p>+977-9767573634</p>

</div>

</div>

<div class="info-box">

<i class="fas fa-envelope"></i>

<div>

<h3>Email</h3>

<p>support@glowcare.com</p>

</div>

</div>

<div class="info-box">

<i class="fas fa-clock"></i>

<div>

<h3>Business Hours</h3>

<p>Sunday - Friday<br>9 AM - 6 PM</p>

</div>

</div>

<div class="social-links">

    <a href="https://www.facebook.com/YourPage" target="_blank">
        <i class="bi bi-facebook"></i>
    </a>

    <a href="https://www.instagram.com/YourUsername" target="_blank">
        <i class="bi bi-instagram"></i>
    </a>

    <a href="https://wa.me/9779767573634?text=Hello%20GlowCare!%20I%20need%20help." target="_blank">
        <i class="bi bi-whatsapp"></i>
    </a>

    <a href="https://www.tiktok.com/@YourUsername" target="_blank">
        <i class="bi bi-tiktok"></i>
    </a>

</div>

</div>



<!-- RIGHT SIDE -->

<div class="contact-form">

<h2>Send Us a Message</h2>

<form action="process_contact.php" method="POST">

<?= csrf_field() ?>

<input type="text"
name="fullname"
placeholder="Your Full Name"
maxlength="100"
required>

<input type="email"
name="email"
placeholder="Email Address"
maxlength="100"
required>

<input type="text"
name="phone"
placeholder="Phone Number"
maxlength="20">

<input type="text"
name="subject"
placeholder="Subject"
maxlength="150"
required>

<textarea
name="message"
rows="7"
maxlength="2000"
placeholder="Tell us how we can help..."
required></textarea>

<button type="submit">

<i class="fas fa-paper-plane"></i>

Send Message

</button>

</form>

</div>

</div>

</div>

</section>




<!-- ================= MAP ================= -->

<section class="map-section">

<div class="container">

<h2>Find Our Store</h2>

<iframe
src="https://www.google.com/maps?q=Kathmandu,Nepal&output=embed"
width="100%"
height="450"
style="border:0;border-radius:20px;"
loading="lazy"
allowfullscreen>
</iframe>

</div>

</section>




<!-- ================= FAQ ================= -->

<section class="faq-section">

<div class="container">

<h2>Frequently Asked Questions</h2>

<div class="accordion" id="faqAccordion">

<div class="accordion-item">

<h2 class="accordion-header">

<button class="accordion-button"
type="button"
data-bs-toggle="collapse"
data-bs-target="#faq1">

🚚 How long does delivery take?

</button>

</h2>

<div id="faq1"
class="accordion-collapse collapse show"
data-bs-parent="#faqAccordion">

<div class="accordion-body">

Inside Kathmandu: 1–2 business days.<br>
Outside Kathmandu: 2–5 business days.

</div>

</div>

</div>



<div class="accordion-item">

<h2 class="accordion-header">

<button
class="accordion-button collapsed"
type="button"
data-bs-toggle="collapse"
data-bs-target="#faq2">

🧴 Are your products authentic?

</button>

</h2>

<div
id="faq2"
class="accordion-collapse collapse"
data-bs-parent="#faqAccordion">

<div class="accordion-body">

Yes. Every GlowCare product is sourced from trusted suppliers.

</div>

</div>

</div>



<div class="accordion-item">

<h2 class="accordion-header">

<button
class="accordion-button collapsed"
type="button"
data-bs-toggle="collapse"
data-bs-target="#faq3">

🔄 Can I return products?

</button>

</h2>

<div
id="faq3"
class="accordion-collapse collapse"
data-bs-parent="#faqAccordion">

<div class="accordion-body">

Eligible products can be returned within 7 days according to our return policy.

</div>

</div>

</div>



<div class="accordion-item">

<h2 class="accordion-header">

<button
class="accordion-button collapsed"
type="button"
data-bs-toggle="collapse"
data-bs-target="#faq4">

💳 Which payment methods are accepted?

</button>

</h2>

<div
id="faq4"
class="accordion-collapse collapse"
data-bs-parent="#faqAccordion">

<div class="accordion-body">

We accept Cash on Delivery, eSewa, Khalti and Bank Transfer.

</div>

</div>

</div>

</div>

</div>

</section>


<?php include "includes/footer.php"; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>

<script>
const btn = document.getElementById("userBtn");
const menu = document.getElementById("userDropdown");

if (btn && menu) {
    btn.addEventListener("click", function (e) {
        e.stopPropagation();
        menu.classList.toggle("show");
    });

    document.addEventListener("click", function () {
        menu.classList.remove("show");
    });
}
</script>

</body>
</html>