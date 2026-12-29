<?php
/*
 * book.php - Appointment booking form (logged-in users only)
 * The user selects a service, date and time, and enters name, email and reason.
 * Before saving, PHP checks that nobody else already booked the SAME service
 * at the SAME date and time (double-booking prevention).
 */
require_once 'includes/config.php';
require_login();

$userId = $_SESSION['user_id'];

// All services for the dropdown
$services = $conn->query("SELECT id, name, duration, price FROM services ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Pre-fill name and email from the user's account
$stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$errors    = [];
$serviceId = (int)($_GET['service_id'] ?? 0);   // service chosen from a service card
$date      = '';
$time      = '';
$name      = $user['name'];
$email     = $user['email'];
$reason    = '';
$today     = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $serviceId = (int)($_POST['service_id'] ?? 0);
    $date      = $_POST['appointment_date'] ?? '';
    $time      = $_POST['appointment_time'] ?? '';
    $name      = trim($_POST['name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $reason    = trim($_POST['reason'] ?? '');

    // ---- Validation ----
    // 1. Service must exist
    $stmt = $conn->prepare("SELECT id FROM services WHERE id = ?");
    $stmt->bind_param('i', $serviceId);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $errors[] = 'Please select a valid service.';
    }
    $stmt->close();

    // 2. Date must be a real date, today or later
    $dateObj = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
        $errors[] = 'Please select a valid date.';
    } elseif ($date < $today) {
        $errors[] = 'You cannot book an appointment in the past.';
    }

    // 3. Time must be one of our time slots (and not already passed if booking for today)
    if (!in_array($time, time_slots(), true)) {
        $errors[] = 'Please select a valid time slot.';
    } elseif ($date === $today && $time <= date('H:i')) {
        $errors[] = 'This time has already passed today. Please choose a later time.';
    }

    // 4. Name, email, reason
    if (strlen($name) < 3) {
        $errors[] = 'Name must be at least 3 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($reason) < 10) {
        $errors[] = 'Please describe the reason in at least 10 characters.';
    }

    // ---- Double-booking check ----
    // Is there already a pending/approved appointment for this service, date and time?
    // (Rejected or cancelled appointments free the slot again.)
    if (empty($errors)) {
        $stmt = $conn->prepare(
            "SELECT id FROM appointments
             WHERE service_id = ? AND appointment_date = ? AND appointment_time = ?
             AND status IN ('pending', 'approved')"
        );
        $stmt->bind_param('iss', $serviceId, $date, $time);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Sorry, this time slot is already booked for this service. Please choose another date or time.';
        }
        $stmt->close();
    }

    // ---- Save the appointment ----
    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO appointments (user_id, service_id, name, email, appointment_date, appointment_time, reason)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('iisssss', $userId, $serviceId, $name, $email, $date, $time, $reason);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Your appointment has been booked! Status: Pending (waiting for admin approval).');
        redirect('my_appointments.php');
    }
}

$pageTitle = 'Book Appointment';
require_once 'includes/header.php';
?>

<div class="container">
    <div class="form-card wide">
        <h1>Book an Appointment</h1>
        <p class="subtitle">Fill in the form below. The admin will approve your request.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error"><ul>
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>

        <?php if (empty($services)): ?>
            <div class="empty-state"><h3>No services available</h3><p>Please try again later.</p></div>
        <?php else: ?>
        <form method="POST" action="book.php" class="validate-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="service_id">Select Service</label>
                <select id="service_id" name="service_id" required>
                    <option value="">-- Choose a service --</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= $serviceId === (int)$s['id'] ? 'selected' : '' ?>>
                            <?= e($s['name']) ?> (<?= (int)$s['duration'] ?> min - Rs. <?= number_format($s['price']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="appointment_date">Appointment Date</label>
                    <input type="date" id="appointment_date" name="appointment_date" min="<?= $today ?>" value="<?= e($date) ?>" required>
                </div>
                <div class="form-group">
                    <label for="appointment_time">Appointment Time</label>
                    <select id="appointment_time" name="appointment_time" required>
                        <option value="">-- Choose a time --</option>
                        <?php foreach (time_slots() as $slot): ?>
                            <option value="<?= $slot ?>" <?= $time === $slot ? 'selected' : '' ?>><?= format_time($slot) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="name">Your Name</label>
                    <input type="text" id="name" name="name" value="<?= e($name) ?>" required data-minlength="3">
                </div>
                <div class="form-group">
                    <label for="email">Your Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="reason">Reason for Appointment</label>
                <textarea id="reason" name="reason" placeholder="Briefly describe why you need this appointment..." required data-minlength="10"><?= e($reason) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Confirm Booking</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
