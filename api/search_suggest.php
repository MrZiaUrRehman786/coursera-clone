<?php
/**
 * ============================================================================
 * api/search_suggest.php
 * Live Autocomplete & Fuzzy Spelling Suggestions JSON Endpoint
 * ============================================================================
 * GET ?q=<term>&category=<cat>&level=<lvl>&price_type=<all|free|paid>
 * Returns:
 *   - keywords          (up to 6 autocomplete keyword phrases)
 *   - categories        (matching subject categories)
 *   - partners          (matching university / company partners)
 *   - courses           (top 5 exact or typo-tolerant matching courses)
 *   - corrected_query   (auto-corrected spelling if typo detected)
 *   - was_corrected     (true when query spelling was corrected)
 *   - suggested_courses (recommended courses when zero matches exist)
 *   - is_fallback       (true when showing fallback recommendations)
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/search_engine.php';

start_secure_session(true);
header('Content-Type: application/json');

$pdo        = get_db_connection();
$q          = trim($_GET['q'] ?? '');
$category   = trim($_GET['category'] ?? 'All');
$level      = trim($_GET['level'] ?? 'All');
$price_type = trim($_GET['price_type'] ?? 'all');

echo json_encode(build_autocomplete_data($pdo, $q, $category, $level, $price_type));
