<?php

session_start();

/*
|--------------------------------------------------------------------------
| Admin Authentication
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['admin_id'])) {
    header("Location: Adminlogin.php");
    exit();
}


/*
|--------------------------------------------------------------------------
| Page Information
|--------------------------------------------------------------------------
*/

$page = "delivery";
$pageTitle = "Add Delivery Partner";

?>

<?php include "includes/header.php"; ?>

<link
    rel="stylesheet"
    href="css/delivery_partner_form.css"
>

<?php include "includes/sidebar.php"; ?>


<div class="main">

    <?php include "includes/topbar.php"; ?>


    <div class="content">

        <div class="form-card">

            <h1>
                🚚 Add Delivery Partner
            </h1>


            <p class="form-description">
                Add a new delivery partner to your GlowCare store.
            </p>


            <form
                action="save_delivery_partner.php"
                method="POST"
                enctype="multipart/form-data"
            >


                <!-- Full Name -->

                <div class="form-group">

                    <label for="name">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Enter full name"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >

                </div>


                <!-- Phone -->

                <div class="form-group">

                    <label for="phone">
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Enter phone number"
                        maxlength="15"
                        autocomplete="tel"
                        required
                    >

                </div>


                <!-- Email -->

                <div class="form-group">

                    <label for="email">
                        Email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter email address"
                        maxlength="150"
                        autocomplete="email"
                    >

                </div>


                <!-- Vehicle -->

                <div class="form-group">

                    <label for="vehicle">
                        Vehicle
                    </label>

                    <select
                        id="vehicle"
                        name="vehicle"
                    >

                        <option value="Bike">
                            Bike
                        </option>

                        <option value="Scooter">
                            Scooter
                        </option>

                        <option value="Van">
                            Van
                        </option>

                        <option value="Car">
                            Car
                        </option>

                    </select>

                </div>


                <!-- Vehicle Number -->

                <div class="form-group">

                    <label for="vehicle_no">
                        Vehicle Number
                    </label>

                    <input
                        type="text"
                        id="vehicle_no"
                        name="vehicle_no"
                        placeholder="Enter vehicle number"
                        maxlength="30"
                        required
                    >

                </div>


                <!-- Status -->

                <div class="form-group">

                    <label for="status">
                        Status
                    </label>

                    <select
                        id="status"
                        name="status"
                    >

                        <option value="Available">
                            Available
                        </option>

                        <option value="Delivering">
                            Delivering
                        </option>

                        <option value="On Leave">
                            On Leave
                        </option>

                        <option value="Inactive">
                            Inactive
                        </option>

                    </select>

                </div>


                <!-- Profile Photo -->

                <div class="form-group">

                    <label for="photo">
                        Profile Photo
                    </label>

                    <input
                        type="file"
                        id="photo"
                        name="photo"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <small class="file-help">
                        JPG, PNG or WEBP image.
                    </small>

                </div>


                <!-- Buttons -->

                <div class="buttons">

                    <button
                        type="submit"
                        class="save-btn"
                    >

                        💾 Save Partner

                    </button>


                    <a
                        href="delivery_partners.php"
                        class="cancel-btn"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</div>


<?php include "includes/footer.php"; ?>