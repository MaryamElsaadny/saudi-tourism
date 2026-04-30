<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = t('nav_home');
$pageDesc = 'Discover Saudi Arabia with Smart Tourism KSA - Personalized trip plans and expert tour guides';

// Fetch some places
$placesStmt = $pdo->query("SELECT * FROM place ORDER BY placeID DESC LIMIT 6");
$places = $placesStmt->fetchAll();

// Fetch upcoming events
$eventsStmt = $pdo->query("SELECT * FROM event ORDER BY startDate ASC LIMIT 3");
$events = $eventsStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-slider">
        <div class="hero-slide active" style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
            <div class="hero-overlay">
                <div class="hero-content">
                    <h1><?php echo t('home_hero1_title'); ?></h1>
                    <p><?php echo t('home_hero1_sub'); ?></p>
                    <a href="<?php echo $base; ?>/places.php" class="btn btn-primary"><?php echo t('home_hero1_btn'); ?></a>
                </div>
            </div>
        </div>
        <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
            <div class="hero-overlay">
                <div class="hero-content">
                    <h1><?php echo t('home_hero2_title'); ?></h1>
                    <p><?php echo t('home_hero2_sub'); ?></p>
                    <a href="<?php echo $base; ?>/auth/signup.php" class="btn btn-primary"><?php echo t('home_hero2_btn'); ?></a>
                </div>
            </div>
        </div>
        <div class="hero-slide" style="background-image: url('https://images.unsplash.com/photo-1609599006353-e629aaabfeae?w=1200');">
            <div class="hero-overlay">
                <div class="hero-content">
                    <h1><?php echo t('home_hero3_title'); ?></h1>
                    <p><?php echo t('home_hero3_sub'); ?></p>
                    <a href="<?php echo $base; ?>/auth/signup.php" class="btn btn-primary"><?php echo t('home_hero3_btn'); ?></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="categories-section">
    <div class="container">
        <h2 class="section-title"><?php echo t('home_cat_title'); ?></h2>
        <p class="section-subtitle"><?php echo t('home_cat_sub'); ?></p>

        <div class="category-grid">
            <a href="<?php echo $base; ?>/places.php?cat=Religious" class="category-card">
                <i class="fas fa-mosque"></i>
                <h4><?php echo t('cat_religious'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=Cultural" class="category-card">
                <i class="fas fa-landmark"></i>
                <h4><?php echo t('cat_cultural'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=Nature" class="category-card">
                <i class="fas fa-mountain"></i>
                <h4><?php echo t('cat_nature'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=Adventure" class="category-card">
                <i class="fas fa-hiking"></i>
                <h4><?php echo t('cat_adventure'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=Entertainment" class="category-card">
                <i class="fas fa-theater-masks"></i>
                <h4><?php echo t('cat_entertainment'); ?></h4>
            </a>
        </div>
    </div>
</section>

<!-- Places Section -->
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title"><?php echo t('home_places_title'); ?></h2>
        <p class="section-subtitle"><?php echo t('home_places_sub'); ?></p>

        <div class="grid-3" style="gap:20px;">
            <?php foreach ($places as $place): ?>
            <div class="place-mini-card">
                <div class="place-mini-img-wrap">
                    <?php if (!empty($place['placeImage'])): ?>
                    <img src="<?php echo $base; ?>/uploads/places/<?php echo htmlspecialchars($place['placeImage']); ?>" alt="<?php echo htmlspecialchars($place['placeTitle']); ?>">
                    <?php
    else: ?>
                    <div class="place-mini-placeholder"><i class="fas fa-map-marker-alt"></i></div>
                    <?php
    endif; ?>
                    <div class="place-mini-overlay">
                        <a href="<?php echo $base; ?>/place-details.php?id=<?php echo $place['placeID']; ?>"><i class="fas fa-eye"></i> <?php echo t('place_view_place'); ?></a>
                        <?php if (!empty($place['placeLat']) && !empty($place['placeLng'])): ?>
                        <a href="https://www.openstreetmap.org/?mlat=<?php echo $place['placeLat']; ?>&mlon=<?php echo $place['placeLng']; ?>#map=15/<?php echo $place['placeLat']; ?>/<?php echo $place['placeLng']; ?>" target="_blank"><i class="fas fa-map-marked-alt"></i> <?php echo t('place_view_location'); ?></a>
                        <?php
    else: ?>
                        <a href="<?php echo $base; ?>/place-details.php?id=<?php echo $place['placeID']; ?>"><i class="fas fa-map-marked-alt"></i> <?php echo t('place_view_location'); ?></a>
                        <?php
    endif; ?>
                    </div>
                </div>
                <div class="place-mini-name"><?php echo htmlspecialchars($place['placeTitle']); ?></div>
            </div>
            <?php
endforeach; ?>

            <?php if (empty($places)): ?>
            <div class="empty-state" style="grid-column:1/-1;">
                <i class="fas fa-map-marked-alt"></i>
                <p><?php echo t('home_no_places'); ?></p>
            </div>
            <?php
endif; ?>
        </div>

        <div class="text-center mt-30">
            <a href="<?php echo $base; ?>/places.php" class="btn btn-outline"><?php echo t('home_view_places'); ?></a>
        </div>
    </div>
</section>

<!-- Events Section -->
<section class="section">
    <div class="container">
        <h2 class="section-title"><?php echo t('home_events_title'); ?></h2>
        <p class="section-subtitle"><?php echo t('home_events_sub'); ?></p>

        <div class="grid-3">
            <?php foreach ($events as $event): ?>
            <div class="card">
                <?php if ($event['eventImage']): ?>
                    <img src="<?php echo $base; ?>/uploads/places/<?php echo $event['eventImage']; ?>" alt="<?php echo htmlspecialchars($event['eventTitle']); ?>" class="card-img">
                <?php
    else: ?>
                    <div class="card-img img-placeholder"><i class="fas fa-calendar-alt"></i></div>
                <?php
    endif; ?>
                <div class="card-body">
                    <h3 class="card-title"><?php echo htmlspecialchars($event['eventTitle']); ?></h3>
                    <div class="card-meta">
                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['eventLocation']); ?></span>
                        <span><i class="fas fa-tag"></i>
                            <?php
    $re = trim($event['ticketPrice'] ?? '');
    $ef = (strtolower($re) === 'free' || $re === '0' || $re === '');
?>
                            <span class="price" data-price="<?php echo $ef ? 'Free' : htmlspecialchars($re); ?>"><?php echo $ef ? 'Free' : htmlspecialchars($re); ?></span>
                        </span>
                    </div>
                    <div class="card-meta">
                        <span><i class="fas fa-calendar"></i> <?php echo formatDate($event['startDate']); ?> - <?php echo formatDate($event['endDate']); ?></span>
                    </div>
                    <p class="card-text"><?php echo htmlspecialchars(substr($event['eventDesc'] ?? '', 0, 100)); ?>...</p>
                </div>
            </div>
            <?php
endforeach; ?>

            <?php if (empty($events)): ?>
            <div class="empty-state" style="grid-column: 1/-1;">
                <i class="fas fa-calendar-alt"></i>
                <p><?php echo t('home_no_events'); ?></p>
            </div>
            <?php
endif; ?>
        </div>

        <div class="text-center mt-30">
            <a href="<?php echo $base; ?>/events.php" class="btn btn-outline"><?php echo t('home_view_events'); ?></a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
