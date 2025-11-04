<?php
session_start();
include 'db_connect.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}


$conn->query("
    UPDATE reservations
    SET status = 'Completed'
    WHERE status = 'Approved' AND date < CURDATE()
");


$hasActive = $conn->query("
    SELECT 1 FROM reservations
    WHERE status = 'Approved'
    AND date >= CURDATE()
    LIMIT 1
");
$conn->query("UPDATE gym_info SET status='" . ($hasActive->num_rows > 0 ? 'Reserved' : 'Available') . "' WHERE id=1");

if (isset($_GET['action'], $_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];

    if ($action === 'approve') {
        $conn->query("UPDATE reservations SET status='Approved' WHERE id=$id");
    } elseif ($action === 'decline') {
        $conn->query("UPDATE reservations SET status='Declined' WHERE id=$id");
    } elseif ($action === 'cancel') {
        $conn->query("UPDATE reservations SET status='Cancelled' WHERE id=$id");
    }

  
    $hasActive = $conn->query("
        SELECT 1 FROM reservations
        WHERE status='Approved'
        AND date >= CURDATE()
        LIMIT 1
    ");
    $conn->query("UPDATE gym_info SET status='" . ($hasActive->num_rows > 0 ? 'Reserved' : 'Available') . "' WHERE id=1");

    header("Location: admin.php");
    exit();
}

$gym = $conn->query("SELECT * FROM gym_info WHERE id=1")->fetch_assoc();
$res = $conn->query("
    SELECT r.*, u.name, u.email 
    FROM reservations r 
    JOIN users u ON r.user_id = u.id 
    ORDER BY date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | WMSU Gym Reservation</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="header">
        <h1>🏛 Admin Dashboard</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> (Admin)</p>
        <div>
            <a href="create_admin.php" class="btn">➕ Create Account</a>
            <a href="logout.php" class="btn btn-secondary">Logout</a>
        </div>
    </div>

  
    <div class="info-card">
        <h2>🏋️ Gym Information</h2>
        <p><strong>Capacity:</strong> <?php echo htmlspecialchars($gym['capacity']); ?></p>
        <p><strong>Operating Hours:</strong> <?php echo htmlspecialchars($gym['operating_hours']); ?></p>
        <p><strong>Rules:</strong> <?php echo htmlspecialchars($gym['rules']); ?></p>
        <p><strong>Status:</strong> 
            <span class="status <?php echo strtolower($gym['status']); ?>">
                <?php echo htmlspecialchars($gym['status']); ?>
            </span>
        </p>
    </div>

  
    <div class="info-card">
        <h2>📋 Reservation Requests</h2>
        <table>
            <tr>
                <th>User</th>
                <th>Email</th>
                <th>Date</th>
                <th>Start</th>
                <th>End</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php while($row = $res->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['date']); ?></td>
                <td><?php echo htmlspecialchars($row['start_time']); ?></td>
                <td><?php echo htmlspecialchars($row['end_time']); ?></td>
                <td>
                    <span class="status <?php echo strtolower($row['status']); ?>">
                        <?php echo htmlspecialchars($row['status']); ?>
                    </span>
                </td>
                <td>
                    <?php if($row['status'] == 'Pending'): ?>
                        <a href="?action=approve&id=<?php echo $row['id']; ?>" class="btn">Approve</a>
                        <a href="?action=decline&id=<?php echo $row['id']; ?>" class="btn btn-secondary">Decline</a>
                    <?php elseif($row['status'] == 'Approved'): ?>
                        <a href="?action=cancel&id=<?php echo $row['id']; ?>" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="info-card" style="text-align:center;">
        <button class="btn btn-secondary" onclick="window.location.href='dashboard.php'">← Back to Dashboard</button>
    </div>
</body>
</html>
