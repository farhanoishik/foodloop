<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'receiver') {
    header("Location: index.php");
    exit();
}

$receiver_id = $_SESSION['user_id'];

// Handle the Claim submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['claim_listing'])) {
    $listing_id = (int)$_POST['listing_id'];
    $quantity = (int)$_POST['quantity'];
    $reason = esc($_POST['reason']);
    // Check how much is left before claiming
    $row = $conn->query("SELECT remaining_quantity FROM food_listing
                         WHERE listing_id = $listing_id AND status = 'active'")->fetch_assoc();

    if ($row && $quantity >= 1 && $quantity <= $row['remaining_quantity']) {
        $conn->query("INSERT INTO claim (listing_id, receiver_id, quantity, claim_reason)
                      VALUES ($listing_id, $receiver_id, $quantity, '$reason')");
        $conn->query("UPDATE food_listing SET remaining_quantity = remaining_quantity - $quantity
                      WHERE listing_id = $listing_id");
        $success = "Claim sent. Wait for the donor to approve it.";
    } else {
        $error = "That quantity is no longer available.";
    }
}

// Handle Rating submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['rate_donor'])) {
    $claim_id = (int)$_POST['claim_id'];
    $score = (int)$_POST['score'];
    $comment = esc($_POST['comment']);

    // Only your own delivered claim, rated once
    $donorResult = $conn->query("SELECT fl.donor_id FROM claim c JOIN food_listing fl ON c.listing_id = fl.listing_id
                      WHERE c.claim_id = $claim_id AND c.receiver_id = $receiver_id AND c.status = 'picked_up'
                      AND NOT EXISTS (SELECT * FROM rating r WHERE r.claim_id = c.claim_id)");
    if ($donorResult->num_rows > 0 && $score >= 1 && $score <= 5) {
        $donor_id = $donorResult->fetch_assoc()['donor_id'];
        $conn->query("INSERT INTO rating (claim_id, receiver_id, donor_id, score, comment)
                      VALUES ($claim_id, $receiver_id, $donor_id, $score, '$comment')");
        $success = "Rating saved.";
    }
}

// Search and filter
$search = $_GET['search'] ?? '';
$area = (int)($_GET['area'] ?? 0);

$sql = "SELECT fl.*, a.area_name, d.organization_name,
        (SELECT AVG(r.score) FROM rating r WHERE r.donor_id = fl.donor_id) AS avg_score
        FROM food_listing fl JOIN area a ON fl.area_id = a.area_id JOIN donor d ON fl.donor_id = d.user_id
        WHERE fl.remaining_quantity > 0 AND fl.status = 'active'";
if ($search != '') {
    $word = esc($search);
    $sql .= " AND (fl.food_type LIKE '%$word%' OR fl.description LIKE '%$word%')";
}
if ($area > 0) {
    $sql .= " AND fl.area_id = $area";
}
$sql .= " ORDER BY fl.expiry_time";
$listings = $conn->query($sql);
$areas = $conn->query("SELECT area_id, area_name FROM area ORDER BY area_name");
?> 

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Receiver Dashboard - FoodLoop</title>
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
          <li><a href="logout.php" class="logout">Logout</a></li>
        </ul>
      </nav>
    </header>
    
    <main>
        <section class="dashboard_box">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> (Receiver)</h2>
            
            <?php if(isset($success)) echo "<p class='msg ok'>$success</p>"; ?>
            <?php if(isset($error)) echo "<p class='msg err'>$error</p>"; ?>

            <h3>Available Food</h3>
            <form method="GET" class="rating-form">
                <input type="text" name="search" placeholder="Search food" value="<?= htmlspecialchars($search) ?>">
                <select name="area">
                    <option value="0">All areas</option>
                    <?php while($a = $areas->fetch_assoc()): ?>
                    <option value="<?= $a['area_id'] ?>" <?= $area == $a['area_id'] ? 'selected' : '' ?>><?= htmlspecialchars($a['area_name']) ?></option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn">Search</button>
                <a href="receiver_dashboard.php" class="link">Clear</a>
            </form>
            <table>
                <tr>
                    <th>Food Type</th>
                    <th>Donor</th>
                    <th>Rating</th>
                    <th>Description</th>
                    <th>Area</th>
                    <th>Qty Available</th>
                    <th>Expiry</th>
                    <th>Action</th>
                </tr>
                <?php if ($listings->num_rows > 0): ?>
                    <?php while($row = $listings->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['food_type']) ?></td>
                        <td><?= htmlspecialchars($row['organization_name']) ?></td>
                        <td><?= $row['avg_score'] ? round($row['avg_score'], 1) . '/5' : 'No ratings' ?></td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <td><?= htmlspecialchars($row['area_name']) ?></td>
                        <td><?= htmlspecialchars($row['remaining_quantity']) ?></td>
                        <td><?= htmlspecialchars($row['expiry_time']) ?></td>
                        <td>
                            <form method="POST" class="rating-form">
                                <input type="hidden" name="listing_id" value="<?= $row['listing_id'] ?>">
                                <input type="number" name="quantity" min="1" max="<?= $row['remaining_quantity'] ?>" required style="width:60px; padding:5px;">
                                <input type="text" name="reason" placeholder="Reason..." required style="padding:5px;">
                                <button type="submit" name="claim_listing" class="btn btn-green">Claim</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align:center;">No matching food found.</td></tr>
                <?php endif; ?>
            </table>

            <h3>My Claims & Ratings</h3>
            <table>
                <tr>
                    <th>Food Type</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Pickup Code</th>
                    <th>Action</th>
                </tr>
                <?php 
                $myClaims = $conn->query("SELECT c.claim_id, c.quantity, c.status, c.pickup_code, fl.food_type, 
                                (SELECT COUNT(*) FROM rating r WHERE r.claim_id = c.claim_id) as has_rated
                                FROM claim c JOIN food_listing fl ON c.listing_id = fl.listing_id 
                                WHERE c.receiver_id = $receiver_id ORDER BY c.claimed_at DESC");
                
                if ($myClaims->num_rows > 0) {
                    while($c = $myClaims->fetch_assoc()): 
                ?>
                <tr>
                    <td><?= htmlspecialchars($c['food_type']) ?></td>
                    <td><?= htmlspecialchars($c['quantity']) ?></td>
                    <td><strong><?= htmlspecialchars($c['status']) ?></strong></td>
                    <td><?= $c['pickup_code'] ? htmlspecialchars($c['pickup_code']) : 'N/A' ?></td>
                    <td>
                        <?php if ($c['status'] == 'picked_up' && $c['has_rated'] == 0): ?>
                            <form method="POST" class="rating-form">
                                <input type="hidden" name="claim_id" value="<?= $c['claim_id'] ?>">
                                <select name="score" required>
                                    <option value="" disabled selected>Score</option>
                                    <option value="5">5/5</option>
                                    <option value="4">4/5</option>
                                    <option value="3">3/5</option>
                                    <option value="2">2/5</option>
                                    <option value="1">1/5</option>
                                </select>
                                <input type="text" name="comment" placeholder="Comment">
                                <button type="submit" name="rate_donor" class="btn">Rate</button>
                            </form>
                        <?php elseif ($c['has_rated'] > 0): ?>
                            <span class="good">Rated</span>
                        <?php else: ?>
                            <span style="color:gray;"><?= $c['status'] == 'rejected' ? 'Rejected' : 'Wait for delivery' ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; } else { echo "<tr><td colspan='5' style='text-align:center;'>You have not made any claims yet.</td></tr>"; } ?>
            </table>

            <h3>Donor Ratings</h3>
            <table>
                <tr>
                    <th>Donor</th>
                    <th>Score</th>
                    <th>Comment</th>
                </tr>
                <?php
                $reviews = $conn->query("SELECT d.organization_name, r.score, r.comment FROM rating r
                                         JOIN donor d ON r.donor_id = d.user_id ORDER BY r.claim_id DESC");
                if ($reviews->num_rows > 0) {
                    while($r = $reviews->fetch_assoc()):
                ?>
                <tr>
                    <td><?= htmlspecialchars($r['organization_name']) ?></td>
                    <td><?= $r['score'] ?>/5</td>
                    <td><?= htmlspecialchars($r['comment'] ?? '') ?></td>
                </tr>
                <?php endwhile; } else { echo "<tr><td colspan='3' style='text-align:center;'>No ratings yet.</td></tr>"; } ?>
            </table>

        </section>
    </main>
</body>
</html>