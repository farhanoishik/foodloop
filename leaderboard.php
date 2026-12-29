<?php
session_start();
require 'db.php';

// Public page: visitors can view it without logging in
// Redirect back to correct dashboard based on role
$backLink = "index.php";
if (($_SESSION['role'] ?? '') == 'donor') $backLink = "donor_dashboard.php";
if (($_SESSION['role'] ?? '') == 'receiver') $backLink = "receiver_dashboard.php";
if (($_SESSION['role'] ?? '') == 'volunteer') $backLink = "volunteer_dashboard.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Leaderboard - FoodLoop</title>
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
          <li><a href="<?= $backLink ?>"><?= isset($_SESSION['user_id']) ? 'Dashboard' : 'Login' ?></a></li>
          <li><a href="impact_report.php">Impact Report</a></li>
          <?php if (isset($_SESSION['user_id'])): ?>
          <li><a href="logout.php" class="logout">Logout</a></li>
          <?php endif; ?>
        </ul>
      </nav>
    </header>
    
    <main>
        <section class="dashboard_box">
            <h2>Leaderboard</h2>

            <h3>Top Donors (Meals Donated)</h3>
            <table>
                <tr>
                    <th>Rank</th>
                    <th>Donor Name</th>
                    <th>Organization</th>
                    <th>Total Meals Donated</th>
                </tr>
                <?php
                $donorSql = "SELECT u.name, d.organization_name, SUM(c.quantity) as total_meals
                             FROM users u
                             LEFT JOIN donor d ON u.user_id = d.user_id
                             JOIN food_listing fl ON u.user_id = fl.donor_id
                             JOIN claim c ON fl.listing_id = c.listing_id
                             WHERE c.status = 'picked_up'
                             GROUP BY u.user_id, u.name, d.organization_name
                             ORDER BY total_meals DESC
                             LIMIT 5";
                $donorResult = $conn->query($donorSql);
                
                if ($donorResult->num_rows > 0) {
                    $rank = 1;
                    while($row = $donorResult->fetch_assoc()):
                ?>
                <tr>
                    <td><?= $rank++ ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['organization_name'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['total_meals']) ?> portions</td>
                </tr>
                <?php endwhile; } else { echo "<tr><td colspan='4' style='text-align:center;'>No donations completed yet.</td></tr>"; } ?>
            </table>

            <h3>Top Volunteers (Deliveries Completed)</h3>
            <table>
                <tr>
                    <th>Rank</th>
                    <th>Volunteer Name</th>
                    <th>Vehicle</th>
                    <th>Completed Deliveries</th>
                </tr>
                <?php
                $volunteerSql = "SELECT u.name, v.vehicle_type, COUNT(dt.task_id) as total_deliveries
                                 FROM users u
                                 LEFT JOIN volunteer v ON u.user_id = v.user_id
                                 JOIN delivery_task dt ON u.user_id = dt.volunteer_id
                                 WHERE dt.status = 'delivered'
                                 GROUP BY u.user_id, u.name, v.vehicle_type
                                 ORDER BY total_deliveries DESC
                                 LIMIT 5";
                $volunteerResult = $conn->query($volunteerSql);
                
                if ($volunteerResult->num_rows > 0) {
                    $rank = 1;
                    while($row = $volunteerResult->fetch_assoc()):
                ?>
                <tr>
                    <td><?= $rank++ ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['vehicle_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['total_deliveries']) ?></td>
                </tr>
                <?php endwhile; } else { echo "<tr><td colspan='4' style='text-align:center;'>No deliveries completed yet.</td></tr>"; } ?>
            </table>
        </section>
    </main>
</body>
</html>