<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: index.php");
include "db.php";

$user_id = $_SESSION['user_id'];

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $notif_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: home.php"); // refresh page after deletion
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>User Home</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="main-header">
    <div class="logo">
        <img src="5834.png" alt="Logo">
        <h1>Lily's Loungehub 🎬</h1>
    </div>
    <nav>
        <a href="now_showing.php">Now Showing</a>
        <a href="reservations.php">My Reservations</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">
  <!-- 🔔 Notifications section -->
  <section class="card">
    <h2>My Notifications</h2>
    <?php
    $res = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC");

    if ($res && $res->num_rows > 0) {
        while ($n = $res->fetch_assoc()) {
            $readClass = $n['is_read'] ? "read" : "unread";
            echo "<div class='notification $readClass'>";
            echo $n['message'];
            echo " <small>(" . $n['created_at'] . ")</small>";
            // Add delete link
            echo " <a href='?delete=".$n['id']."' class='btn' style='padding:3px 6px; font-size:12px; float:right;'>Delete</a>";
            echo "</div>";
        }
        // mark notifications as read after showing
        $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");
    } else {
        echo "<p>No notifications right now.</p>";
    }
    ?>
  </section>

</main>
</body>
</html>
