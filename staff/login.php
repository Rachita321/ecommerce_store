<?php

session_start();

/* If already logged in, redirect according to role */

if (
    isset($_SESSION['staff_id']) &&
    isset($_SESSION['staff_role'])
) {

    if ($_SESSION['staff_role'] === 'delivery_partner') {

        header("Location: delivery/dashboard.php");
        exit();

    }

    if ($_SESSION['staff_role'] === 'staff') {

        header("Location: dashboard.php");
        exit();

    }
}


$error = $_SESSION['login_error'] ?? '';

unset($_SESSION['login_error']);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Staff Login | GlowCare</title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            min-height: 100vh;

            display: flex;

            align-items: center;

            justify-content: center;

            font-family: Arial, sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #edf7ee,
                    #ffffff
                );
        }

        .login-container {

            width: 100%;

            max-width: 430px;

            padding: 20px;
        }

        .login-card {

            background: #ffffff;

            padding: 38px;

            border-radius: 18px;

            box-shadow:
                0 12px 35px
                rgba(0,0,0,0.08);

            border:
                1px solid #e3ebe4;
        }

        .logo {

            text-align: center;

            margin-bottom: 25px;
        }

        .logo-icon {

            width: 65px;

            height: 65px;

            margin:
                0 auto 12px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 50%;

            background: #e8f5e9;

            color: #2e7d32;

            font-size: 30px;
        }

        .logo h1 {

            margin: 0;

            color: #1b5e20;

            font-size: 28px;
        }

        .logo p {

            margin: 7px 0 0;

            color: #78909c;

            font-size: 14px;
        }

        .error {

            display: flex;

            align-items: center;

            gap: 8px;

            padding: 13px 15px;

            margin-bottom: 20px;

            border-radius: 9px;

            background: #ffebee;

            border:
                1px solid #ffcdd2;

            color: #c62828;

            font-size: 14px;
        }

        .form-group {

            margin-bottom: 20px;
        }

        label {

            display: block;

            margin-bottom: 8px;

            color: #37474f;

            font-size: 14px;

            font-weight: 600;
        }

        .input-wrapper {

            position: relative;
        }

        .input-wrapper > i {

            position: absolute;

            left: 14px;

            top: 50%;

            transform:
                translateY(-50%);

            color: #78909c;
        }

        input {

            width: 100%;

            padding:
                13px
                45px
                13px
                43px;

            border:
                1px solid #d8e3da;

            border-radius: 9px;

            outline: none;

            font-size: 15px;
        }

        input:focus {

            border-color: #2e7d32;

            box-shadow:
                0 0 0 3px
                rgba(46,125,50,0.10);
        }

        .password-toggle {

            position: absolute;

            right: 10px;

            top: 50%;

            transform:
                translateY(-50%);

            border: none;

            background: transparent;

            color: #607d8b;

            cursor: pointer;

            font-size: 18px;
        }

        .login-btn {

            width: 100%;

            padding: 14px;

            border: none;

            border-radius: 9px;

            background: #2e7d32;

            color: white;

            font-size: 15px;

            font-weight: 600;

            cursor: pointer;
        }

        .login-btn:hover {

            background: #1b5e20;
        }

        .login-info {

            margin-top: 22px;

            text-align: center;

            color: #90a4ae;

            font-size: 12px;
        }

        @media (max-width: 500px) {

            .login-card {

                padding:
                    28px 22px;
            }

        }

    </style>

</head>

<body>

<div class="login-container">

    <div class="login-card">

        <div class="logo">

            <div class="logo-icon">

                <i class="bi bi-leaf"></i>

            </div>

            <h1>GlowCare</h1>

            <p>
                Staff & Delivery Partner Login
            </p>

        </div>


        <?php if ($error !== ''): ?>

            <div class="error">

                <i class="bi bi-exclamation-circle"></i>

                <?= htmlspecialchars($error); ?>

            </div>

        <?php endif; ?>


        <form
            action="login_process.php"
            method="POST"
        >

            <div class="form-group">

                <label for="email">
                    Email Address
                </label>

                <div class="input-wrapper">

                    <i class="bi bi-envelope"></i>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        autocomplete="email"
                        required
                    >

                </div>

            </div>


            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <div class="input-wrapper">

                    <i class="bi bi-lock"></i>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword()"
                    >

                        <i
                            id="passwordIcon"
                            class="bi bi-eye"
                        ></i>

                    </button>

                </div>

            </div>


            <button
                type="submit"
                class="login-btn"
            >

                <i class="bi bi-box-arrow-in-right"></i>

                Login

            </button>

        </form>


        <div class="login-info">

            Authorized GlowCare staff and
            delivery partners only.

        </div>

    </div>

</div>


<script>

function togglePassword() {

    const password =
        document.getElementById("password");

    const icon =
        document.getElementById("passwordIcon");


    if (password.type === "password") {

        password.type = "text";

        icon.classList.remove("bi-eye");

        icon.classList.add("bi-eye-slash");

    } else {

        password.type = "password";

        icon.classList.remove("bi-eye-slash");

        icon.classList.add("bi-eye");

    }

}

</script>

</body>

</html>