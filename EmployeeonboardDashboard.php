<?php
declare(strict_types=1);

// Security: session guard + security helpers must be included before any output.
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

// Handle form submission (CSRF-protected).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submitForm'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }

    $fullName = $_POST['fullName'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $position = $_POST['position'] ?? '';
    $startDate = $_POST['startDate'] ?? '';
    $address = $_POST['address'] ?? '';

    $sql = "INSERT INTO employees (full_name, email, phone, position, start_date, address)
            VALUES (?, ?, ?, ?, ?, ?)";
    hrms_query($conn, $sql, [$fullName, $email, $phone, $position, $startDate, $address]);

    echo "<div class='alert alert-success'>Onboarding form submitted successfully!</div>";
}

// Determine which view to display.
$view = $_GET['view'] ?? 'form';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Onboarding</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h2>Employee Onboarding</h2>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= $view === 'form' ? 'active' : '' ?>" href="?view=form">Onboarding Form</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $view === 'dashboard' ? 'active' : '' ?>" href="?view=dashboard">Dashboard</a>
        </li>
    </ul>

    <?php if ($view === 'form'): ?>
        <form method="POST" action="">
            <?= hrms_csrf_field() ?>
            <input type="hidden" name="submitForm" value="1">
            <div class="mb-3">
                <label for="fullName" class="form-label">Full Name</label>
                <input type="text" class="form-control" id="fullName" name="fullName" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="phone" class="form-label">Phone Number</label>
                <input type="text" class="form-control" id="phone" name="phone" required>
            </div>
            <div class="mb-3">
                <label for="position" class="form-label">Position</label>
                <input type="text" class="form-control" id="position" name="position" required>
            </div>
            <div class="mb-3">
                <label for="startDate" class="form-label">Start Date</label>
                <input type="date" class="form-control" id="startDate" name="startDate" required>
            </div>
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Submit</button>
        </form>
    <?php elseif ($view === 'dashboard'): ?>
        <?php
        $employees = hrms_query_all($conn, "SELECT * FROM employees ORDER BY created_at DESC");
        if ($employees): ?>
        <table class='table table-bordered'>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Position</th>
                    <th>Start Date</th>
                    <th>Address</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($employees as $row): ?>
                <tr>
                    <td><?= hrms_e($row['id']) ?></td>
                    <td><?= hrms_e($row['full_name']) ?></td>
                    <td><?= hrms_e($row['email']) ?></td>
                    <td><?= hrms_e($row['phone']) ?></td>
                    <td><?= hrms_e($row['position']) ?></td>
                    <td><?= hrms_e($row['start_date']) ?></td>
                    <td><?= hrms_e($row['address']) ?></td>
                    <td><?= hrms_e($row['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class='alert alert-info'>No onboarded employees found.</div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
