<?php
// =============================================
// API: GET /api/trips.php
// Returns JSON list of trips with optional filters:
//   ?search=   — matches title, location, guide name
//   ?category= — exact category name
//   ?status=   — upcoming | active | finished
// =============================================
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Helper: compute status from dates
function getTripStatus(string $start, string $end): string
{
    $today = date('Y-m-d');
    if ($start > $today) return 'upcoming';
    if ($end < $today)   return 'finished';
    return 'active';
}

try {
    $search   = trim($_GET['search']   ?? '');
    $category = trim($_GET['category'] ?? '');
    $status   = strtolower(trim($_GET['status'] ?? ''));

    // ---- Build WHERE clauses ----
    $wheres = ["t.status_moderation = 'approved'"];
    $params = [];

    // Search: title, location, guide name
    if ($search !== '') {
        $wheres[] = '(t.title LIKE ? OR t.location LIKE ? OR g.tourName LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    // Category filter
    if ($category !== '' && $category !== 'all') {
        $wheres[] = 't.category = ?';
        $params[] = $category;
    }

    // Status filter — computed in MySQL using CURDATE()
    if ($status === 'upcoming') {
        $wheres[] = 't.start_date > CURDATE()';
    } elseif ($status === 'active') {
        $wheres[] = 't.start_date <= CURDATE() AND t.end_date >= CURDATE()';
    } elseif ($status === 'finished') {
        $wheres[] = 't.end_date < CURDATE()';
    }

    $whereSQL = count($wheres) > 0 ? 'WHERE ' . implode(' AND ', $wheres) : '';

    $sql = "
        SELECT
            t.id,
            t.title,
            t.description,
            t.location,
            t.image,
            t.category,
            t.price,
            t.start_date,
            t.end_date,
            t.max_participants,
            t.current_participants,
            t.guide_id,
            t.latitude,
            t.longitude,
            t.created_at,
            g.tourName  AS guide_name,
            g.tourPhoto AS guide_photo
        FROM trips t
        LEFT JOIN tourguide g ON g.tourID = t.guide_id
        {$whereSQL}
        ORDER BY
            CASE
                WHEN t.start_date > CURDATE()                        THEN 0
                WHEN t.start_date <= CURDATE() AND t.end_date >= CURDATE() THEN 1
                ELSE 2
            END,
            t.start_date ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $trips = $stmt->fetchAll();

    $base = baseUrl();
    $today = date('Y-m-d');

    foreach ($trips as &$trip) {
        // Computed status
        $trip['status'] = getTripStatus($trip['start_date'], $trip['end_date']);

        // Image URL
        $trip['image_url'] = $trip['image']
            ? $base . '/uploads/trips/' . $trip['image']
            : null;

        // Guide photo URL
        $trip['guide_photo_url'] = $trip['guide_photo']
            ? $base . '/uploads/profiles/' . $trip['guide_photo']
            : null;

        // Countdown: seconds until start (upcoming) or seconds until end (active)
        $startTs = strtotime($trip['start_date']);
        $endTs   = strtotime($trip['end_date']);
        $nowTs   = time();

        if ($trip['status'] === 'upcoming') {
            $trip['countdown_seconds'] = max(0, $startTs - $nowTs);
            $trip['countdown_label']   = 'Starts in';
        } elseif ($trip['status'] === 'active') {
            $trip['countdown_seconds'] = max(0, $endTs - $nowTs + 86400); // include end day
            $trip['countdown_label']   = 'Ends in';
        } else {
            $trip['countdown_seconds'] = 0;
            $trip['countdown_label']   = 'Finished';
        }

        // Price: numeric for display
        $trip['price'] = (float)$trip['price'];
        $trip['max_participants']     = (int)$trip['max_participants'];
        $trip['current_participants'] = (int)$trip['current_participants'];
    }
    unset($trip);

    echo json_encode(['success' => true, 'trips' => $trips], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
