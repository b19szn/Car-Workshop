<?php
include 'db.php';

$message = "";
$msg_type = "";

$today = date('Y-m-d');
$mechanics_query = "SELECT m.id, m.name, 
    COALESCE((SELECT capacity FROM mechanic_capacity mc WHERE mc.mechanic_id = m.id AND mc.capacity_date = '$today'), m.max_appointments) as max_appointments,
    (SELECT COUNT(*) FROM appointments a WHERE a.mechanic_id = m.id AND a.appointment_date = '$today') as today_count
    FROM mechanics m";
$mechanics_result = $conn->query($mechanics_query);
$mechanics = [];
while ($row = $mechanics_result->fetch_assoc()) {
    $mechanics[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['client_name']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $car_license = trim($_POST['car_license']);
    $car_engine = trim($_POST['car_engine_no']);
    $app_date = $_POST['appointment_date'];
    $mechanic_id = intval($_POST['mechanic_id']);

    if (empty($name) || empty($address) || empty($phone) || empty($car_license) || empty($car_engine) || empty($app_date) || $mechanic_id == 0) {
        $message = "All fields are required. Please fill in every field.";
        $msg_type = "error";
    } elseif ($app_date < $today) {
        $message = "Appointment date cannot be in the past.";
        $msg_type = "error";
    } elseif (!preg_match('/^[0-9]+$/', $phone)) {
        $message = "Phone number must contain only numbers.";
        $msg_type = "error";
    } elseif (!preg_match('/^[0-9]+$/', $car_engine)) {
        $message = "Car Engine Number must contain only numbers.";
        $msg_type = "error";
    } else {
        $check_dup = $conn->prepare("SELECT id FROM appointments WHERE (car_license = ? OR car_engine_no = ?) AND appointment_date = ?");
        $check_dup->bind_param("sss", $car_license, $car_engine, $app_date);
        $check_dup->execute();
        $dup_result = $check_dup->get_result();

        if ($dup_result->num_rows > 0) {
            $message = "This car is already booked for an appointment on this date. Please choose a different date.";
            $msg_type = "error";
        } else {
            $check_max = $conn->prepare("SELECT COUNT(*) as cnt FROM appointments WHERE mechanic_id = ? AND appointment_date = ?");
            $check_max->bind_param("is", $mechanic_id, $app_date);
            $check_max->execute();
            $max_result = $check_max->get_result()->fetch_assoc();

            $cap_q = $conn->prepare("SELECT COALESCE((SELECT capacity FROM mechanic_capacity WHERE mechanic_id = m.id AND capacity_date = ?), m.max_appointments) as max_cap 
                                   FROM mechanics m WHERE m.id = ?");
            $cap_q->bind_param("si", $app_date, $mechanic_id);
            $cap_q->execute();
            $mech_max = $cap_q->get_result()->fetch_assoc()['max_cap'];

            if ($max_result['cnt'] >= $mech_max) {
                $message = "This mechanic is fully booked on the selected date. Please choose another mechanic or date.";
                $msg_type = "error";
            } else {
                $stmt = $conn->prepare("INSERT INTO appointments (client_name, address, phone, car_license, car_engine_no, appointment_date, mechanic_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssi", $name, $address, $phone, $car_license, $car_engine, $app_date, $mechanic_id);

                if ($stmt->execute()) {
                    $message = "Appointment booked successfully!";
                    $msg_type = "success";
                } else {
                    $message = "Error booking appointment. Please try again.";
                    $msg_type = "error";
                }
            }
        }
    }

    $mechanics = [];
    $mq = $conn->prepare("SELECT m.id, m.name, 
        COALESCE((SELECT capacity FROM mechanic_capacity mc WHERE mc.mechanic_id = m.id AND mc.capacity_date = ?), m.max_appointments) as max_appointments,
        (SELECT COUNT(*) FROM appointments a WHERE a.mechanic_id = m.id AND a.appointment_date = ?) as today_count
        FROM mechanics m");
    $mq->bind_param("ss", $app_date, $app_date);
    $mq->execute();
    $mr = $mq->get_result();
    while ($row = $mr->fetch_assoc()) {
        $mechanics[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Workshop - Book Appointment</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="navbar">
        <a href="index.php" class="text-logo">🔧 <span>Car</span>Workshop</a>
    </div>
    <div class="container">
        <div class="page-header">
            <p>Book your appointment with our expert mechanics</p>
        </div>

        <div class="card">
            <h2>Book an Appointment</h2>

            <?php if (!empty($message)): ?>
                <div class="message <?php echo $msg_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php" onsubmit="return validateForm()">
                <div class="form-row">
                    <div class="form-group">
                        <label for="client_name">Name</label>
                        <input type="text" id="client_name" name="client_name" placeholder="Enter your full name" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" placeholder="Numbers only" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Address</label>
                    <input type="text" id="address" name="address" placeholder="Enter your address" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="car_license">Car License Number</label>
                        <input type="text" id="car_license" name="car_license" placeholder="Enter car license number" required>
                    </div>

                    <div class="form-group">
                        <label for="car_engine_no">Car Engine Number</label>
                        <input type="text" id="car_engine_no" name="car_engine_no" placeholder="Numbers only" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="appointment_date">Appointment Date</label>
                        <input type="date" id="appointment_date" name="appointment_date" required>
                    </div>

                    <div class="form-group">
                        <label for="mechanic_id">Select Mechanic</label>
                        <select id="mechanic_id" name="mechanic_id" required>
                            <option value="">-- Select a Mechanic --</option>
                            <?php foreach ($mechanics as $mech): ?>
                                <?php 
                                    $booked = $mech['today_count'];
                                    $capacity = $mech['max_appointments'];
                                    $free = $capacity - $booked;
                                ?>
                                <option value="<?php echo $mech['id']; ?>" <?php echo ($free <= 0) ? 'disabled' : ''; ?>>
                                    <?php echo $mech['name']; ?> (<?php echo $booked; ?>/<?php echo $capacity; ?> . <?php echo $free; ?> is free)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn">📅 Book Appointment</button>
            </form>
        </div>

        <div class="help-section">
            <h3>Help</h3>
            <ul>
                <li>Fill in all the fields to book an appointment.</li>
                <li>Phone and Car Engine Number must contain only numbers.</li>
                <li>Select a mechanic who has available slots on your chosen date.</li>
                <li>Each mechanic can handle a maximum of 4 appointments per day.</li>
                <li>You cannot book more than one appointment on the same date.</li>
            </ul>
        </div>
    </div>

    <script>
    document.getElementById('appointment_date').min = new Date().toISOString().split('T')[0];

    function validateForm() {
        var name = document.getElementById('client_name').value.trim();
        var address = document.getElementById('address').value.trim();
        var phone = document.getElementById('phone').value.trim();
        var license = document.getElementById('car_license').value.trim();
        var engine = document.getElementById('car_engine_no').value.trim();
        var date = document.getElementById('appointment_date').value;
        var mechanic = document.getElementById('mechanic_id').value;

        if (name === '' || address === '' || phone === '' || license === '' || engine === '' || date === '' || mechanic === '') {
            alert('Please fill in all fields.');
            return false;
        }

        if (!/^[0-9]+$/.test(phone)) {
            alert('Phone number must contain only numbers.');
            return false;
        }

        if (!/^[0-9]+$/.test(engine)) {
            alert('Car Engine Number must contain only numbers.');
            return false;
        }

        return true;
    }

    document.getElementById('appointment_date').addEventListener('change', function() {
        var date = this.value;
        if (date) {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'get_mechanics.php?date=' + date, true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    var mechanics = JSON.parse(xhr.responseText);
                    var select = document.getElementById('mechanic_id');
                    select.innerHTML = '<option value="">-- Select a Mechanic --</option>';
                    mechanics.forEach(function(mech) {
                        var booked = parseInt(mech.count);
                        var capacity = parseInt(mech.max_appointments);
                        var free = capacity - booked;
                        
                        var option = document.createElement('option');
                        option.value = mech.id;
                        option.textContent = mech.name + ' (' + booked + '/' + capacity + ' . ' + free + ' is free)';
                        if (free <= 0) {
                            option.disabled = true;
                            option.style.color = '#999';
                        }
                        select.appendChild(option);
                    });
                }
            };
            xhr.send();
        }
    });
    </script>
</body>
</html>
