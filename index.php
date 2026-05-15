<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/translations.php';

$pageTitle = t('nav_home');
$pageDesc = 'Discover Saudi Arabia with Smart Tourism KSA - Personalized trip plans and expert tour guides';

// Fetch some places
$placesStmt = $pdo->query("SELECT placeID, placeTitle_en, placeTitle_ar, placeImage FROM place ORDER BY placeID DESC LIMIT 6");
$places = $placesStmt->fetchAll();

// Fetch upcoming events
$eventsStmt = $pdo->query("
    SELECT e.eventID, e.eventTitle_en, e.eventTitle_ar,
           e.eventDesc_en, e.eventDesc_ar,
           e.eventLocation_en, e.eventLocation_ar,
           e.startDate, e.endDate, e.ticketPrice,
           e.image_url, e.eventImage,
           c.name_en AS city_name_en, c.name_ar AS city_name_ar
    FROM event e
    LEFT JOIN cities c ON e.city_id = c.id
    ORDER BY e.startDate ASC
    LIMIT 3
");
$events = $eventsStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-slider">
        <div class="hero-slide active"
            style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
            <div class="hero-overlay">
                <div class="hero-content">
                    <h1><?php echo t('home_hero1_title'); ?></h1>
                    <p><?php echo t('home_hero1_sub'); ?></p>
                    <a href="<?php echo $base; ?>/places.php"
                        class="btn btn-primary"><?php echo t('home_hero1_btn'); ?></a>
                </div>
            </div>
        </div>
        <div class="hero-slide"
            style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
            <div class="hero-overlay">
                <div class="hero-content">
                    <h1><?php echo t('home_hero2_title'); ?></h1>
                    <p><?php echo t('home_hero2_sub'); ?></p>
                    <a href="<?php echo $base; ?>/auth/signup.php"
                        class="btn btn-primary"><?php echo t('home_hero2_btn'); ?></a>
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
            <a href="<?php echo $base; ?>/places.php?cat=entertainment" class="category-card">
                <i class="fas fa-theater-masks"></i>
                <h4><?php echo t('cat_entertainment_lbl'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=natural" class="category-card">
                <i class="fas fa-mountain"></i>
                <h4><?php echo t('cat_natural_lbl'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=heritage" class="category-card">
                <i class="fas fa-landmark"></i>
                <h4><?php echo t('cat_heritage_lbl'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=marine" class="category-card">
                <i class="fas fa-water"></i>
                <h4><?php echo t('cat_marine_lbl'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=shopping" class="category-card">
                <i class="fas fa-shopping-bag"></i>
                <h4><?php echo t('cat_shopping_lbl'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=religious" class="category-card">
                <i class="fas fa-mosque"></i>
                <h4><?php echo t('cat_religious_lbl'); ?></h4>
            </a>
            <a href="<?php echo $base; ?>/places.php?cat=adventure" class="category-card">
                <i class="fas fa-hiking"></i>
                <h4><?php echo t('cat_adventure_lbl'); ?></h4>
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
                            <img src="<?php echo $base; ?>/uploads/places/<?php echo htmlspecialchars($place['placeImage']); ?>"
                                alt="<?php echo htmlspecialchars(translateField($place, 'placeTitle')); ?>">>
                            <?php
                        else: ?>
                            <div class="place-mini-placeholder"><i class="fas fa-map-marker-alt"></i></div>
                            <?php
                        endif; ?>
                        <div class="place-mini-overlay">
                            <a href="<?php echo $base; ?>/place-details.php?id=<?php echo $place['placeID']; ?>"><i
                                    class="fas fa-eye"></i> <?php echo t('place_view_place'); ?></a>
                            <?php if (!empty($place['placeLat']) && !empty($place['placeLng'])): ?>
                                <a href="https://www.openstreetmap.org/?mlat=<?php echo $place['placeLat']; ?>&mlon=<?php echo $place['placeLng']; ?>#map=15/<?php echo $place['placeLat']; ?>/<?php echo $place['placeLng']; ?>"
                                    target="_blank"><i class="fas fa-map-marked-alt"></i>
                                    <?php echo t('place_view_location'); ?></a>
                                <?php
                            else: ?>
                                <a href="<?php echo $base; ?>/place-details.php?id=<?php echo $place['placeID']; ?>"><i
                                        class="fas fa-map-marked-alt"></i> <?php echo t('place_view_location'); ?></a>
                                <?php
                            endif; ?>
                        </div>
                    </div>
                    <div class="place-mini-name"><?php echo htmlspecialchars(translateField($place, 'placeTitle')); ?></div>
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

        <div class="grid-3" style="gap:20px;">
            <?php foreach ($events as $event): ?>
                <?php
                $imgSrc = null;
                if (!empty($event['image_url'])) {
                    $imgSrc = $event['image_url'];
                } elseif (!empty($event['eventImage'])) {
                    $imgSrc = $base . '/uploads/events/' . $event['eventImage'];
                }

                $location = htmlspecialchars(translateField(['name_en' => $event['city_name_en'] ?? '', 'name_ar' => $event['city_name_ar'] ?? ''], 'name') ?: translateField($event, 'eventLocation') ?: '');
                ?>
                <div class="place-mini-card" style="display:flex; flex-direction:column; height: 100%;">
                    <div class="place-mini-img-wrap" style="height: 220px;">
                        <?php if ($imgSrc): ?>
                            <img src="<?php echo htmlspecialchars($imgSrc); ?>"
                                alt="<?php echo htmlspecialchars(translateField($event, 'eventTitle')); ?>">
                        <?php else: ?>
                            <div class="place-mini-placeholder"><i class="fas fa-calendar-alt"></i></div>
                        <?php endif; ?>
                        <div class="place-mini-overlay">
                            <a href="<?php echo $base; ?>/events.php"><i class="fas fa-eye"></i>
                                <?php echo t('home_view_events'); ?></a>
                        </div>
                    </div>
                    <div class="card-body" style="padding: 20px; flex: 1; display: flex; flex-direction: column;">
                        <h3 class="card-title"
                            style="margin-top:0; font-size: 1.1rem; color: var(--primary-dark); font-weight: 700; margin-bottom: 12px;">
                            <?php echo htmlspecialchars(translateField($event, 'eventTitle')); ?></h3>
                        <div class="card-meta"
                            style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 10px; font-size: 0.9rem; color: #555;">
                            <?php if ($location): ?>
                                <span><i class="fas fa-map-marker-alt" style="color:var(--primary);"></i>
                                    <?php echo $location; ?></span>
                            <?php endif; ?>
                            <span><i class="fas fa-tag" style="color:var(--primary);"></i>
                                <?php
                                $re = trim($event['ticketPrice'] ?? '');
                                $ef = (strtolower($re) === 'free' || $re === '0' || $re === '');
                                ?>
                                <span class="price"
                                    data-price="<?php echo $ef ? 'Free' : htmlspecialchars($re); ?>"><?php echo $ef ? 'Free' : htmlspecialchars($re); ?></span>
                            </span>
                        </div>
                        <div class="card-meta" style="margin-bottom: 15px; font-size: 0.9rem; color: #555;">
                            <span><i class="fas fa-calendar" style="color:var(--primary);"></i>
                                <?php echo formatDate($event['startDate']); ?> -
                                <?php echo formatDate($event['endDate']); ?></span>
                        </div>
                        <p class="card-text" style="color: #666; font-size: 0.95rem; line-height: 1.6; margin: 0; flex:1;">
                            <?php echo htmlspecialchars(mb_substr(translateField($event, 'eventDesc') ?? '', 0, 100)); ?>...</p>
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