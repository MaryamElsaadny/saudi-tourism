<?php
// Determine root path
$rootPath = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
$base = baseUrl();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentLang = $GLOBALS['currentLang'] ?? 'en';
$isRtl = $currentLang === 'ar';
$currentUrl = $_SERVER['PHP_SELF'] . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
$currentCurrency = $_SESSION['currency'] ?? 'SAR';
// Fetch user avatar for navbar display (guide, tourist, admin)
$navGuidePhoto = null;
if (isLoggedIn()) {
    global $pdo;
    try {
        $__role = getUserRole();
        $__uid = getUserId();
        if ($__role === 'guide') {
            $__s = $pdo->prepare("SELECT tourPhoto FROM tourguide WHERE tourID = ? LIMIT 1");
            $__s->execute([$__uid]);
            $navGuidePhoto = $__s->fetchColumn();
            // Update lastSeen for online status
            try {
                $pdo->prepare("UPDATE tourguide SET lastSeen=NOW() WHERE tourID=?")->execute([$__uid]);
            }
            catch (Throwable $__e) {
            }
        }
        elseif ($__role === 'tourist') {
            $__s = $pdo->prepare("SELECT touristPhoto FROM tourist WHERE touristID = ? LIMIT 1");
            $__s->execute([$__uid]);
            $navGuidePhoto = $__s->fetchColumn();
        }
        elseif ($__role === 'admin') {
            $__s = $pdo->prepare("SELECT adminPhoto FROM admin WHERE adminID = ? LIMIT 1");
            $__s->execute([$__uid]);
            $navGuidePhoto = $__s->fetchColumn();
        }
    }
    catch (Throwable $e) {
        $navGuidePhoto = null;
    }
}
$currencies = [
    'SAR' => ['label' => 'SAR', 'flag' => 'sa', 'name' => 'Saudi Riyal'],
    'USD' => ['label' => 'USD', 'flag' => 'us', 'name' => 'US Dollar'],
    'EUR' => ['label' => 'EUR', 'flag' => 'eu', 'name' => 'Euro'],
    'EGP' => ['label' => 'EGP', 'flag' => 'eg', 'name' => 'Egyptian Pound'],
];
?>
<!DOCTYPE html>
<html lang="<?php echo $currentLang; ?>" dir="<?php echo $isRtl ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Smart Tourism KSA</title>
    <meta name="description" content="<?php echo isset($pageDesc) ? $pageDesc : 'Discover Saudi Arabia with Smart Tourism KSA - Your personalized travel planner'; ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php if ($isRtl): ?>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <?php
