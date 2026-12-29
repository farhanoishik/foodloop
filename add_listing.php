<?php
session_start();
// Protect the page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'donor') {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Post a Surplus Listing - FoodLoop</title>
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
            <h1>Post a New Surplus Food Listing</h1>
            
            <form class="login_form" action="insert_listing.php" method="POST">
                <label style="margin-bottom: 5px; font-weight: bold;">Food Type:</label>
                <input type="text" name="food_type" placeholder="e.g., Rice and Curry, Bread" required>

                <label style="margin-bottom: 5px; font-weight: bold;">Description (Optional):</label>
                <input type="text" name="description" placeholder="e.g., Freshly cooked, vegetarian">

                <label style="margin-bottom: 5px; font-weight: bold;">Total Quantity (Portions):</label>
                <input type="number" name="total_quantity" min="1" placeholder="e.g., 50" required>

                <label style="margin-bottom: 5px; font-weight: bold;">Pickup Start Time:</label>
                <input type="datetime-local" name="pickup_start" required>

                <label style="margin-bottom: 5px; font-weight: bold;">Pickup End Time:</label>
                <input type="datetime-local" name="pickup_end" required>

                <label style="margin-bottom: 5px; font-weight: bold;">Expiry Time (Must be after pickup ends):</label>
                <input type="datetime-local" name="expiry_time" required>

                <button type="submit" class="btn btn-green" style="margin-top: 20px;">Post Listing</button>
                <a href="donor_dashboard.php" class="btn" style="text-align: center; display: block; margin-top: 10px; background-color: #6c757d;">Cancel</a>
            </form>
        </section>
    </main>
</body>
</html>