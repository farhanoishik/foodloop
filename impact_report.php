<?php
session_start();
require 'db.php';

// Public page: visitors can view it without logging in
$backLink = "index.php";
if (($_SESSION['role'] ?? '') == 'donor') $backLink = "donor_dashboard.php";
if (($_SESSION['role'] ?? '') == 'receiver') $backLink = "receiver_dashboard.php";
if (($_SESSION['role'] ?? '') == 'volunteer') $backLink = "volunteer_dashboard.php";

// Subquery to get grand totals
$totalSql = "SELECT 
                (SELECT SUM(quantity) FROM claim WHERE status = 'picked_up') as total_saved,
                (SELECT SUM(remaining_quantity) FROM food_listing WHERE status = 'expired') as total_wasted";
$totalResult = $conn->query($totalSql);
$totals = $totalResult->fetch_assoc();

$total_saved = $totals['total_saved'] ? $totals['total_saved'] : 0;
$total_wasted = $totals['total_wasted'] ? $totals['total_wasted'] : 0;

// Main Report Query
// Saved = portions actually delivered. Wasted = portions left over on expired listings.
$reportSql = "SELECT 
                a.area_name,
                DATE_FORMAT(fl.posted_at, '%Y-%m') AS report_month,
                SUM(COALESCE(s.saved, 0)) AS meals_saved,
                SUM(CASE WHEN fl.status = 'expired' THEN fl.remaining_quantity ELSE 0 END) AS meals_wasted
              FROM food_listing fl
              JOIN area a ON fl.area_id = a.area_id
              LEFT JOIN (SELECT listing_id, SUM(quantity) AS saved FROM claim
                         WHERE status = 'picked_up' GROUP BY listing_id) s ON s.listing_id = fl.listing_id
              GROUP BY a.area_name, report_month
              HAVING meals_saved > 0 OR meals_wasted > 0
              ORDER BY report_month DESC, a.area_name";
$reportResult = $conn->query($reportSql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Impact Report - FoodLoop</title>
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
          <li><a href="leaderboard.php">Leaderboard</a></li>
          <?php if (isset($_SESSION['user_id'])): ?>
          <li><a href="logout.php" class="logout">Logout</a></li>
          <?php endif; ?>
        </ul>
      </nav>
    </header>
    
    <main>
        <section class="dashboard_box">
            <h2>Impact Report</h2>
            <p style="text-align:center; margin-bottom: 20px;">Delivered and expired portions by area and month.</p>

            <!-- Grand Totals Display -->
            <div class="card-container">
                <div class="card card-saved">
                    <h2><?= $total_saved ?></h2>
                    <p>Total Meals Saved</p>
                </div>
                <div class="card card-wasted">
                    <h2><?= $total_wasted ?></h2>
                    <p>Total Meals Wasted</p>
                </div>
            </div>

            <h3>Breakdown by Area and Month</h3>
            <table>
                <tr>
                    <th>Area</th>
                    <th>Month</th>
                    <th>Meals Saved (Delivered)</th>
                    <th>Meals Wasted (Expired)</th>
                </tr>
                <?php if ($reportResult->num_rows > 0): ?>
                    <?php while($row = $reportResult->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['area_name']) ?></td>
                        <td><?= htmlspecialchars($row['report_month']) ?></td>
                        <td class="good"><?= htmlspecialchars($row['meals_saved']) ?></td>
                        <td class="bad"><?= htmlspecialchars($row['meals_wasted']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center;">No delivered or expired food yet.</td></tr>
                <?php endif; ?>
            </table>
        </section>
    </main>
</body>
</html>