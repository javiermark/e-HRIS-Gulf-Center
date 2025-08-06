<?php
session_start();
require_once 'includes/db_connect.php';

$designationQuery = $conn->query("SELECT id, designation_name FROM designation");
$designations = $designationQuery->fetch_all(MYSQLI_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first = $_POST['first_name'];
    $last = $_POST['last_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $designation = $_POST['designation'];
    $hired = $_POST['date_hired'];
    $leaveBalance = 10;

    // Check if email already exists
    $check = $conn->prepare("SELECT id FROM employees WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['error'] = "Email already registered.";
        header("Location: employee_register.php");
        exit();
    }

    // Insert new employee
    $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, email, password, designation_id, leave_balance, hire_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssis", $first, $last, $email, $password, $designation, $leaveBalance, $hired);
    $stmt->execute();

    $_SESSION['success'] = "Registration successful. Please login.";
    header("Location: employee_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Registration</title>
    <link rel="stylesheet" href="css/login.css">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #1b3b86;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            overflow: hidden;
        }

        .branding {
            position: absolute;
            top: 10px;
            text-align: center;
            width: 100%;
            color: white;
            font-size: 20px;
        }

        .branding img {
            width: 60px;
            vertical-align: middle;
            margin-right: 10px;
        }

        .login-container {
            background: #ffffff;
            padding: 30px;
            border-radius: 8px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 0 10px rgba(0,0,0,0.15);
            max-height: 90vh;
            overflow-y: auto;
        }

        .row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }

        .col {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        input, select {
            padding: 10px;
            font-size: 14px;
        }

        label {
            margin-bottom: 5px;
            font-weight: 500;
        }

        button {
            margin-top: 15px;
            padding: 10px 20px;
            font-size: 16px;
            background-color: #1b3b86;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 4px;
        }

        button:hover {
            background-color: #0f2c64;
        }

        .error {
            color: red;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="branding">
        <img src="images/logo.png" alt="Logo">
        Gulf Center Holding Company
    </div>

    <div class="login-container">
        <h2>Register as Employee</h2>
        <?php if (isset($_SESSION['error'])): ?>
            <p class="error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>
        <form method="post">
            <div class="row">
                <div class="col">
                    <label for="first_name">First Name</label>
                    <input type="text" name="first_name" id="first_name" required>
                </div>
                <div class="col">
                    <label for="last_name">Last Name</label>
                    <input type="text" name="last_name" id="last_name" required>
                </div>
            </div>

            <div class="row">
                 <div class="col">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" required>
                </div>
                <div class="col">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required>
                </div>
            </div>

            <div class="row">
                <div class="col">
                    <label for="date_hired">Date Hired</label>
                    <input type="date" name="date_hired" id="date_hired" required>
                </div>
                <div class="col">
                    <label for="designation">Designation</label>
                    <select name="designation" id="designation" required>
                        <option value="" disabled selected>Select Designation</option>
                        <?php foreach ($designations as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['designation_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit">Register</button>
            <p><a href="employee_login.php">Already have an account? Login</a></p>
        </form>
    </div>
</body>
</html>
