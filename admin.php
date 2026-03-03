<?php
session_start();
include 'db.php';

$admin_user = "admin";
$admin_pass = "admin123";

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

$login_error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    if ($_POST['username'] === $admin_user && $_POST['password'] === $admin_pass) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $login_error = "Invalid username or password.";
    }
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <a href="admin.php" class="text-logo">🛡️ <span>Admin</span>Panel</a>
    </div>
    <div class="container">
        <div class="page-header">
            <p>Enter your credentials to access the admin panel</p>
        </div>

        <div class="card" style="max-width:450px; margin:0 auto;">
            <h2>Login</h2>

            <?php if (!empty($login_error)): ?>
                <div class="message error"><?php echo $login_error; ?></div>
            <?php endif; ?>

            <form method="POST" action="admin.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter password" required>
                </div>
                <button type="submit" name="login" class="btn">🔓 Login</button>
            </form>
        </div>
    </div>
</body>
</html>
<?php
    exit;
}

$message = "";
$msg_type = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_id'])) {
    $edit_id = intval($_POST['edit_id']);
    $new_date = $_POST['new_date'];
    $new_mechanic = intval($_POST['new_mechanic']);

    $max_q = $conn->prepare("SELECT max_appointments FROM mechanics WHERE id = ?");
    $max_q->bind_param("i", $new_mechanic);
    $max_q->execute();
    $max_cap = $max_q->get_result()->fetch_assoc()['max_appointments'];

    $check = $conn->prepare("SELECT COUNT(*) as cnt FROM appointments WHERE mechanic_id = ? AND appointment_date = ? AND id != ?");
    $check->bind_param("isi", $new_mechanic, $new_date, $edit_id);
    $check->execute();
    $check_result = $check->get_result()->fetch_assoc();

    if ($check_result['cnt'] >= $max_cap) {
        $message = "The selected mechanic is fully booked on this date. Please choose another mechanic or date.";
        $msg_type = "error";
    } else {
        $stmt = $conn->prepare("UPDATE appointments SET appointment_date = ?, mechanic_id = ? WHERE id = ?");
        $stmt->bind_param("sii", $new_date, $new_mechanic, $edit_id);
        if ($stmt->execute()) {
            $message = "Appointment updated successfully.";
            $msg_type = "success";
        } else {
            $message = "Error updating appointment.";
            $msg_type = "error";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_capacity'])) {
    $mech_id = intval($_POST['mech_id']);
    $new_max = intval($_POST['max_appointments']);
    $target_date = $_POST['capacity_date'] ?? date('Y-m-d');
    
    if ($new_max < 1) $new_max = 1;
    if ($new_max > 20) $new_max = 20;

    $stmt = $conn->prepare("INSERT INTO mechanic_capacity (mechanic_id, capacity_date, capacity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE capacity = ?");
    $stmt->bind_param("isii", $mech_id, $target_date, $new_max, $new_max);
    
    if ($stmt->execute()) {
        $message = "Mechanic capacity updated for $target_date.";
        $msg_type = "success";
    } else {
        $message = "Error updating capacity.";
        $msg_type = "error";
    }
}

$appointments = $conn->query("SELECT a.*, m.name as mechanic_name FROM appointments a JOIN mechanics m ON a.mechanic_id = m.id ORDER BY a.appointment_date DESC");

$target_date = $_GET['cap_date'] ?? date('Y-m-d');

$all_mechanics = $conn->prepare("SELECT m.*, COALESCE(mc.capacity, m.max_appointments) as current_capacity,
    (SELECT COUNT(*) FROM appointments a WHERE a.mechanic_id = m.id AND a.appointment_date = ?) as booked_count
    FROM mechanics m 
    LEFT JOIN mechanic_capacity mc ON m.id = mc.mechanic_id AND mc.capacity_date = ?");
$all_mechanics->bind_param("ss", $target_date, $target_date);
$all_mechanics->execute();
$mech_result = $all_mechanics->get_result();
$mech_list = [];
while ($m = $mech_result->fetch_assoc()) {
    $mech_list[] = $m;
}

$editing = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $eq = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
    $eq->bind_param("i", $eid);
    $eq->execute();
    $editing = $eq->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Appointment List</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <a href="admin.php" class="text-logo">🛡️ <span>Admin</span>Panel</a>
        <a href="admin.php?logout=1" class="logout-link">Logout</a>
    </div>
    <div class="container">
        <div class="page-header">
            <p>Manage all client appointments</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message <?php echo $msg_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($editing): ?>
        <div class="edit-form card">
            <h2>Edit Appointment #<?php echo $editing['id']; ?></h2>
            <form method="POST" action="admin.php">
                <input type="hidden" name="edit_id" value="<?php echo $editing['id']; ?>">
                <div class="form-group">
                    <label>Client Name</label>
                    <input type="text" value="<?php echo htmlspecialchars($editing['client_name']); ?>" disabled>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="new_date">Appointment Date</label>
                        <input type="date" id="new_date" name="new_date" value="<?php echo $editing['appointment_date']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="new_mechanic">Assign Mechanic</label>
                        <select id="new_mechanic" name="new_mechanic" required>
                            <?php foreach ($mech_list as $mech): ?>
                                <option value="<?php echo $mech['id']; ?>" <?php echo ($mech['id'] == $editing['mechanic_id']) ? 'selected' : ''; ?>>
                                    <?php echo $mech['name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="edit-actions">
                    <button type="submit" class="btn">✏️ Update Appointment</button>
                    <a href="admin.php">Cancel</a>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="card" style="margin-top:20px;">
            <h2>Appointment List</h2>
            <?php if ($appointments->num_rows > 0): ?>
            <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Client Name</th>
                        <th>Phone</th>
                        <th>Car Registration Number</th>
                        <th>Appointment Date</th>
                        <th>Mechanic Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($row = $appointments->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $i++; ?></td>
                        <td><?php echo htmlspecialchars($row['client_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['car_license']); ?></td>
                        <td><?php echo $row['appointment_date']; ?></td>
                        <td><?php echo htmlspecialchars($row['mechanic_name']); ?></td>
                        <td><a href="admin.php?edit=<?php echo $row['id']; ?>">Edit</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            </div>
            <?php else: ?>
                <p class="no-data">No appointments found.</p>
            <?php endif; ?>
        </div>

        <div class="card" style="margin-top:20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin:0;">Mechanic Settings</h2>
                <form method="GET" action="admin.php" id="dateFilterForm" style="display: flex; align-items: center; gap: 10px;">
                    <label for="cap_date">Filter by Date:</label>
                    <input type="date" id="cap_date" name="cap_date" value="<?php echo $target_date; ?>" onchange="document.getElementById('dateFilterForm').submit()" style="padding: 5px; border-radius: 4px; border: 1px solid #ddd;">
                </form>
            </div>
            <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Mechanic Name</th>
                        <th>Max Appointments / Day (<?php echo $target_date; ?>)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mech_list as $idx => $mech): ?>
                    <tr>
                        <form method="POST" action="admin.php?cap_date=<?php echo $target_date; ?>">
                        <input type="hidden" name="update_capacity" value="1">
                        <input type="hidden" name="mech_id" value="<?php echo $mech['id']; ?>">
                        <input type="hidden" name="capacity_date" value="<?php echo $target_date; ?>">
                        <td><?php echo $idx + 1; ?></td>
                        <td>
                            <?php 
                                $booked = $mech['booked_count'];
                                $capacity = $mech['current_capacity'];
                                $free = $capacity - $booked;
                                echo htmlspecialchars($mech['name']); 
                            ?>
                            <br>
                            <small style="color: #888;">(<?php echo "$booked/$capacity . $free is free"; ?>)</small>
                        </td>
                        <td>
                            <input type="number" name="max_appointments" value="<?php echo $mech['current_capacity']; ?>" min="1" max="20" style="width:80px;">
                        </td>
                        <td><button type="submit" class="btn" style="padding:6px 14px; font-size:13px;">Save</button></td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>

        <div class="help-section">
            <h3>Admin Help</h3>
            <ul>
                <li>Click "Edit" to change the appointment date or assigned mechanic.</li>
                <li>Use "Mechanic Settings" to set how many appointments each mechanic can handle per day.</li>
                <li>The system will prevent assigning a fully booked mechanic.</li>
            </ul>
        </div>
    </div>
</body>
</html>

