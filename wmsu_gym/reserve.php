<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle reservation form
if (isset($_POST['reserve'])) {
    $date = $_POST['date'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];

    $check = $conn->query("SELECT * FROM reservations WHERE date='$date' 
        AND ('$start' BETWEEN start_time AND end_time OR '$end' BETWEEN start_time AND end_time)
        AND status IN ('Pending', 'Approved')");
    
    if ($check->num_rows > 0) {
        $error = "⚠ This time slot is already booked!";
    } else {
        $conn->query("INSERT INTO reservations (user_id, date, start_time, end_time) 
                      VALUES ('$user_id', '$date', '$start', '$end')");
        $message = "✅ Reservation submitted successfully!";
    }
}

// Cancel reservation
if (isset($_GET['cancel'])) {
    $id = $_GET['cancel'];
    $conn->query("UPDATE reservations SET status='Cancelled' WHERE id=$id AND user_id=$user_id");
    $message = "Reservation cancelled.";
}

// Reschedule reservation
if (isset($_POST['reschedule'])) {
    $id = $_POST['id'];
    $new_date = $_POST['new_date'];
    $new_start = $_POST['new_start'];
    $new_end = $_POST['new_end'];
    $conn->query("UPDATE reservations SET date='$new_date', start_time='$new_start', end_time='$new_end', status='Pending' WHERE id=$id AND user_id=$user_id");
    $message = "Reservation rescheduled successfully!";
}

$reservations = $conn->query("SELECT * FROM reservations WHERE user_id=$user_id ORDER BY date DESC");
$gym = $conn->query("SELECT * FROM gym_info WHERE id=1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reserve Gym | WMSU Gym Reservation</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="header">
        <h1>🏀 Reserve the WMSU Gym</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?> | 
           <a href="logout.php" style="color:#f7b500; text-decoration:underline;">Logout</a></p>
    </div>

    <div class="info-card">
        <h2>🏛 Gym Information</h2>
        <p><strong>Status:</strong> 
            <span class="status <?php echo strtolower($gym['status']); ?>">
                <?php echo htmlspecialchars($gym['status']); ?>
            </span>
        </p>
        <p><strong>Operating Hours:</strong> <?php echo htmlspecialchars($gym['operating_hours']); ?></p>
    </div>

    <div class="info-card">
        <h2>🗓 Make a Reservation</h2>

        <?php if(isset($error)) echo "<p style='color:#e74c3c; font-weight:600;'>$error</p>"; ?>
        <?php if(isset($message)) echo "<p style='color:#27ae60; font-weight:600;'>$message</p>"; ?>

        <form method="POST" class="login-form">
            <label>Date:</label><br>
            <input type="date" name="date" required><br><br>

            <label>Start Time:</label><br>
            <input type="time" name="start_time" required><br><br>

            <label>End Time:</label><br>
            <input type="time" name="end_time" required><br><br>

            <button type="submit" name="reserve" class="btn">Reserve</button>
        </form>
    </div>

    <div class="info-card">
        <h2>📋 Your Reservations</h2>
        <?php if ($reservations->num_rows == 0): ?>
            <p>No reservations yet.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Date</th><th>Start</th><th>End</th><th>Status</th><th>Action</th>
                </tr>
                <?php while($r = $reservations->fetch_assoc()): ?>
                <tr>
                    <td><?php echo date('M d, Y', strtotime($r['date'])); ?></td>
                    <td><?php echo date('h:i A', strtotime($r['start_time'])); ?></td>
                    <td><?php echo date('h:i A', strtotime($r['end_time'])); ?></td>
                    <td>
                        <span class="status <?php echo strtolower($r['status']); ?>">
                            <?php echo htmlspecialchars($r['status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if(in_array($r['status'], ['Pending','Approved'])): ?>
                            <a href="?cancel=<?php echo $r['id']; ?>" class="btn btn-secondary">Cancel</a>
                            <form method="POST" style="display:inline-block; margin-left:5px;">
                                <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                <input type="date" name="new_date" required style="width:130px;">
                                <input type="time" name="new_start" required style="width:110px;">
                                <input type="time" name="new_end" required style="width:110px;">
                                <button type="submit" name="reschedule" class="btn btn-secondary">Reschedule</button>
                            </form>
                        <?php else: ?>
                            <?php echo htmlspecialchars($r['status']); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="info-card" style="text-align:center;">
        <button class="btn btn-secondary" onclick="window.location.href='dashboard.php'">← Back to Dashboard</button>
    </div>
</body>
</html>
