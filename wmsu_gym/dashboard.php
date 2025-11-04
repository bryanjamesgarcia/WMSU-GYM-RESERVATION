<?php
include 'db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Auto-update statuses
$conn->query("
    UPDATE reservations
    SET status = 'Completed'
    WHERE status = 'Approved' AND date < CURDATE()
");

$conn->query("
    UPDATE gym_info 
    SET status = (
        CASE 
            WHEN EXISTS (SELECT 1 FROM reservations WHERE status='Approved' AND date = CURDATE()) THEN 'Reserved'
            ELSE 'Available'
        END
    )
");

// Get gym info
$info = $conn->query("SELECT * FROM gym_info LIMIT 1")->fetch_assoc();

// Fetch reservations
$res_stmt = $conn->prepare("SELECT * FROM reservations WHERE user_id=? ORDER BY date DESC");
$res_stmt->bind_param("i", $_SESSION['user_id']);
$res_stmt->execute();
$res_result = $res_stmt->get_result();

// Fetch usage history
$hist_stmt = $conn->prepare("SELECT * FROM usage_history WHERE user_id=? ORDER BY check_in DESC");
$hist_stmt->bind_param("i", $_SESSION['user_id']);
$hist_stmt->execute();
$hist_result = $hist_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard | WMSU Gym Reservation System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="header">
        <h1>👋 Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
        <p>WMSU Gym Reservation Dashboard</p>
    </div>

    <div class="info-card" style="text-align:center;">
        <a href="reserve.php" class="btn">📅 Make a Reservation</a>
        <?php if ($_SESSION['role'] == 'admin'): ?>
            <a href="admin.php" class="btn">🛠 Admin Panel</a>
            <a href="create_admin.php" class="btn btn-accent">➕ Create User</a>
        <?php endif; ?>
        <a href="logout.php" class="btn btn-secondary">🚪 Logout</a>
    </div>

    <div class="info-card">
        <h2>🏛 Gym Information</h2>
        <p><strong>Capacity:</strong> <?php echo htmlspecialchars($info['capacity']); ?></p>
        <p><strong>Operating Hours:</strong> <?php echo htmlspecialchars($info['operating_hours']); ?></p>
        <p><strong>Rules:</strong> <?php echo nl2br(htmlspecialchars($info['rules'])); ?></p>
        <p><strong>Status:</strong> 
            <span class="status <?php echo strtolower($info['status']); ?>">
                <?php echo htmlspecialchars($info['status']); ?>
            </span>
        </p>
    </div>

    <div class="info-card">
        <h2>📋 My Reservations</h2>
        <?php if ($res_result->num_rows == 0): ?>
            <p>No reservations yet.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php while ($row = $res_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                        <td><?php echo date('h:i A', strtotime($row['start_time'])); ?></td>
                        <td><?php echo date('h:i A', strtotime($row['end_time'])); ?></td>
                        <td>
                            <span class="status <?php echo strtolower($row['status']); ?>">
                                <?php echo htmlspecialchars($row['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (in_array($row['status'], ['Pending', 'Approved'])): ?>
                                <a href="cancel_reservation.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary">Cancel</a>
                                <a href="reschedule_reservation.php?id=<?php echo $row['id']; ?>" class="btn">Reschedule</a>
                            <?php elseif ($row['status'] == 'Completed'): ?>
                                ✔ Completed
                            <?php elseif ($row['status'] == 'Declined'): ?>
                                ✖ Declined
                            <?php elseif ($row['status'] == 'Cancelled'): ?>
                                🗙 Cancelled
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="info-card">
        <h2>📊 Usage History</h2>
        <?php if ($hist_result->num_rows == 0): ?>
            <p>No usage history yet.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Check-in</th>
                    <th>Check-out</th>
                </tr>
                <?php while ($h = $hist_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($h['check_in']); ?></td>
                        <td><?php echo htmlspecialchars($h['check_out']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
