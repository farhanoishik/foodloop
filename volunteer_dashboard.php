<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'volunteer') {
    header("Location: index.php");
    exit();
}

$volunteer_id = $_SESSION['user_id'];

// Handle Accepting a Task
if (isset($_POST['accept_task'])) {
    $task_id = (int)$_POST['task_id'];
    $conn->query("UPDATE delivery_task SET volunteer_id = $volunteer_id, status = 'accepted', accepted_at = NOW()
                  WHERE task_id = $task_id AND status = 'open'");
    if ($conn->affected_rows == 1) {
        $success = "Task accepted.";
    } else {
        $error = "Someone else already took this task.";
    }
}

// Handle Updating Task Status
if (isset($_POST['update_status'])) {
    $task_id = (int)$_POST['task_id'];
    $new_status = $_POST['new_status'];

    // A task can only move accepted -> picked_up -> delivered, by its own volunteer
    $changed = 0;
    if ($new_status == 'picked_up') {
        $conn->query("UPDATE delivery_task SET status = 'picked_up', picked_up_at = NOW()
                      WHERE task_id = $task_id AND volunteer_id = $volunteer_id AND status = 'accepted'");
        $changed = $conn->affected_rows;
    } elseif ($new_status == 'delivered') {
        $conn->query("UPDATE delivery_task SET status = 'delivered', delivered_at = NOW()
                      WHERE task_id = $task_id AND volunteer_id = $volunteer_id AND status = 'picked_up'");
        $changed = $conn->affected_rows;
        if ($changed > 0) {
            $conn->query("UPDATE claim SET status = 'picked_up'
                          WHERE claim_id IN (SELECT claim_id FROM delivery_task WHERE task_id = $task_id)");
        }
    }
    if ($changed > 0) {
        $success = "Task status updated to " . str_replace('_', ' ', $new_status);
    } else {
        $error = "That task could not be updated.";
    }
}

// Fetch Open Tasks
$openTasks = $conn->query("SELECT dt.task_id, fl.food_type, fl.description, fl.pickup_start, fl.pickup_end, a.area_name 
                           FROM delivery_task dt JOIN claim c ON dt.claim_id = c.claim_id 
                           JOIN food_listing fl ON c.listing_id = fl.listing_id 
                           JOIN area a ON fl.area_id = a.area_id WHERE dt.status = 'open'");

// Fetch My Accepted Tasks
$myTasks = $conn->query("SELECT dt.task_id, dt.status, fl.food_type, fl.description, fl.pickup_start, fl.pickup_end, a.area_name 
                         FROM delivery_task dt JOIN claim c ON dt.claim_id = c.claim_id 
                         JOIN food_listing fl ON c.listing_id = fl.listing_id 
                         JOIN area a ON fl.area_id = a.area_id
                         WHERE dt.volunteer_id = '$volunteer_id' AND dt.status != 'delivered'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Volunteer Dashboard - FoodLoop</title>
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
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> (Volunteer)</h2>
            
            <?php if(isset($success)) echo "<p class='msg ok'>$success</p>"; ?>
            <?php if(isset($error)) echo "<p class='msg err'>$error</p>"; ?>

            <h3>Available Delivery Tasks</h3>
            <table>
                <tr>
                    <th>Food</th>
                    <th>Description</th>
                    <th>Area</th>
                    <th>Pickup Window</th>
                    <th>Action</th>
                </tr>
                <?php if ($openTasks->num_rows > 0): ?>
                    <?php while($row = $openTasks->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['food_type']) ?></td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <td><?= htmlspecialchars($row['area_name']) ?></td>
                        <td><?= htmlspecialchars($row['pickup_start']) ?> to <?= htmlspecialchars($row['pickup_end']) ?></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="task_id" value="<?= $row['task_id'] ?>">
                                <button type="submit" name="accept_task" class="btn btn-green">Accept Task</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;">No open delivery tasks right now.</td></tr>
                <?php endif; ?>
            </table>

            <h3>My Accepted Tasks</h3>
            <table>
                <tr>
                    <th>Food</th>
                    <th>Description</th>
                    <th>Area</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php if ($myTasks->num_rows > 0): ?>
                    <?php while($row = $myTasks->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['food_type']) ?></td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <td><?= htmlspecialchars($row['area_name']) ?></td>
                        <td><strong><?= htmlspecialchars($row['status']) ?></strong></td>
                        <td>
                            <?php if ($row['status'] == 'accepted'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="task_id" value="<?= $row['task_id'] ?>">
                                    <input type="hidden" name="new_status" value="picked_up">
                                    <button type="submit" name="update_status" class="btn btn-yellow">Mark as Picked Up</button>
                                </form>
                            <?php elseif ($row['status'] == 'picked_up'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="task_id" value="<?= $row['task_id'] ?>">
                                    <input type="hidden" name="new_status" value="delivered">
                                    <button type="submit" name="update_status" class="btn btn-green">Mark as Delivered</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;">You have no active tasks.</td></tr>
                <?php endif; ?>
            </table>

        </section>
    </main>
</body>
</html>