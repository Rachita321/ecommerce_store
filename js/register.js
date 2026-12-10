```javascript
// =====================================
// GlowCare Register JavaScript
// =====================================

document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // SHOW / HIDE PASSWORD
    // =====================================

    window.togglePassword = function (id, icon) {

        const input = document.getElementById(id);

        if (!input || !icon) {
            return;
        }

        if (input.type === "password") {

            input.type = "text";

            icon.classList.remove("fa-eye");
            icon.classList.add("fa-eye-slash");

        } else {

            input.type = "password";

            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");

        }

    };


    // =====================================
    // PROFILE IMAGE PREVIEW
    // =====================================

    const profileInput = document.getElementById("profile");
    const preview = document.getElementById("preview");

    if (profileInput && preview) {

        profileInput.addEventListener("change", function () {

            const file = this.files[0];

            if (!file) {
                return;
            }


            // Allowed image types
            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            if (!allowedTypes.includes(file.type)) {

                alert(
                    "Please select a JPG, PNG, or WebP image."
                );

                this.value = "";

                return;
            }


            // Maximum 2 MB
            if (file.size > 2 * 1024 * 1024) {

                alert(
                    "Profile image must be smaller than 2MB."
                );

                this.value = "";

                return;
            }


            // Preview image
            const reader = new FileReader();

            reader.onload = function (event) {

                preview.src = event.target.result;

            };

            reader.readAsDataURL(file);

        });

    }


    // =====================================
    // PASSWORD STRENGTH
    // =====================================

    const password = document.getElementById("password");
    const strengthBar = document.getElementById("strength-bar");
    const strengthText = document.getElementById("strength-text");


    if (
        password &&
        strengthBar &&
        strengthText
    ) {

        password.addEventListener("input", function () {

            const value = this.value;

            let score = 0;


            // Minimum 8 characters
            if (value.length >= 8) {
                score++;
            }


            // Uppercase
            if (/[A-Z]/.test(value)) {
                score++;
            }


            // Lowercase
            if (/[a-z]/.test(value)) {
                score++;
            }


            // Number
            if (/[0-9]/.test(value)) {
                score++;
            }


            // Special character
            if (/[^A-Za-z0-9]/.test(value)) {
                score++;
            }


            // Empty password
            if (value.length === 0) {

                strengthBar.style.width = "0%";
                strengthBar.style.background = "";
                strengthText.textContent = "";

                return;
            }


            // Password strength
            switch (score) {

                case 1:

                    strengthBar.style.width = "20%";
                    strengthBar.style.background = "#e53935";

                    strengthText.textContent =
                        "Weak Password";

                    strengthText.style.color =
                        "#e53935";

                    break;


                case 2:

                    strengthBar.style.width = "40%";
                    strengthBar.style.background = "#fb8c00";

                    strengthText.textContent =
                        "Fair Password";

                    strengthText.style.color =
                        "#fb8c00";

                    break;


                case 3:

                    strengthBar.style.width = "60%";
                    strengthBar.style.background = "#fbc02d";

                    strengthText.textContent =
                        "Good Password";

                    strengthText.style.color =
                        "#fbc02d";

                    break;


                case 4:

                    strengthBar.style.width = "80%";
                    strengthBar.style.background = "#66bb6a";

                    strengthText.textContent =
                        "Strong Password";

                    strengthText.style.color =
                        "#43a047";

                    break;


                case 5:

                    strengthBar.style.width = "100%";
                    strengthBar.style.background = "#2E7D32";

                    strengthText.textContent =
                        "Excellent Password";

                    strengthText.style.color =
                        "#2E7D32";

                    break;


                default:

                    strengthBar.style.width = "20%";
                    strengthBar.style.background = "#e53935";

                    strengthText.textContent =
                        "Weak Password";

                    strengthText.style.color =
                        "#e53935";

            }

        });

    }


    // =====================================
    // CONFIRM PASSWORD
    // =====================================

    const confirmPassword =
        document.getElementById("confirmPassword");

    const matchText =
        document.getElementById("matchText");


    function checkPasswordMatch() {

        if (
            !password ||
            !confirmPassword ||
            !matchText
        ) {
            return true;
        }


        if (confirmPassword.value === "") {

            matchText.textContent = "";

            return true;
        }


        if (
            password.value ===
            confirmPassword.value
        ) {

            matchText.textContent =
                "✔ Passwords match";

            matchText.style.color =
                "#2E7D32";

            return true;

        } else {

            matchText.textContent =
                "✖ Passwords do not match";

            matchText.style.color =
                "#e53935";

            return false;
        }

    }


    if (confirmPassword) {

        confirmPassword.addEventListener(
            "input",
            checkPasswordMatch
        );

    }


    if (password) {

        password.addEventListener(
            "input",
            function () {

                if (
                    confirmPassword &&
                    confirmPassword.value !== ""
                ) {

                    checkPasswordMatch();

                }

            }
        );

    }


    // =====================================
    // PHONE NUMBER
    // =====================================

    const phone =
        document.querySelector(
            "input[name='phone']"
        );


    if (phone) {

        phone.addEventListener(
            "input",
            function () {

                // Allow numbers only
                this.value =
                    this.value.replace(/\D/g, "");


                // Maximum 10 digits
                if (this.value.length > 10) {

                    this.value =
                        this.value.substring(0, 10);

                }

            }
        );

    }


    // =====================================
    // FORM VALIDATION
    // =====================================

    const form =
        document.getElementById("registerForm");


    if (form) {

        form.addEventListener(
            "submit",
            function (event) {


                // -----------------------------
                // Password check
                // -----------------------------

                if (
                    password &&
                    confirmPassword &&
                    password.value !==
                    confirmPassword.value
                ) {

                    event.preventDefault();

                    alert(
                        "Passwords do not match."
                    );

                    confirmPassword.focus();

                    return;

                }


                // -----------------------------
                // Password length
                // -----------------------------

                if (
                    password &&
                    password.value.length < 8
                ) {

                    event.preventDefault();

                    alert(
                        "Password must be at least 8 characters."
                    );

                    password.focus();

                    return;

                }


                // -----------------------------
                // Phone validation
                // -----------------------------

                if (phone) {

                    const phoneValue =
                        phone.value.trim();


                    if (
                        !/^9[678]\d{8}$/.test(
                            phoneValue
                        )
                    ) {

                        event.preventDefault();

                        alert(
                            "Please enter a valid 10-digit Nepal mobile number."
                        );

                        phone.focus();

                        return;

                    }

                }


                // -----------------------------
                // Terms checkbox
                // -----------------------------

                const terms =
                    document.getElementById("terms");


                if (
                    terms &&
                    !terms.checked
                ) {

                    event.preventDefault();

                    alert(
                        "Please accept the Terms and Privacy Policy."
                    );

                    terms.focus();

                    return;

                }


                // -----------------------------
                // Disable button
                // -----------------------------
                // Prevent accidental double submission

                const registerButton =
                    document.getElementById(
                        "registerButton"
                    );


                if (registerButton) {

                    registerButton.disabled = true;

                    registerButton.innerHTML =
                        '<i class="fa-solid fa-spinner fa-spin"></i> Creating Account...';

                }

            }
        );

    }

});
```