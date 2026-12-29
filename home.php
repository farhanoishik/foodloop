<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FoodLoop</title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@300..700&display=swap" rel="stylesheet" />
</head>
<body>
    <header>
      <nav>
        <div class="nav_logo">
            <h1><a href="home.php">FOODLOOP</a></h1>
        </div>
        <ul class="nav_link">
          <?php if(isset($_SESSION['user_id'])): ?>
              <li><a href="index.php">Dashboard</a></li>
          <?php else: ?>
              <li><a href="index.php">Login / Register</a></li>
          <?php endif; ?>
        </ul>
      </nav>
    </header>
    
    <main>
        <section class="hero">
            <h1>Share surplus food</h1>
            <p>Restaurants, hostels and event organisers post extra food. NGOs and individuals claim it, and volunteers deliver it.</p>
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="index.php" class="btn">Go to Dashboard</a>
            <?php else: ?>
                <a href="index.php" class="btn">Login</a>
            <?php endif; ?>
        </section>

        <section class="features">
            <div class="feature-card">
                <h3>Donors</h3>
                <p>Post extra food and approve claims.</p>
            </div>
            <div class="feature-card">
                <h3>Receivers</h3>
                <p>See available food and claim what you need.</p>
            </div>
            <div class="feature-card">
                <h3>Volunteers</h3>
                <p>Accept a task, pick up the food and deliver it.</p>
            </div>
        </section>
    </main>
</body>
</html>