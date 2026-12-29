<?php
/*
 * index.php - Homepage
 * Shows a welcome banner, "how it works" steps and a few services.
 */
require_once 'includes/config.php';

// Get the 3 newest services to show on the homepage
$services = $conn->query("SELECT * FROM services ORDER BY id DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Home';
require_once 'includes/header.php';
?>

<section class="hero">
    <div class="container">
        <h1>Book your appointments online, quickly and easily.</h1>
        <p>No more waiting in lines or making phone calls. Choose a service, pick a date and time,
           and we will confirm your appointment.</p>
        <div class="hero-buttons">
            <?php if (is_logged_in()): ?>
                <a href="book.php" class="btn btn-light">Book an Appointment</a>
                <a href="my_appointments.php" class="btn btn-outline">My Appointments</a>
            <?php else: ?>
                <a href="register.php" class="btn btn-light">Get Started</a>
                <a href="services.php" class="btn btn-outline">View Services</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h2>How It Works</h2>
            <p>Book an appointment in three simple steps</p>
        </div>
        <div class="steps">
            <div class="step">
                <div class="step-number">1</div>
                <h3>Create Account</h3>
                <p>Register with your name and email in less than a minute.</p>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <h3>Choose Service</h3>
                <p>Select a service and pick a date and time that suits you.</p>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <h3>Get Confirmation</h3>
                <p>The admin reviews your request and approves your appointment.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-title">
            <h2>Our Services</h2>
            <p>Some of the services you can book with us</p>
        </div>

        <?php if (empty($services)): ?>
            <div class="empty-state"><h3>No services yet</h3><p>Please check back later.</p></div>
        <?php else: ?>
            <div class="card-grid">
                <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <div class="service-icon"><?= e(strtoupper(substr($service['name'], 0, 1))) ?></div>
                        <h3><?= e($service['name']) ?></h3>
                        <p><?= e($service['description']) ?></p>
                        <div class="service-meta">
                            <span>&#9201; <?= (int)$service['duration'] ?> minutes</span>
                            <strong>Rs. <?= number_format($service['price']) ?></strong>
                        </div>
                        <a href="book.php?service_id=<?= (int)$service['id'] ?>" class="btn btn-primary btn-block">Book Now</a>
                    </div>
                <?php endforeach; ?>
            </div>
            <p style="text-align:center;margin-top:28px">
                <a href="services.php" class="btn btn-outline">View All Services</a>
            </p>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
