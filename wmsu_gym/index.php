<?php
session_start();
include 'db_connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
// http://localhost/wmsu_gym/index.php

$gym_info = $conn->query("SELECT * FROM gym_info WHERE id=1")->fetch_assoc();


$today = date('Y-m-d');
$upcoming = $conn->query("
    SELECT date, start_time, end_time 
    FROM reservations 
    WHERE status='Approved' AND date >= '$today'
    ORDER BY date ASC, start_time ASC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WMSU Gym Reservation System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="site fade-in">
    <header class="header card center">
        <h1>WMSU Gym Reservation System</h1>
        <p class="subtle">Western Mindanao State University</p>
    </header>

    <main class="container flex-col gap-4">
        <section class="card">
            <h2> Gym Information</h2>
            <p><strong>Capacity:</strong> <?= htmlspecialchars($gym_info['capacity']); ?> people</p>
            <p><strong>Operating Hours:</strong> <?= htmlspecialchars($gym_info['operating_hours']); ?></p>
            <p><strong>Current Status:</strong> 
                <span class="status <?= strtolower($gym_info['status']); ?>">
                    <?= htmlspecialchars($gym_info['status']); ?>
                </span>
            </p>
            <p><strong>Rules & Guidelines:</strong></p>
            <p><?= nl2br(htmlspecialchars($gym_info['rules'])); ?></p>
        </section>

        <section class="card">
            <h2> Upcoming Reservations</h2>
            <?php if ($upcoming->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($res = $upcoming->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('M d, Y', strtotime($res['date'])); ?></td>
                            <td><?= date('h:i A', strtotime($res['start_time'])); ?></td>
                            <td><?= date('h:i A', strtotime($res['end_time'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p> No upcoming reservations. The gym is available for booking!</p>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2> System Features</h2>
            <ul class="features">
                <li>🏛️ View real-time gym availability and information</li>
                <li>📆 Book the entire gym for specific dates and times</li>
                <li>🔄 Cancel or reschedule your reservations</li>
                <li>📊 Track your usage history</li>
                <li>✅ Admin approval system for all reservations</li>
                <li>👥 Real-time occupancy monitoring</li>
                <li>🚫 Automatic conflict prevention</li>
            </ul>
        </section>

        <section class="card center">
            <h2>Get Started</h2>
            <p>Login to make a reservation or view your booking history.</p>
            <a href="login.php" class="btn">Login</a>
            <p class="meta" style="margin-top: 20px;">
                Don’t have an account? Contact an administrator to create one for you.
            </p>
        </section>
    </main>

    <footer class="footer">
        <p>© <?= date('Y'); ?> WMSU Gym Reservation System</p>
    </footer>
</body>
</html>