endif; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.2.3/css/flag-icons.min.css">
    <link rel="stylesheet" href="<?php echo $base; ?>/assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container nav-container">
            <a href="<?php echo $base; ?>/index.php" class="nav-logo">
                <i class="fas fa-palm-tree"></i>
                <span>Smart<span class="logo-highlight">Tourism</span>KSA</span>
            </a>
            <button class="nav-toggle" id="navToggle" aria-label="Toggle menu">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="nav-menu" id="navMenu">
                <li><a href="<?php echo $base; ?>/index.php" class="nav-link <?php echo $currentPage === 'index' ? 'active' : ''; ?>"><?php echo t('nav_home'); ?></a></li>
                <li><a href="<?php echo $base; ?>/about.php" class="nav-link <?php echo $currentPage === 'about' ? 'active' : ''; ?>"><?php echo t('nav_about'); ?></a></li>
                <li class="nav-dropdown">
                    <a href="#" class="nav-link <?php echo in_array($currentPage, ['places']) ? 'active' : ''; ?>"><?php echo t('nav_destinations'); ?> <i class="fas fa-chevron-down"></i></a>
                    <ul class="dropdown-menu">
                        <li><a href="<?php echo $base; ?>/places.php?cat=entertainment"><?php echo t('cat_entertainment_lbl'); ?></a></li>
                        <li><a href="<?php echo $base; ?>/places.php?cat=natural"><?php echo t('cat_natural_lbl'); ?></a></li>
                        <li><a href="<?php echo $base; ?>/places.php?cat=heritage"><?php echo t('cat_heritage_lbl'); ?></a></li>
                        <li><a href="<?php echo $base; ?>/places.php?cat=marine"><?php echo t('cat_marine_lbl'); ?></a></li>
                        <li><a href="<?php echo $base; ?>/places.php?cat=shopping"><?php echo t('cat_shopping_lbl'); ?></a></li>
                        <li><a href="<?php echo $base; ?>/places.php?cat=religious"><?php echo t('cat_religious_lbl'); ?></a></li>
                        <li><a href="<?php echo $base; ?>/places.php?cat=adventure"><?php echo t('cat_adventure_lbl'); ?></a></li>
                    </ul>
                </li>
                <li><a href="<?php echo $base; ?>/places.php" class="nav-link <?php echo $currentPage === 'places' ? 'active' : ''; ?>"><?php echo t('nav_places'); ?></a></li>
                <li><a href="<?php echo $base; ?>/trips.php" class="nav-link <?php echo $currentPage === 'trips' ? 'active' : ''; ?>"><?php echo t('nav_trips'); ?></a></li>
                <li><a href="<?php echo $base; ?>/events.php" class="nav-link <?php echo $currentPage === 'events' ? 'active' : ''; ?>"><?php echo t('nav_events'); ?></a></li>
                <li><a href="<?php echo $base; ?>/contact.php" class="nav-link <?php echo $currentPage === 'contact' ? 'active' : ''; ?>"><?php echo t('nav_contact'); ?></a></li>
                <?php if (isLoggedIn()): ?>
                    <li class="nav-dropdown">
                        <a href="#" class="nav-link nav-user-toggle"><?php if ($navGuidePhoto): ?><img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($navGuidePhoto); ?>" alt="" class="nav-avatar" style="width:30px;height:30px;min-width:30px;max-width:30px;min-height:30px;max-height:30px;border-radius:50%;object-fit:cover;vertical-align:middle;border:2px solid #1a5c2e;display:inline-block;"><?php
    else: ?><i class="fas fa-user-circle"></i><?php
    endif; ?> <?php echo getUserName(); ?> <i class="fas fa-chevron-down"></i></a>
                        <ul class="dropdown-menu">
                            <?php if (getUserRole() === 'admin'): ?>
                                <li><a href="<?php echo $base; ?>/admin/index.php"><i class="fas fa-tachometer-alt"></i> <?php echo t('nav_dashboard'); ?></a></li>
                                <li><a href="<?php echo $base; ?>/admin/profile.php"><i class="fas fa-user-circle"></i> <?php echo t('nav_profile'); ?></a></li>
                            <?php
    elseif (getUserRole() === 'tourist'): ?>
                                <li><a href="<?php echo $base; ?>/tourist/index.php"><i class="fas fa-tachometer-alt"></i> <?php echo t('nav_dashboard'); ?></a></li>
                                <li><a href="<?php echo $base; ?>/tourist/profile.php"><i class="fas fa-user-circle"></i> <?php echo t('nav_profile'); ?></a></li>
                            <?php
    elseif (getUserRole() === 'guide'): ?>
                                <li><a href="<?php echo $base; ?>/guide/index.php"><i class="fas fa-tachometer-alt"></i> <?php echo t('nav_dashboard'); ?></a></li>
                                <li><a href="<?php echo $base; ?>/guide/profile.php"><i class="fas fa-user-circle"></i> <?php echo t('nav_profile'); ?></a></li>
                            <?php
    endif; ?>
                            <li><a href="<?php echo $base; ?>/auth/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo t('nav_logout'); ?></a></li>
                        </ul>
                    </li>
                <?php
else: ?>
                    <li><a href="<?php echo $base; ?>/auth/login.php" class="nav-link nav-btn"><i class="fas fa-sign-in-alt"></i> <?php echo t('nav_login'); ?></a></li>
                <?php
