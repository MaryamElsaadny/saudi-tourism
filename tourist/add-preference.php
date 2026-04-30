<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = 'Add Preference';
$touristID = getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) redirect(baseUrl() . '/tourist/add-preference.php');

    $stmt = $pdo->prepare("INSERT INTO preferences (touristID, PrefCategory, PrefCity, PrefActivity, PrefBudgetLimit, PrefTransport, PrefFood) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $touristID,
        getPost('category'),
        getPost('city'),
        getPost('activity'),
        getPost('budget'),
        getPost('transport', 'Taxi'),
        getPost('food', 'Local')
    ]);
    setFlash('success', 'Preference added!');
    redirect(baseUrl() . '/tourist/preferences.php');
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1>Add Preference</h1>
</div>

<section class="form-section">
    <div class="form-container">
        <a href="<?php echo $base; ?>/tourist/preferences.php" class="btn btn-outline btn-sm mb-20"><i class="fas fa-arrow-left"></i> Back</a>

        <form method="POST" action="" data-validate>
            <?php echo csrfField(); ?>

            <div class="form-group">
                <label><i class="fas fa-tag"></i> Preferred Category</label>
                <select name="category" class="form-control">
                    <option value="">Select Category</option>
                    <option value="Religious">Religious</option>
                    <option value="Cultural & Heritage">Cultural & Heritage</option>
                    <option value="Nature & Desert">Nature & Desert</option>
                    <option value="Adventure & Outdoor">Adventure & Outdoor</option>
                    <option value="Entertainment & Leisure">Entertainment & Leisure</option>
                </select>
            </div>

            <div class="form-group">
                <label><i class="fas fa-city"></i> Preferred City</label>
                <select name="city" class="form-control">
                    <option value="">Select City</option>
                    <option value="Riyadh">Riyadh</option>
                    <option value="Jeddah">Jeddah</option>
                    <option value="Makkah">Makkah</option>
                    <option value="Madinah">Madinah</option>
                    <option value="Al-Ula">Al-Ula</option>
                    <option value="Abha">Abha</option>
                    <option value="Tabuk">Tabuk</option>
                </select>
            </div>

            <div class="form-group">
                <label><i class="fas fa-running"></i> Preferred Activity</label>
                <select name="activity" class="form-control">
                    <option value="">Select Activity</option>
                    <option value="Sightseeing">Sightseeing</option>
                    <option value="Hiking">Hiking</option>
                    <option value="Shopping">Shopping</option>
                    <option value="Photography">Photography</option>
                    <option value="Camping">Camping</option>
                    <option value="Diving">Diving</option>
                </select>
            </div>

            <div class="form-group">
                <label><i class="fas fa-money-bill"></i> Budget Limit</label>
                <select name="budget" class="form-control">
                    <option value="500 - 1000 SR">500 - 1,000 SR</option>
                    <option value="1000 - 2000 SR">1,000 - 2,000 SR</option>
                    <option value="2000 - 5000 SR" selected>2,000 - 5,000 SR</option>
                    <option value="5000 - 10000 SR">5,000 - 10,000 SR</option>
                    <option value="10000+ SR">10,000+ SR</option>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-car"></i> Transportation</label>
                    <select name="transport" class="form-control">
                        <option value="Taxi">Taxi</option>
                        <option value="Bus">Bus</option>
                        <option value="Train">Train</option>
                        <option value="Rental Car">Rental Car</option>
                        <option value="Private Driver">Private Driver</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-utensils"></i> Food Preference</label>
                    <select name="food" class="form-control">
                        <option value="Local">Local</option>
                        <option value="International">International</option>
                        <option value="Fast Food">Fast Food</option>
                        <option value="Vegetarian">Vegetarian</option>
                        <option value="Halal Only">Halal Only</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Save Preference</button>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
