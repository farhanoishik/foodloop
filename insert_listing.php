<?php
session_start();
require 'db.php';

// Protect the page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'donor') {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: add_listing.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $donor_id = $_SESSION['user_id'];
    $area_id = $conn->query("SELECT area_id FROM users WHERE user_id = $donor_id")->fetch_assoc()['area_id']; // donor's own area
    
    $food_type = esc($_POST['food_type']);
    $description = esc($_POST['description']);
    $total_quantity = (int)$_POST['total_quantity'];
    
    // Format dates for MySQL
    $pickup_start = date('Y-m-d H:i:s', strtotime($_POST['pickup_start']));
    $pickup_end = date('Y-m-d H:i:s', strtotime($_POST['pickup_end']));
    $expiry_time = date('Y-m-d H:i:s', strtotime($_POST['expiry_time']));

    // Validation
    if ($total_quantity < 1) {
        $error = "Error: Quantity must be at least 1.";
    } elseif (strtotime($pickup_end) <= strtotime($pickup_start)) {
        $error = "Error: Pickup end time must be after pickup start time.";
    } elseif (strtotime($expiry_time) <= strtotime($pickup_end)) {
        $error = "Error: Expiry time must be after pickup end time.";
    } elseif (strtotime($expiry_time) <= time()) {
        $error = "Error: Expiry time must be in the future.";
    } else {
        $conn->query("INSERT INTO food_listing (donor_id, area_id, food_type, description, total_quantity, remaining_quantity, pickup_start, pickup_end, expiry_time)
                      VALUES ($donor_id, $area_id, '$food_type', '$description', $total_quantity, $total_quantity, '$pickup_start', '$pickup_end', '$expiry_time')");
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
    <title>Error - FoodLoop</title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet" />
</head>
<body>
    <header>
      <nav>
        <div class="nav_logo"><h1><a href="home.php">FOODLOOP</a></h1></div>
      </nav>
    </header>
    
    <main>
        <section class="login_box">
            <h1>Listing not saved</h1>
            
            <p class="msg err">
                <?= htmlspecialchars($error) ?>
            </p>

            <a href="add_listing.php" class="btn" style="text-align:center; display:block; margin-bottom: 10px;">Try Again</a>
            <a href="donor_dashboard.php" class="btn btn-green" style="text-align:center; display:block;">Back to Dashboard</a>
        </section>
    </main>
</body>
</html>