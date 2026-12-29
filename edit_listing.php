<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'donor') {
    header("Location: index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: donor_dashboard.php");
    exit();
}

$listing_id = (int)$_GET['id'];
$donor_id = $_SESSION['user_id'];

// Fetch the listing
$result = $conn->query("SELECT * FROM food_listing WHERE listing_id = $listing_id AND donor_id = $donor_id AND status = 'active'");

if ($result->num_rows == 0) {
    die("Listing not found or you do not have permission to edit it. <a href='donor_dashboard.php'>Go back</a>");
}

$row = $result->fetch_assoc();
$claimed = $row['total_quantity'] - $row['remaining_quantity'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Edit Listing - FoodLoop</title>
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
          <li><a href="donor_dashboard.php">Dashboard</a></li>
          <li><a href="logout.php" class="logout">Logout</a></li>
        </ul>
      </nav>
    </header>
    
    <main>
        <section class="login_box">
            <h1>Edit Food Listing</h1>
            <p style="text-align:center; margin-bottom: 20px; color: #555;">
                <strong>Note:</strong> <?= $claimed ?> portions have already been claimed. You cannot lower the total quantity below this number.
            </p>

            <form class="login_form" action="update_listing.php" method="POST">
                <input type="hidden" name="listing_id" value="<?php echo $row['listing_id']; ?>">
                
                <label style="margin-bottom: 5px; font-weight: bold;">Food Type:</label>
                <input type="text" name="food_type" value="<?php echo htmlspecialchars($row['food_type']); ?>" required>

                <label style="margin-bottom: 5px; font-weight: bold;">Description:</label>
                <input type="text" name="description" value="<?php echo htmlspecialchars($row['description']); ?>">

                <label style="margin-bottom: 5px; font-weight: bold;">Total Quantity:</label>
                <input type="number" name="total_quantity" min="<?php echo max(1, $claimed); ?>" value="<?php echo $row['total_quantity']; ?>" required>

                <label style="margin-bottom: 5px; font-weight: bold;">Pickup Start:</label>
                <input type="datetime-local" name="pickup_start" value="<?php echo date('Y-m-d\TH:i', strtotime($row['pickup_start'])); ?>" required>

                <label style="margin-bottom: 5px; font-weight: bold;">Pickup End:</label>
                <input type="datetime-local" name="pickup_end" value="<?php echo date('Y-m-d\TH:i', strtotime($row['pickup_end'])); ?>" required>

                <label style="margin-bottom: 5px; font-weight: bold;">Expiry Time:</label>
                <input type="datetime-local" name="expiry_time" value="<?php echo date('Y-m-d\TH:i', strtotime($row['expiry_time'])); ?>" required>

                <button type="submit" class="btn btn-green" style="margin-top: 20px;">Update Listing</button>
                <a href="donor_dashboard.php" class="btn" style="text-align: center; display: block; margin-top: 10px; background-color: #6c757d;">Cancel</a>
            </form>
        </section>
    </main>
</body>
</html>