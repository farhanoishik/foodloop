<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'donor') {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $listing_id = (int)$_GET['id'];
    $donor_id = $_SESSION['user_id'];

    // Rule: Cannot cancel if it has ANY claims (requested, approved, or picked_up)
    $checkResult = $conn->query("SELECT c.claim_id FROM claim c
                      JOIN food_listing fl ON c.listing_id = fl.listing_id
                      WHERE fl.listing_id = $listing_id AND fl.donor_id = $donor_id
                      AND c.status IN ('requested', 'approved', 'picked_up')");

    if ($checkResult->num_rows > 0) {
        die("<h3>Error: You cannot cancel this listing because it already has active claims.</h3>
             <p>Please reject the pending claims first if you want to cancel it.</p>
             <a href='donor_dashboard.php'>Go back to Dashboard</a>");
    }

    // Update status to cancelled
    $conn->query("UPDATE food_listing SET status = 'cancelled'
                  WHERE listing_id = $listing_id AND donor_id = $donor_id AND status = 'active'");
    header("Location: donor_dashboard.php");
    exit();
}
?>
