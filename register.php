<?php

/* =========================================================
   GLOWCARE — REGISTER PAGE
========================================================= */

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/csrf.php';


/* =========================================================
   REGISTRATION ERROR (from session, set by process)
========================================================= */

$registerError = $_SESSION['register_error'] ?? '';
unset($_SESSION['register_error']);


/* =========================================================
   PRESERVED FORM VALUES (so user doesn't retype on error)
========================================================= */

$old = $_SESSION['register_old'] ?? [];
unset($_SESSION['register_old']);

function old(string $key, array $old): string
{
    return htmlspecialchars(
        (string) ($old[$key] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | GlowCare</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <link rel="stylesheet" href="css/register.css">

</head>

<body>

    <div class="bg1"></div>
    <div class="bg2"></div>


    <div class="register-container">


        <?php if ($registerError !== ''): ?>
            <div class="register-error" id="registerError">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($registerError, ENT_QUOTES, 'UTF-8'); ?></span>
                <button
                    type="button"
                    class="error-close"
                    onclick="closeRegisterError()"
                    aria-label="Close error"
                >
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>


        <div class="register-header">

            <a href="index.php" class="back-home">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Home
            </a>

            <img src="images/logo.png" class="logo" alt="GlowCare Logo">

            <h1>Create Account</h1>

            <p>Join the GlowCare family and enjoy premium skincare and beauty products.</p>

        </div>


        <form
            action="php/register_process.php"
            method="POST"
            enctype="multipart/form-data"
            id="registerForm"
            novalidate
        >

            <?= csrf_field(); ?>


            <!-- NAME -->
            <div class="row">

                <div class="input-group">
                    <label for="first_name">First Name</label>
                    <div class="input-box">
                        <i class="fa-regular fa-user"></i>
                        <input
                            type="text"
                            id="first_name"
                            name="first_name"
                            placeholder="Enter first name"
                            autocomplete="given-name"
                            maxlength="50"
                            pattern="[A-Za-z ]+"
                            value="<?= old('first_name', $old); ?>"
                            required
                        >
                    </div>
                    <small class="field-error" id="firstNameError"></small>
                </div>

                <div class="input-group">
                    <label for="last_name">Last Name</label>
                    <div class="input-box">
                        <i class="fa-regular fa-user"></i>
                        <input
                            type="text"
                            id="last_name"
                            name="last_name"
                            placeholder="Enter last name"
                            autocomplete="family-name"
                            maxlength="50"
                            pattern="[A-Za-z ]+"
                            value="<?= old('last_name', $old); ?>"
                            required
                        >
                    </div>
                    <small class="field-error" id="lastNameError"></small>
                </div>

            </div>


            <!-- EMAIL -->
            <div class="input-group">
                <label for="email">Email Address</label>
                <div class="input-box">
                    <i class="fa-regular fa-envelope"></i>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email address"
                        autocomplete="email"
                        maxlength="100"
                        value="<?= old('email', $old); ?>"
                        required
                    >
                </div>
                <small class="field-error" id="emailError"></small>
            </div>


            <!-- PHONE -->
            <div class="input-group">
                <label for="phone">Phone Number</label>
                <div class="input-box">
                    <i class="fa-solid fa-phone"></i>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="98XXXXXXXX"
                        maxlength="10"
                        minlength="10"
                        pattern="9[678][0-9]{8}"
                        inputmode="numeric"
                        autocomplete="tel"
                        value="<?= old('phone', $old); ?>"
                        required
                    >
                </div>
                <small class="field-error" id="phoneError"></small>
            </div>


            <!-- LOCATION -->
            <div class="row">

                <div class="input-group">
                    <label for="province">Province</label>
                    <div class="input-box">
                        <i class="fa-solid fa-map"></i>
                        <select id="province" name="province" required>
                            <option value="" selected disabled>Select Province</option>
                            <?php
                            $provinces = [
                                'Koshi Province',
                                'Madhesh Province',
                                'Bagmati Province',
                                'Gandaki Province',
                                'Lumbini Province',
                                'Karnali Province',
                                'Sudurpashchim Province'
                            ];
                            $selectedProvince = $old['province'] ?? '';
                            foreach ($provinces as $p):
                            ?>
                                <option
                                    value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?= $selectedProvince === $p ? 'selected' : ''; ?>
                                >
                                    <?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <small class="field-error" id="provinceError"></small>
                </div>

                <div class="input-group">
                    <label for="city">City</label>
                    <div class="input-box">
                        <i class="fa-solid fa-city"></i>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            placeholder="e.g. Kathmandu"
                            autocomplete="address-level2"
                            maxlength="100"
                            value="<?= old('city', $old); ?>"
                            required
                        >
                    </div>
                    <small class="field-error" id="cityError"></small>
                </div>

            </div>


            <!-- ADDRESS -->
            <div class="input-group">
                <label for="address">Delivery Address</label>
                <div class="input-box">
                    <i class="fa-solid fa-location-dot"></i>
                    <textarea
                        id="address"
                        name="address"
                        rows="3"
                        maxlength="300"
                        placeholder="Enter your complete delivery address"
                        autocomplete="street-address"
                        required
                    ><?= old('address', $old); ?></textarea>
                </div>
                <small class="field-error" id="addressError"></small>
            </div>


            <!-- PROFILE PHOTO -->
            <div class="upload-card">

                <img
                    src="images/default-user.png"
                    id="preview"
                    alt="Profile Preview"
                >

                <label for="profile">
                    <i class="fa-solid fa-camera"></i>
                    Upload Profile Photo
                </label>

                <input
                    type="file"
                    id="profile"
                    name="profile_picture"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small id="fileInfo">
                    JPG, PNG or WebP • Maximum 2 MB
                </small>

            </div>


            <!-- PASSWORD -->
            <div class="input-group">
                <label for="password">Password</label>
                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Create a password"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="100"
                        required
                    >
                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword('password', this)"
                        aria-label="Show password"
                    >
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>


            <!-- GENERATE PASSWORD -->
            <div class="password-generator">
                <button
                    type="button"
                    id="generatePassword"
                    class="generate-password-btn"
                >
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    Suggest Strong Password
                </button>
                <small>Generate a secure password automatically</small>
            </div>


            <!-- STRENGTH -->
            <div class="strength">
                <div id="strength-bar"></div>
            </div>
            <p id="strength-text"></p>


            <!-- CONFIRM PASSWORD -->
            <div class="input-group">
                <label for="confirmPassword">Confirm Password</label>
                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>
                    <input
                        type="password"
                        id="confirmPassword"
                        name="confirm_password"
                        placeholder="Confirm your password"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="100"
                        required
                    >
                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword('confirmPassword', this)"
                        aria-label="Show password"
                    >
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>
            </div>

            <p id="matchText"></p>


            <!-- TERMS -->
            <div class="terms">
                <input type="checkbox" id="terms" name="terms" value="accepted" required>
                <span>
                    I agree to the
                    <a href="#" onclick="return false;">Terms</a>
                    and
                    <a href="#" onclick="return false;">Privacy Policy</a>
                </span>
            </div>


            <!-- SUBMIT -->
            <button class="register-btn" type="submit" id="registerButton">
                <i class="fa-solid fa-user-plus"></i>
                <span>Create Account</span>
            </button>


            <!-- DIVIDER -->
            <div class="divider">
                <span>OR</span>
            </div>


            <!-- GOOGLE -->
            <a href="google-login.php" class="google-btn">
                <i class="fa-brands fa-google"></i>
                Continue with Google
            </a>


            <!-- LOGIN LINK -->
            <div class="login-link">
                Already have an account?
                <a href="login.php">Login</a>
            </div>

        </form>

    </div>


    <script src="js/register.js"></script>

    <script>

    document.addEventListener("DOMContentLoaded", function () {

        const form            = document.getElementById("registerForm");
        const password        = document.getElementById("password");
        const confirmPassword = document.getElementById("confirmPassword");
        const phone           = document.getElementById("phone");
        const firstName       = document.getElementById("first_name");
        const lastName        = document.getElementById("last_name");
        const profile         = document.getElementById("profile");
        const preview         = document.getElementById("preview");
        const strengthBar     = document.getElementById("strength-bar");
        const strengthText    = document.getElementById("strength-text");
        const matchText       = document.getElementById("matchText");
        const registerButton  = document.getElementById("registerButton");
        const generatePasswordButton = document.getElementById("generatePassword");
        const terms           = document.getElementById("terms");


        /* =================================================
           PASSWORD TOGGLE
        ================================================= */

        window.togglePassword = function (inputId, button) {

            const input = document.getElementById(inputId);
            if (!input) return;

            const icon = button.querySelector("i");

            if (input.type === "password") {
                input.type = "text";
                if (icon) {
                    icon.classList.remove("fa-eye");
                    icon.classList.add("fa-eye-slash");
                }
                button.setAttribute("aria-label", "Hide password");
            } else {
                input.type = "password";
                if (icon) {
                    icon.classList.remove("fa-eye-slash");
                    icon.classList.add("fa-eye");
                }
                button.setAttribute("aria-label", "Show password");
            }
        };


        /* =================================================
           PHONE
        ================================================= */

        phone.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, "").slice(0, 10);
        });


        /* =================================================
           NAME
        ================================================= */

        function cleanName(input) {
            input.addEventListener("input", function () {
                this.value = this.value.replace(/[^a-zA-Z\s]/g, "");
            });
        }

        cleanName(firstName);
        cleanName(lastName);


        /* =================================================
           PASSWORD STRENGTH
        ================================================= */

        window.checkPasswordStrength = function () {

            const value = password.value;
            let strength = 0;

            if (value.length >= 8) strength++;
            if (/[A-Z]/.test(value)) strength++;
            if (/[a-z]/.test(value)) strength++;
            if (/[0-9]/.test(value)) strength++;
            if (/[^A-Za-z0-9]/.test(value)) strength++;

            if (value.length === 0) {
                strengthBar.style.width = "0%";
                strengthText.textContent = "";
                strengthText.className = "";
                return;
            }

            if (strength <= 2) {
                strengthBar.style.width = "35%";
                strengthText.textContent = "Weak password";
                strengthText.className = "password-weak";
            } else if (strength <= 4) {
                strengthBar.style.width = "70%";
                strengthText.textContent = "Medium password";
                strengthText.className = "password-medium";
            } else {
                strengthBar.style.width = "100%";
                strengthText.textContent = "Strong password";
                strengthText.className = "password-strong";
            }
        };


        /* =================================================
           PASSWORD MATCH
        ================================================= */

        window.checkPasswordMatch = function () {

            const pass    = password.value;
            const confirm = confirmPassword.value;

            if (confirm === "") {
                matchText.textContent = "";
                matchText.className = "";
                return;
            }

            if (pass === confirm) {
                matchText.textContent = "✓ Passwords match";
                matchText.className = "match-success";
            } else {
                matchText.textContent = "✕ Passwords do not match";
                matchText.className = "match-error";
            }
        };


        password.addEventListener("input", function () {
            checkPasswordStrength();
            checkPasswordMatch();
        });

        confirmPassword.addEventListener("input", function () {
            checkPasswordMatch();
        });


        /* =================================================
           SECURE PASSWORD GENERATOR
        ================================================= */

        function randomCharacter(characters) {
            const array = new Uint32Array(1);
            window.crypto.getRandomValues(array);
            return characters[array[0] % characters.length];
        }

        function shuffleString(string) {
            const array = string.split("");
            for (let i = array.length - 1; i > 0; i--) {
                const random = new Uint32Array(1);
                window.crypto.getRandomValues(random);
                const j = random[0] % (i + 1);
                [array[i], array[j]] = [array[j], array[i]];
            }
            return array.join("");
        }

        function generateStrongPassword(length = 16) {

            const uppercase = "ABCDEFGHJKLMNPQRSTUVWXYZ";
            const lowercase = "abcdefghijkmnopqrstuvwxyz";
            const numbers   = "23456789";
            const symbols   = "!@#$%^&*_-+=?";
            const all       = uppercase + lowercase + numbers + symbols;

            let generated = "";
            generated += randomCharacter(uppercase);
            generated += randomCharacter(lowercase);
            generated += randomCharacter(numbers);
            generated += randomCharacter(symbols);

            while (generated.length < length) {
                generated += randomCharacter(all);
            }

            return shuffleString(generated);
        }


        generatePasswordButton.addEventListener("click", function () {

            const generatedPassword = generateStrongPassword(16);

            password.value        = generatedPassword;
            confirmPassword.value = generatedPassword;

            password.type        = "text";
            confirmPassword.type = "text";

            document.querySelectorAll(".password-toggle").forEach(function (button) {
                const icon = button.querySelector("i");
                if (icon) {
                    icon.classList.remove("fa-eye");
                    icon.classList.add("fa-eye-slash");
                }
                button.setAttribute("aria-label", "Hide password");
            });

            checkPasswordStrength();
            checkPasswordMatch();

            generatePasswordButton.innerHTML =
                '<i class="fa-solid fa-check"></i> Strong Password Generated';

            generatePasswordButton.classList.add("generated");

            setTimeout(function () {
                generatePasswordButton.innerHTML =
                    '<i class="fa-solid fa-wand-magic-sparkles"></i> Suggest Strong Password';
                generatePasswordButton.classList.remove("generated");
            }, 2500);
        });


        /* =================================================
           PROFILE IMAGE PREVIEW
        ================================================= */

        profile.addEventListener("change", function () {

            const file = this.files[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                alert("Profile picture must be smaller than 2 MB.");
                this.value = "";
                return;
            }

            const allowedTypes = ["image/jpeg", "image/png", "image/webp"];

            if (!allowedTypes.includes(file.type)) {
                alert("Please select a JPG, PNG, or WebP image.");
                this.value = "";
                return;
            }

            const reader = new FileReader();
            reader.onload = function (event) {
                preview.src = event.target.result;
            };
            reader.readAsDataURL(file);
        });


        /* =================================================
           SUBMIT VALIDATION
        ================================================= */

        form.addEventListener("submit", function (event) {

            if (!/^[A-Za-z\s]+$/.test(firstName.value.trim())) {
                event.preventDefault();
                alert("Please enter a valid first name.");
                firstName.focus();
                return;
            }

            if (!/^[A-Za-z\s]+$/.test(lastName.value.trim())) {
                event.preventDefault();
                alert("Please enter a valid last name.");
                lastName.focus();
                return;
            }

            if (password.value.length < 8) {
                event.preventDefault();
                alert("Password must contain at least 8 characters.");
                password.focus();
                return;
            }

            if (password.value !== confirmPassword.value) {
                event.preventDefault();
                alert("Passwords do not match.");
                confirmPassword.focus();
                return;
            }

            if (!/^9[678][0-9]{8}$/.test(phone.value)) {
                event.preventDefault();
                alert("Please enter a valid 10-digit Nepal phone number.");
                phone.focus();
                return;
            }

            if (!terms.checked) {
                event.preventDefault();
                alert("Please accept the Terms and Privacy Policy.");
                terms.focus();
                return;
            }

            registerButton.disabled = true;
            registerButton.innerHTML =
                '<i class="fa-solid fa-spinner fa-spin"></i> Creating Account...';
        });

    });


    function closeRegisterError() {
        const error = document.getElementById("registerError");
        if (error) error.style.display = "none";
    }

    </script>

</body>
</html>