endif; ?>

                <!-- Language Switcher -->
                <li class="nav-dropdown lang-switcher">
                    <a href="#" class="nav-link lang-toggle" title="<?php echo t('lang_select'); ?>">
                        <i class="fas fa-globe"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-lang">
                        <li>
                            <a href="<?php echo $base; ?>/lang/switch.php?lang=en&ref=<?php echo urlencode($currentUrl); ?>" class="<?php echo $currentLang === 'en' ? 'lang-active' : ''; ?>">
                                <?php echo t('lang_english'); ?>
                            </a>
                        </li>
                        <li>
                            <a href="<?php echo $base; ?>/lang/switch.php?lang=ar&ref=<?php echo urlencode($currentUrl); ?>" class="<?php echo $currentLang === 'ar' ? 'lang-active' : ''; ?>">
                                <?php echo t('lang_arabic'); ?>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Currency Switcher -->
                <li class="nav-dropdown currency-switcher" id="currencySwitcherLi">
                    <a href="#" class="nav-link currency-toggle" id="currencyToggle" title="Select Currency">
                        <i class="fas fa-coins"></i>
                        <span class="currency-label"><?php echo htmlspecialchars($currentCurrency); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-currency" id="currencyDropdown">
                        <?php foreach ($currencies as $code => $info): ?>
                        <li>
                            <a href="#" class="currency-option <?php echo $currentCurrency === $code ? 'currency-active' : ''; ?>" onclick="changeCurrency('<?php echo $code; ?>'); return false;">
                                <span class="fi fi-<?php echo $info['flag']; ?> currency-flag"></span>
                                <span class="currency-name"><?php echo htmlspecialchars($info['name']); ?></span>
                                <span class="currency-code"><?php echo htmlspecialchars($code); ?></span>
                            </a>
                        </li>
                        <?php
endforeach; ?>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>

    <script>
    // ---- Currency Switcher JS ----
    (function () {
        var BASE_URL = '<?php echo $base; ?>';

        // Toggle dropdown open/close
        var toggle   = document.getElementById('currencyToggle');
        var switcher = document.getElementById('currencySwitcherLi');

        if (toggle) {
            toggle.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                switcher.classList.toggle('open');
            });
        }

        // Close when clicking outside
        document.addEventListener('click', function (e) {
            if (switcher && !switcher.contains(e.target)) {
                switcher.classList.remove('open');
            }
        });

        // ---- updatePrices ----
        // Fetches rate + symbol ONCE, then converts all .price[data-price] client-side.
        // Elements whose data-price is "Free" (or any non-numeric) are left untouched.
        window.updatePrices = function () {
            fetch(BASE_URL + '/get_currency_rate.php', { method: 'GET' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) return;

                var rate   = parseFloat(data.rate)   || 1;
                var symbol = data.symbol || 'SAR';
                var code   = data.code   || 'SAR';

                // Update navbar label + active state
                var label = document.querySelector('.currency-label');
                if (label) label.textContent = code;

                document.querySelectorAll('.currency-option').forEach(function (el) {
                    el.classList.remove('currency-active');
                });
                var active = document.querySelector('.currency-option[onclick*="\'' + code + '\'"]');
                if (active) active.classList.add('currency-active');

                // Convert every price element
                document.querySelectorAll('.price[data-price]').forEach(function (el) {
                    var raw = el.getAttribute('data-price').trim();

                    // Skip non-numeric values ("Free", "N/A", etc.)
                    if (isNaN(parseFloat(raw)) || raw === '') return;

                    var converted = parseFloat(raw) * rate;
                    el.textContent = converted.toFixed(2) + ' ' + symbol;
                });
            })
            .catch(function (err) { console.error('Currency rate fetch failed:', err); });
        };

        // ---- changeCurrency ----
        window.changeCurrency = function (currencyCode) {
            fetch(BASE_URL + '/set_currency.php', {
                method : 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body   : 'currency=' + encodeURIComponent(currencyCode)
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    if (switcher) switcher.classList.remove('open');
                    updatePrices();
                }
            })
            .catch(function (err) { console.error('Currency switch failed:', err); });
        };

        // Always run on page load so prices show correctly with the stored currency
        document.addEventListener('DOMContentLoaded', function () { updatePrices(); });
    }());
    </script>

    <!-- Flash Messages -->
    <div class="container">
        <?php displayFlash(); ?>
    </div>

    <!-- Main Content -->
    <main>
