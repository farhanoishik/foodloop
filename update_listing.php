<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'donor') {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: donor_dashboard.php");
    exit();
} else {
    $listing_id = (int)$_POST['listing_id'];
    $donor_id = $_SESSION['user_id'];
    $food_type = esc($_POST['food_type']);
    $description = esc($_POST['description']);
    $new_total_qty = (int)$_POST['total_quantity'];
    
    $pickup_start = date('Y-m-d H:i:s', strtotime($_POST['pickup_start']));
    $pickup_end = date('Y-m-d H:i:s', strtotime($_POST['pickup_end']));
    $expiry_time = date('Y-m-d H:i:s', strtotime($_POST['expiry_time']));

    // Old quantities are needed to work out the new remaining quantity
    $row = $conn->query("SELECT total_quantity, remaining_quantity FROM food_listing
              WHERE listing_id = $listing_id AND donor_id = $donor_id AND status = 'active'")->fetch_assoc();
    $claimed = $row ? $row['total_quantity'] - $row['remaining_quantity'] : 0;

    if (!$row) {
        $error = "Error: This listing can no longer be edited.";
    } elseif ($new_total_qty < max(1, $claimed)) {
        $error = "Error: Total quantity must be at least " . max(1, $claimed) . ".";
    } elseif (strtotime($pickup_end) <= strtotime($pickup_start)) {
        $error = "Error: Pickup end time must be after pickup start time.";
    } elseif (strtotime($expiry_time) <= strtotime($pickup_end) || strtotime($expiry_time) <= time()) {
        $error = "Error: Expiry time must be after pickup end time and in the future.";
    } else {
        $remaining = $new_total_qty - $claimed;
        $conn->query("UPDATE food_listing SET food_type = '$food_type', description = '$description',
                      total_quantity = $new_total_qty, remaining_quantity = $remaining,
                      pickup_start = '$pickup_start', pickup_end = '$pickup_end', expiry_time = '$expiry_time'
                      WHERE listing_id = $listing_id AND donor_id = $donor_id");
        header("Location: donor_dashboard.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Update Listing - FoodLoop</title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet" />
</head>
<body>
    <header>
      <nav>
        <div class="nav_logo"><h1><a href="home.php">FOODLOOP</a></h1></div>
        <ul class="nav_link">
          <li><a href="donor_dashboard.php">Back to Dashboard</a></li>
          <li><a href="logout.php" class="logout">Logout</a></li>
        </ul>
      </nav>
    </header>
    
    <main>
        <section class="login_box">
            <h1>Update Listing</h1>
            
            <?php if(isset($error)) echo "<p class='msg err'>$error</p>"; ?>
            <?php if(isset($success)) echo "<p class='msg ok'>$success</p>"; ?>

            <p style="text-align:center; margin-bottom:20px;">Please note: If you have already received claims, you cannot reduce the total quantity below the amount that has been claimed.</p>
            
            <form class="login_form" action="update_listing.php" method="POST">
                <input type="hidden" name="listing_id" value="<?= isset($_POST['listing_id']) ? htmlspecialchars($_POST['listing_id']) : '' ?>">

                <label>Food Type:</label>
                <input type="text" name="food_type" value="<?= isset($_POST['food_type']) ? htmlspecialchars($_POST['food_type']) : '' ?>" required>

                <label>Description:</label>
                <input type="text" name="description" value="<?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?>">

                <label>Total Quantity:</label>
                <input type="number" name="total_quantity" value="<?= isset($_POST['total_quantity']) ? htmlspecialchars($_POST['total_quantity']) : '' ?>" required>

                <label>Pickup Start:</label>
                <input type="datetime-local" name="pickup_start" value="<?= isset($_POST['pickup_start']) ? htmlspecialchars($_POST['pickup_start']) : '' ?>" required>

                <label>Pickup End:</label>
                <input type="datetime-local" name="pickup_end" value="<?= isset($_POST['pickup_end']) ? htmlspecialchars($_POST['pickup_end']) : '' ?>" required>

                <label>Expiry Time:</label>
                <input type="datetime-local" name="expiry_time" value="<?= isset($_POST['expiry_time']) ? htmlspecialchars($_POST['expiry_time']) : '' ?>" required>

                <button type="submit" class="btn btn-green" style="margin-top:20px;">Save Changes</button>
                <a href="donor_dashboard.php" class="btn" style="text-align:center; margin-top:10px; display:block;">Cancel</a>
            </form>
        </section>
    </main>
</body>
</html>