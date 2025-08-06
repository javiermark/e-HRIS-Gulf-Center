<?php
require_once 'includes/auth.php';
require_once 'includes/db_connect.php';
include 'includes/employee_sidebar.php';

$employee_id = $_SESSION['employee_id'] ?? null;

$employee = [
    'first_name' => '',
    'last_name' => '',
];

if ($employee_id) {
    $stmt = $conn->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $employee_data = $result->fetch_assoc();
        $employee['first_name'] = $employee_data['first_name'];
        $employee['last_name'] = $employee_data['last_name'];
    }
    $stmt->close();
}

// PRG pattern
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $employee_id) {
    $message = trim($_POST['message']);

    $stmt = $conn->prepare("SELECT id FROM password_requests WHERE employee_id = ? AND status = 'Pending'");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        header("Location: change_password.php?status=exists");
        exit;
    } else {
        $stmt->close();
        $insert = $conn->prepare("INSERT INTO password_requests (employee_id, message) VALUES (?, ?)");
        $insert->bind_param("is", $employee_id, $message);
        if ($insert->execute()) {
            $insert->close();
            header("Location: change_password.php?status=success");
            exit;
        } else {
            $insert->close();
            header("Location: change_password.php?status=error");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Change Password Request</title>
  <link rel="stylesheet" href="assets/css/dashboard.css">
  <link rel="stylesheet" href="css/dashboard.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    .sidebar {
      background-color: #0f0f99ff;
      color: white;
      min-height: 100vh;
      width: 250px;
      padding: 20px 0;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .sidebar .profile {
      padding: 10px 20px;
      text-align: center;
    }

    .sidebar .profile h3,
    .sidebar .profile p {
      color: white;
    }

    .sidebar ul {
      list-style: none;
      padding-left: 0;
      margin: 0;
    }

    .sidebar ul li {
      padding: 12px 20px;
    }

    .sidebar ul li a {
      text-decoration: none;
      color: white;
      display: block;
    }

    .sidebar ul li a:hover {
      color: #dcdcdc;
    }

    .logout-container {
      padding: 20px;
      text-align: center;
    }

    .logout-btn {
      color: white;
      text-decoration: none;
      font-weight: bold;
    }

    .logout-btn:hover {
      color: #dcdcdc;
    }

    .main {
      margin-left: 250px;
      padding: 20px;
    }

    .card {
      padding: 30px;
      max-width: 600px;
      margin: auto;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
      border-radius: 10px;
      background: white;
    }

    h3 {
      text-align: center;
      margin-bottom: 30px;
    }
  </style>
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar">
    <div>
      <div class="profile text-center">
        <i class="fas fa-user-circle fa-5x" style="color: #fff;"></i>
        <h3 class="mt-2"><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></h3>
        <p class="mt-1">Employee</p>
      </div>

      <ul>
        <li><a href="employee_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li><a href="my_profile.php"><i class="fas fa-user"></i> My Profile</a></li>
        <li><a href="leave_request.php"><i class="fas fa-paper-plane"></i> Leave Request</a></li>
        <li><a href="resignation_request.php"><i class="fas fa-user-times"></i> Resignation Request</a></li>
        <li><a href="change_password.php"><i class="fas fa-key"></i> Change Password</a></li>
      </ul>
    </div>
    <div class="logout-container">
      <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
  </div>

  <!-- Main Content -->
  <div class="main">
    <h3>Request Password Reset</h3>

    <?php if (isset($_GET['status'])): ?>
      <?php
        $msg = '';
        if ($_GET['status'] === 'success') {
          $msg = "Password reset request submitted successfully.";
        } elseif ($_GET['status'] === 'exists') {
          $msg = "You already have a pending password reset request.";
        } elseif ($_GET['status'] === 'error') {
          $msg = "Something went wrong. Please try again.";
        }
      ?>
      <div class="alert alert-info alert-dismissible fade show" role="alert" id="autoCloseAlert">
        <?= htmlspecialchars($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <div class="card">
      <form method="post">
        <div class="mb-3">
          <label for="message" class="form-label">Message (optional)</label>
          <textarea name="message" class="form-control" rows="4" placeholder="You may include a reason or note for the admin..."></textarea>
        </div>
        <button type="submit" class="btn btn-primary w-100">Send Reset Request</button>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Auto-dismiss alert after 2 seconds
    setTimeout(() => {
      const alertEl = document.getElementById('autoCloseAlert');
      if (alertEl) {
        const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
        bsAlert.close();
      }
    }, 2000);
  </script>

</body>
</html>
