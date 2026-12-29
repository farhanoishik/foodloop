<?php
session_start();
require 'db.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'donor') { header("Location: donor_dashboard.php"); exit(); }
    elseif ($_SESSION['role'] == 'receiver') { header("Location: receiver_dashboard.php"); exit(); }
    elseif ($_SESSION['role'] == 'volunteer') { header("Location: volunteer_dashboard.php"); exit(); }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $selected_role = $_POST['role'];

    $result = $conn->query("SELECT user_id, name, password, role FROM users
                            WHERE email = '" . esc($email) . "' AND role = '" . esc($selected_role) . "'");

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($password === $row['password']) {
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['name'] = $row['name'];
            $_SESSION['role'] = $row['role'];
            
            if ($row['role'] == 'donor') { header("Location: donor_dashboard.php"); }
            elseif ($row['role'] == 'receiver') { header("Location: receiver_dashboard.php"); }
            elseif ($row['role'] == 'volunteer') { header("Location: volunteer_dashboard.php"); }
            exit();
        } else { $error = "Invalid password!"; }
    } else { $error = "No user found with that email for the selected role!"; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>FoodLoop - Login</title>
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
          <li><a href="leaderboard.php">Leaderboard</a></li>
          <li><a href="impact_report.php">Impact Report</a></li>
        </ul>
      </nav>
    </header>
    <main>
      <section class="login">
        <div class="login_box">
          <h1>Login</h1>
          <?php if(isset($error)) { echo "<p class='msg err'>$error</p>"; } ?>
          <form class="login_form" action="" method="POST">
            <select name="role" required>
                <option value="" disabled selected>-- Select Role --</option>
                <option value="donor">Donor</option>
                <option value="receiver">Receiver</option>
                <option value="volunteer">Volunteer</option>
            </select>
            <input type="email" name="email" placeholder="Email" required />
            <input type="password" name="password" placeholder="Password" required />
            <button type="submit">Login</button>
          </form>
        </div>
        
        <div class="login_box" style="max-width: 400px; margin-top: 10px;">
            <h3>Test accounts</h3>
            <form method="POST" style="margin-bottom:5px;">
                <input type="hidden" name="email" value="cafe@test.com">
                <input type="hidden" name="password" value="password123">
                <input type="hidden" name="role" value="donor">
                <button type="submit" class="btn btn-green" style="width:100%;">Login as Donor</button>
            </form>
            <form method="POST" style="margin-bottom:5px;">
                <input type="hidden" name="email" value="ngo@test.com">
                <input type="hidden" name="password" value="password123">
                <input type="hidden" name="role" value="receiver">
                <button type="submit" class="btn btn-yellow" style="width:100%;">Login as Receiver</button>
            </form>
            <form method="POST">
                <input type="hidden" name="email" value="volunteer@test.com">
                <input type="hidden" name="password" value="password123">
                <input type="hidden" name="role" value="volunteer">
                <button type="submit" class="btn" style="width:100%;">Login as Volunteer</button>
            </form>
        </div>
      </section>
    </main>
</body>
</html>