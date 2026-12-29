<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'donor') {
    header("Location: index.php");
    exit();
}

$donor_id = $_SESSION['user_id'];

// Handle Approving a Claim
if (isset($_POST['approve_claim'])) {
    $claim_id = (int)$_POST['claim_id'];
    $pickup_code = strtoupper(substr(md5(rand()), 0, 6));

    // Only a pending claim on this donor's own listing can be approved
    $conn->query("UPDATE claim SET status = 'approved', pickup_code = '$pickup_code'
                  WHERE claim_id = $claim_id AND status = 'requested'
                  AND listing_id IN (SELECT listing_id FROM food_listing WHERE donor_id = $donor_id)");
    if ($conn->affected_rows == 1) {
        $conn->query("INSERT INTO delivery_task (claim_id, status) VALUES ($claim_id, 'open')");
        $success = "Claim approved. Pickup code for the receiver: <strong>$pickup_code</strong>";
    } else {
        $error = "This claim is no longer pending.";
    }
}

if (isset($_POST['reject_claim'])) {
    $claim_id = (int)$_POST['claim_id'];

    $claim = $conn->query("SELECT listing_id, quantity FROM claim
                           WHERE claim_id = $claim_id AND status = 'requested'
                           AND listing_id IN (SELECT listing_id FROM food_listing WHERE donor_id = $donor_id)")->fetch_assoc();
    if ($claim) {
        $conn->query("UPDATE claim SET status = 'rejected' WHERE claim_id = $claim_id");
        $conn->query("UPDATE food_listing SET remaining_quantity = remaining_quantity + {$claim['quantity']}
                      WHERE listing_id = {$claim['listing_id']}");
        $success = "Claim rejected and quantity returned to the listing.";
    } else {
        $error = "This claim is no longer pending.";
    }
}

// Fetch pending claims
$pending_claims = $conn->query("SELECT c.claim_id, c.listing_id, c.quantity, c.claim_reason, u.name as receiver_name, fl.food_type 
        FROM claim c JOIN food_listing fl ON c.listing_id = fl.listing_id JOIN users u ON c.receiver_id = u.user_id 
        WHERE fl.donor_id = $donor_id AND c.status = 'requested'");

// Fetch approved claims
$approved_claims = $conn->query("SELECT c.claim_id, c.quantity, c.pickup_code, u.name as receiver_name, fl.food_type 
                FROM claim c JOIN food_listing fl ON c.listing_id = fl.listing_id JOIN users u ON c.receiver_id = u.user_id 
                WHERE fl.donor_id = $donor_id AND c.status = 'approved'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Donor Dashboard - FoodLoop</title>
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
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> (Donor)</h2>
            
            <?php if(isset($success)) echo "<p class='msg ok'>$success</p>"; ?>
            <?php if(isset($error)) echo "<p class='msg err'>$error</p>"; ?>

            <a href="add_listing.php" class="btn btn-green" style="width: 200px; margin: 0 auto 20px auto; text-align:center;">+ Post New Food Listing</a>

            <h3>Pending Claims (Action Required)</h3>
            <table>
                <tr>
                    <th>Food</th>
                    <th>Receiver</th>
                    <th>Qty</th>
                    <th>Reason</th>
                    <th>Action</th>
                </tr>
                <?php if ($pending_claims->num_rows > 0): ?>
                    <?php while($row = $pending_claims->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['food_type']) ?></td>
                        <td><?= htmlspecialchars($row['receiver_name']) ?></td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td><?= htmlspecialchars($row['claim_reason']) ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="claim_id" value="<?= $row['claim_id'] ?>">
                                <button type="submit" name="approve_claim" class="btn btn-green">Approve</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="claim_id" value="<?= $row['claim_id'] ?>">
                                <button type="submit" name="reject_claim" class="btn btn-red">Reject</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;">No pending claims right now.</td></tr>
                <?php endif; ?>
            </table>

            <h3>Approved Claims (Ready for Pickup)</h3>
            <table>
                <tr>
                    <th>Food</th>
                    <th>Receiver</th>
                    <th>Qty</th>
                    <th>Pickup Code</th>
                </tr>
                <?php if ($approved_claims->num_rows > 0): ?>
                    <?php while($row = $approved_claims->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['food_type']) ?></td>
                        <td><?= htmlspecialchars($row['receiver_name']) ?></td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td class="code"><?= htmlspecialchars($row['pickup_code']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center;">No approved claims yet.</td></tr>
                <?php endif; ?>
            </table>

            <h3>My Posted Listings</h3>
            <table>
                <tr>
                    <th>Food</th>
                    <th>Total Qty</th>
                    <th>Remaining</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php 
                $myListings = $conn->query("SELECT * FROM food_listing WHERE donor_id = $donor_id ORDER BY posted_at DESC");
                if ($myListings->num_rows > 0) {
                    while($l = $myListings->fetch_assoc()): 
                ?>
                <tr>
                    <td><?= htmlspecialchars($l['food_type']) ?></td>
                    <td><?= htmlspecialchars($l['total_quantity']) ?></td>
                    <td><?= htmlspecialchars($l['remaining_quantity']) ?></td>
                    <td><?= htmlspecialchars($l['status']) ?></td>
                    <td>
                        <?php 
                        $claimCheck = $conn->query("SELECT claim_id FROM claim WHERE status != 'rejected' AND listing_id = " . (int)$l['listing_id']);
                        $hasClaims = $claimCheck->num_rows > 0;
                        
                        if($l['status'] == 'active'): 
                            if(!$hasClaims): 
                        ?>
                                <a href="edit_listing.php?id=<?= $l['listing_id'] ?>" class="link">Edit</a> | 
                                <a href="cancel_listing.php?id=<?= $l['listing_id'] ?>" onclick="return confirm('Are you sure?');" class="link bad">Cancel</a>
                        <?php else: ?>
                                <span style="color: gray; font-style: italic;">Claimed listings cannot be cancelled</span>
                        <?php endif; else: ?>
                            <span style="color: gray;">N/A (Status: <?= htmlspecialchars($l['status']) ?>)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; } else { echo "<tr><td colspan='5' style='text-align:center;'>You haven't posted any listings yet.</td></tr>"; } ?>
            </table>

        </section>
    </main>
</body>
</html>