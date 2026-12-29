<?php
/*
 * services.php - Shows ALL available services as cards.
 * Anyone can view this page. Clicking "Book Now" goes to the booking form
 * (which asks guests to login first).
 */
require_once 'includes/config.php';

$services = $conn->query("SELECT * FROM services ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Services';
require_once 'includes/header.php';
?>

<div class="container">
    <div class="section-title">
        <h2>Available Services</h2>
        <p>Choose the service you need and book an appointment</p>
    </div>

    <?php show_flash(); ?>

    <?php if (empty($services)): ?>
        <div class="empty-state"><h3>No services available</h3><p>The admin has not added any services yet.</p></div>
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
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
