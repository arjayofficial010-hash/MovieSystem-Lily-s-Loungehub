<?php
// index.php
session_start();
include "db.php";

$signup_error = '';
$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['signup'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        if ($username === '' || $password === '') {
            $signup_error = "Please fill username and password.";
        } else {
            // check exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $signup_error = "Username already taken.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
                $ins->bind_param("ss", $username, $hash);
                if ($ins->execute()) {
                    // success
                    echo "<script>alert('Signup successful – please login.');</script>";
                } else {
                    $signup_error = "Signup failed. Try again.";
                }
                $ins->close();
            }
            $stmt->close();
        }
    }

    if (isset($_POST['login'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = (int)$row['id'];
                if ($_SESSION['user_id'] === 1) {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: home.php");
                }
                exit;
            } else {
                $login_error = "Wrong password.";
            }
        } else {
            $login_error = "User not found.";
        }
        $stmt->close();
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Movie Ticketing — Login / Signup</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="card">
    <h2>Login</h2>
    <?php if ($login_error) echo "<p class='error'>$login_error</p>"; ?>
    <form method="post">
      <input name="username" placeholder="Username" required>
      <input name="password" type="password" placeholder="Password" required>
      <button name="login" type="submit">Login</button>
    </form>
  </div>

  <div class="card">
    <h2>Signup</h2>
    <?php if ($signup_error) echo "<p class='error'>$signup_error</p>"; ?>
    <form method="post">
      <input name="username" placeholder="Username" required>
      <input name="password" type="password" placeholder="Password" required>
      <button name="signup" type="submit">Signup</button>
    </form>
  </div>
</div>
</body>
</html>
