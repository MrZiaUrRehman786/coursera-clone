<?php
/**
 * ============================================================================
 * includes/search_engine.php
 * Pure PHP Smart Search, Spell Correction, Fuzzy Matching & Recommendations
 * ============================================================================
 * Zero external libraries — uses PHP built-in functions:
 *   - levenshtein()   for edit-distance typo detection (e.g. "gogle" -> "google")
 *   - similar_text()  for partial / transposed character similarity
 *   - soundex()       for phonetic matches (e.g. "standford" -> "stanford")
 *
 * Powers both:
 *   - api/search_suggest.php  (live navbar & catalog autocomplete dropdown)
 *   - api/courses.php         (live filtered & paginated catalog results)
 *   - index.php               (server-side initial search & spell correction)
 */

/**
 * Normalizes text for case-insensitive, punctuation-insensitive matching.
 *
 * @param string $text Raw input text
 * @return string Normalized lowercase string
 */
function normalize_search_text(string $text): string
{
    $clean = strtolower(trim($text));
    // Keep letters, digits, spaces, hyphens, and plus signs
    $clean = preg_replace('/[^a-z0-9\s\-\+]+/', ' ', $clean);
    return trim((string) preg_replace('/\s+/', ' ', (string) $clean));
}

/**
 * Splits a normalized query into unique meaningful tokens (ignores 1-char noise).
 *
 * @param string $text Normalized query text
 * @return array List of word tokens
 */
function tokenize_search_query(string $text): array
{
    $norm = normalize_search_text($text);
    if ($norm === '') {
        return [];
    }
    $parts = explode(' ', $norm);
    $stop_words = ['the', 'and', 'for', 'with', 'from', 'into', 'your', 'our', 'that', 'this', 'are', 'you'];
    $tokens = [];
    foreach ($parts as $p) {
        if (strlen($p) >= 2 && !in_array($p, $stop_words, true)) {
            $tokens[] = $p;
        }
    }
    return array_values(array_unique($tokens));
}

/**
 * Fetches all courses with aggregated ratings in a SINGLE SQL query (no N+1).
 *
 * @param PDO $pdo Active PDO connection
 * @return array All courses with resolved photo URLs
 */
function fetch_all_searchable_courses(PDO $pdo): array
{
    $sql = 'SELECT c.id, c.title, c.partner_name, c.category, c.level, c.duration,
                   c.price, c.description, c.what_you_learn, c.thumbnail, c.created_at,
                   COALESCE(AVG(r.rating), 0) AS avg_rating,
                   COUNT(DISTINCT r.id) AS review_count
            FROM courses c
            LEFT JOIN reviews r ON r.course_id = c.id
            GROUP BY c.id
            ORDER BY c.created_at DESC';

    $rows = $pdo->query($sql)->fetchAll();
    foreach ($rows as &$row) {
        $row['thumbnail']    = resolve_course_image($row['thumbnail'] ?? '');
        $row['avg_rating']   = (float) $row['avg_rating'];
        $row['review_count'] = (int) $row['review_count'];
        $row['price']        = (float) $row['price'];
    }
    unset($row);

    return $rows;
}

/**
 * Builds a rich keyword dictionary & autocomplete phrase list from DB courses.
 *
 * @param array $courses All course rows
 * @return array ['words' => string[], 'phrases' => string[], 'categories' => string[], 'partners' => string[]]
 */
function build_search_dictionary(array $courses): array
{
    $words      = [];
    $phrases    = [];
    $categories = [];
    $partners   = [];

    // Curated domain keywords to make autocomplete feel like real Coursera
    $base_phrases = [
        'Web Development',
        'Front-End Developer',
        'Data Analytics',
        'Data Science',
        'Machine Learning',
        'Artificial Intelligence',
        'Generative AI',
        'Large Language Models',
        'Cybersecurity',
        'Full-Stack PHP',
        'MySQL Database',
        'Financial Markets',
        'Business Strategy',
        'AWS Cloud',
        'Cloud Computing',
        'UX Design',
        'HTML5 & CSS3',
        'JavaScript',
        'SQL Analytics',
        'Neural Networks',
        'Professional Certificate',
    ];

    foreach ($base_phrases as $bp) {
        $phrases[strtolower($bp)] = $bp;
        foreach (tokenize_search_query($bp) as $w) {
            $words[$w] = $w;
        }
    }

    foreach ($courses as $c) {
        $cat = trim((string) ($c['category'] ?? ''));
        $par = trim((string) ($c['partner_name'] ?? ''));
        $ttl = trim((string) ($c['title'] ?? ''));

        if ($cat !== '') {
            $categories[strtolower($cat)] = $cat;
            $phrases[strtolower($cat)]    = $cat;
        }
        if ($par !== '') {
            $partners[strtolower($par)] = $par;
            $phrases[strtolower($par)]  = $par;
        }
        if ($ttl !== '') {
            $phrases[strtolower($ttl)] = $ttl;
        }

        // Index meaningful words from title, partner, category, and description
        $blob = $ttl . ' ' . $par . ' ' . $cat . ' ' . ($c['level'] ?? '') . ' ' . ($c['description'] ?? '') . ' ' . ($c['what_you_learn'] ?? '');
        foreach (tokenize_search_query($blob) as $w) {
            if (strlen($w) >= 3) {
                $words[$w] = $w;
            }
        }
    }

    return [
        'words'      => array_values($words),
        'phrases'    => array_values($phrases),
        'categories' => array_values($categories),
        'partners'   => array_values($partners),
    ];
}

/**
 * Computes maximum tolerated Levenshtein edit distance for a given word length.
 * Short words allow fewer typos so unrelated words do not match accidentally.
 *
 * @param int $len Word length
 * @return int Max edit distance
 */
function max_typo_distance(int $len): int
{
    if ($len <= 3) {
        return 1;
    }
    if ($len <= 5) {
        return 2;
    }
    return 3;
}

/**
 * Finds the best spelling correction for a single word against the vocabulary.
 * Combines Levenshtein distance, Soundex phonetics, and similar_text percentage.
 *
 * @param string $token      Normalized input word
 * @param array  $vocabulary Known dictionary words
 * @return array ['word' => string, 'changed' => bool, 'distance' => int]
 */
function spell_correct_word(string $token, array $vocabulary): array
{
    // Already an exact known word -> keep as-is
    if (in_array($token, $vocabulary, true)) {
        return ['word' => $token, 'changed' => false, 'distance' => 0];
    }

    $token_len = strlen($token);
    // Avoid over-correcting very short fragments (e.g. "ai", "ux", "go")
    if ($token_len < 3) {
        return ['word' => $token, 'changed' => false, 'distance' => 0];
    }

    $max_dist    = max_typo_distance($token_len);
    $token_snd   = soundex($token);
    $best_word   = $token;
    $best_score  = 0.0;
    $best_dist   = 99;

    foreach ($vocabulary as $candidate) {
        $cand_len = strlen($candidate);
        if (abs($cand_len - $token_len) > $max_dist + 1) {
            continue;
        }

        // Prefix typing (e.g. "mach" or "cyber") should not be treated as a misspelling
        if (strpos($candidate, $token) === 0 && $token_len >= 3) {
            return ['word' => $token, 'changed' => false, 'distance' => 0];
        }

        $dist = levenshtein($token, $candidate);
        similar_text($token, $candidate, $sim_pct);
        $phonetic_match = (strlen($token) >= 4 && strlen($candidate) >= 4 && soundex($candidate) === $token_snd);

        if ($dist <= $max_dist || ($phonetic_match && $sim_pct >= 58) || $sim_pct >= 74) {
            // Higher score for smaller edit distance, higher similarity, and phonetic agreement
            $score = ($sim_pct) - ($dist * 12) + ($phonetic_match ? 14 : 0);
            if ($score > $best_score) {
                $best_score = $score;
                $best_word  = $candidate;
                $best_dist  = $dist;
            }
        }
    }

    if ($best_word !== $token && $best_score >= 42) {
        return ['word' => $best_word, 'changed' => true, 'distance' => $best_dist];
    }

    return ['word' => $token, 'changed' => false, 'distance' => 0];
}

/**
 * Attempts to spell-correct a full user search query word by word.
 *
 * @param string $query      Raw user search string
 * @param array  $vocabulary Known dictionary words
 * @return array ['original' => string, 'corrected' => string, 'was_corrected' => bool]
 */
function correct_query_spelling(string $query, array $vocabulary): array
{
    $norm = normalize_search_text($query);
    if ($norm === '') {
        return ['original' => '', 'corrected' => '', 'was_corrected' => false];
    }

    $parts       = explode(' ', $norm);
    $fixed_parts = [];
    $changed     = false;

    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $res = spell_correct_word($part, $vocabulary);
        $fixed_parts[] = $res['word'];
        if ($res['changed']) {
            $changed = true;
        }
    }

    $corrected = implode(' ', $fixed_parts);
    return [
        'original'      => $norm,
        'corrected'     => $corrected,
        'was_corrected' => ($changed && $corrected !== $norm),
    ];
}

/**
 * Scores how strongly a course matches a raw/corrected search query.
 * Returns score >= 0 and match_type ('exact', 'fuzzy', or 'none').
 *
 * @param array  $course      Course row
 * @param string $raw_q       Normalized original query
 * @param string $corrected_q Normalized spell-corrected query
 * @return array ['score' => float, 'match_type' => string]
 */
function score_course_relevance(array $course, string $raw_q, string $corrected_q): array
{
    $title    = normalize_search_text((string) ($course['title'] ?? ''));
    $partner  = normalize_search_text((string) ($course['partner_name'] ?? ''));
    $category = normalize_search_text((string) ($course['category'] ?? ''));
    $level    = normalize_search_text((string) ($course['level'] ?? ''));
    $desc     = normalize_search_text((string) ($course['description'] ?? '') . ' ' . ($course['what_you_learn'] ?? ''));

    $full_blob   = $title . ' ' . $partner . ' ' . $category . ' ' . $level . ' ' . $desc;
    $course_words = tokenize_search_query($full_blob);

    $score      = 0.0;
    $exact_hit  = false;
    $fuzzy_hit  = false;

    // 1. Direct exact phrase matches (highest priority)
    if ($raw_q !== '') {
        if (strpos($title, $raw_q) !== false)    { $score += 120; $exact_hit = true; }
        if (strpos($partner, $raw_q) !== false)  { $score += 95;  $exact_hit = true; }
        if (strpos($category, $raw_q) !== false) { $score += 85;  $exact_hit = true; }
        if (strpos($level, $raw_q) !== false)    { $score += 55;  $exact_hit = true; }
        if (strpos($desc, $raw_q) !== false)     { $score += 38;  $exact_hit = true; }
    }

    // 2. Corrected phrase matches (when user had a typo)
    if ($corrected_q !== '' && $corrected_q !== $raw_q) {
        if (strpos($title, $corrected_q) !== false)    { $score += 95; $fuzzy_hit = true; }
        if (strpos($partner, $corrected_q) !== false)  { $score += 75; $fuzzy_hit = true; }
        if (strpos($category, $corrected_q) !== false) { $score += 65; $fuzzy_hit = true; }
        if (strpos($level, $corrected_q) !== false)    { $score += 42; $fuzzy_hit = true; }
        if (strpos($desc, $corrected_q) !== false)     { $score += 28; $fuzzy_hit = true; }
    }

    // 3. Per-token matching (handles multi-word queries + typos inside individual words)
    $active_q = ($corrected_q !== '') ? $corrected_q : $raw_q;
    $tokens   = tokenize_search_query($active_q);
    $matched_tokens = 0;

    foreach ($tokens as $tok) {
        $tok_score = 0.0;

        if (strpos($title, $tok) !== false)         { $tok_score = max($tok_score, 42); $exact_hit = true; }
        elseif (strpos($partner, $tok) !== false)   { $tok_score = max($tok_score, 36); $exact_hit = true; }
        elseif (strpos($category, $tok) !== false)  { $tok_score = max($tok_score, 32); $exact_hit = true; }
        elseif (strpos($level, $tok) !== false)     { $tok_score = max($tok_score, 22); $exact_hit = true; }
        elseif (strpos($desc, $tok) !== false)      { $tok_score = max($tok_score, 15); $exact_hit = true; }

        // If token didn't match as substring, run fuzzy edit-distance / phonetic match
        if ($tok_score === 0.0 && strlen($tok) >= 3) {
            $max_d   = max_typo_distance(strlen($tok));
            $tok_snd = soundex($tok);

            foreach ($course_words as $cw) {
                if (strlen($cw) < 3) {
                    continue;
                }
                if (abs(strlen($cw) - strlen($tok)) > $max_d + 1) {
                    continue;
                }
                $d = levenshtein($tok, $cw);
                similar_text($tok, $cw, $sim);
                $snd_ok = (strlen($tok) >= 4 && strlen($cw) >= 4 && soundex($cw) === $tok_snd);

                if ($d <= $max_d || ($snd_ok && $sim >= 62) || $sim >= 76) {
                    $cand_score = 26 - ($d * 5) + ($snd_ok ? 6 : 0);
                    if ($cand_score > $tok_score) {
                        $tok_score = max(10, $cand_score);
                        $fuzzy_hit = true;
                    }
                }
            }
        }

        if ($tok_score > 0) {
            $matched_tokens++;
            $score += $tok_score;
        }
    }

    // Small bonus when ALL query words match the same course
    if (count($tokens) > 1 && $matched_tokens === count($tokens)) {
        $score += 30;
    }

    if ($score <= 0) {
        return ['score' => 0.0, 'match_type' => 'none'];
    }

    // Add tiny popularity/rating tie-breaker
    $score += min(4.0, (float) ($course['avg_rating'] ?? 0) * 0.6);

    $type = ($exact_hit && !$fuzzy_hit) ? 'exact' : (($exact_hit && $raw_q === $corrected_q) ? 'exact' : 'fuzzy');
    return ['score' => $score, 'match_type' => $type];
}

/**
 * Selects top fallback recommended courses when a search produces zero matches.
 *
 * @param array  $all_courses All catalog courses
 * @param string $category    Optional active category filter
 * @param int    $limit       Number of suggestions to return
 * @return array Recommended courses
 */
function pick_fallback_suggestions(array $all_courses, string $category = 'All', int $limit = 3): array
{
    $pool = $all_courses;
    // Prefer courses from the selected category first if any exist
    if ($category !== '' && $category !== 'All') {
        $cat_matches = array_values(array_filter(
            $all_courses,
            static fn($c) => strcasecmp((string) $c['category'], $category) === 0
        ));
        if (!empty($cat_matches)) {
            $others = array_values(array_filter(
                $all_courses,
                static fn($c) => strcasecmp((string) $c['category'], $category) !== 0
            ));
            $pool = array_merge($cat_matches, $others);
        }
    }

    // Sort by rating then review count for high-quality recommendations
    usort($pool, static function ($a, $b) {
        $r = ($b['avg_rating'] <=> $a['avg_rating']);
        return $r !== 0 ? $r : ($b['review_count'] <=> $a['review_count']);
    });

    return array_slice($pool, 0, $limit);
}

/**
 * Executes a full smart catalog search with filtering, spell correction, sorting,
 * pagination, and automatic fallback recommendations.
 *
 * @param PDO   $pdo  Active PDO instance
 * @param array $opts ['q', 'category', 'level', 'price_type', 'sort', 'page', 'per_page', 'exact_only']
 * @return array Full structured search response
 */
function search_courses_smart(PDO $pdo, array $opts): array
{
    $raw_input  = trim((string) ($opts['q'] ?? ''));
    $category   = trim((string) ($opts['category'] ?? 'All'));
    $level      = trim((string) ($opts['level'] ?? 'All'));
    $price_type = trim((string) ($opts['price_type'] ?? 'all'));
    $sort       = trim((string) ($opts['sort'] ?? 'relevance'));
    $page       = max(1, (int) ($opts['page'] ?? 1));
    $per_page   = max(1, min(24, (int) ($opts['per_page'] ?? 6)));
    $exact_only = !empty($opts['exact_only']);

    $all_courses = fetch_all_searchable_courses($pdo);
    $dict        = build_search_dictionary($all_courses);

    // Filter by dropdown attributes first (category, level, price type)
    $filtered = array_values(array_filter($all_courses, static function ($c) use ($category, $level, $price_type) {
        if ($category !== '' && $category !== 'All' && strcasecmp((string) $c['category'], $category) !== 0) {
            return false;
        }
        if ($level !== '' && $level !== 'All' && strcasecmp((string) $c['level'], $level) !== 0) {
            return false;
        }
        if ($price_type === 'free' && (float) $c['price'] > 0) {
            return false;
        }
        if ($price_type === 'paid' && (float) $c['price'] <= 0) {
            return false;
        }
        return true;
    }));

    $norm_q         = normalize_search_text($raw_input);
    $corrected_q    = $norm_q;
    $was_corrected  = false;
    $match_mode     = 'all';
    $scored_results = [];

    if ($norm_q !== '') {
        $spell = $exact_only
            ? ['corrected' => $norm_q, 'was_corrected' => false]
            : correct_query_spelling($raw_input, $dict['words']);

        $corrected_q   = $spell['corrected'];
        $was_corrected = $spell['was_corrected'];

        $has_exact = false;
        $has_fuzzy = false;

        foreach ($filtered as $course) {
            if ($exact_only) {
                $blob = normalize_search_text(
                    $course['title'] . ' ' . $course['partner_name'] . ' ' . $course['category'] . ' ' . $course['description']
                );
                if (strpos($blob, $norm_q) !== false) {
                    $course['relevance_score'] = 100;
                    $course['match_type']      = 'exact';
                    $scored_results[]          = $course;
                    $has_exact                 = true;
                }
            } else {
                $res = score_course_relevance($course, $norm_q, $corrected_q);
                if ($res['score'] > 0) {
                    $course['relevance_score'] = $res['score'];
                    $course['match_type']      = $res['match_type'];
                    $scored_results[]          = $course;
                    if ($res['match_type'] === 'exact') {
                        $has_exact = true;
                    } else {
                        $has_fuzzy = true;
                    }
                }
            }
        }

        if (!empty($scored_results)) {
            $match_mode = ($has_exact && !$was_corrected) ? 'exact' : 'fuzzy';
            // If exact matches exist without typo correction, keep exact badge clean
            if ($has_exact && !$has_fuzzy) {
                $was_corrected = false;
            }
        } else {
            $match_mode = 'fallback';
        }
    } else {
        $scored_results = $filtered;
        foreach ($scored_results as &$sr) {
            $sr['relevance_score'] = 0;
            $sr['match_type']      = 'all';
        }
        unset($sr);
    }

    // Apply requested sort order
    usort($scored_results, static function ($a, $b) use ($sort, $norm_q) {
        switch ($sort) {
            case 'rating':
                $diff = $b['avg_rating'] <=> $a['avg_rating'];
                return $diff !== 0 ? $diff : ($b['review_count'] <=> $a['review_count']);
            case 'price_asc':
                return $a['price'] <=> $b['price'];
            case 'price_desc':
                return $b['price'] <=> $a['price'];
            case 'newest':
                return strcmp((string) $b['created_at'], (string) $a['created_at']);
            case 'relevance':
            default:
                if ($norm_q !== '') {
                    $diff = $b['relevance_score'] <=> $a['relevance_score'];
                    if ($diff !== 0) {
                        return $diff;
                    }
                }
                return strcmp((string) $b['created_at'], (string) $a['created_at']);
        }
    });

    $total_count = count($scored_results);
    $total_pages = max(1, (int) ceil($total_count / $per_page));
    $page        = min($page, $total_pages);
    $offset      = ($page - 1) * $per_page;
    $page_items  = array_slice($scored_results, $offset, $per_page);

    // Fallback suggested courses & popular keywords when no match is found
    $suggested_courses  = [];
    $suggested_keywords = [];
    if ($total_count === 0) {
        $suggested_courses  = pick_fallback_suggestions($all_courses, $category, 3);
        $suggested_keywords = ['Google', 'Meta', 'Machine Learning', 'Generative AI', 'Cybersecurity', 'AWS Cloud', 'PHP & MySQL'];
    }

    return [
        'courses'            => $page_items,
        'page'               => $page,
        'per_page'           => $per_page,
        'total_count'        => $total_count,
        'total_pages'        => $total_pages,
        'original_query'     => $raw_input,
        'corrected_query'    => $was_corrected ? $corrected_q : $raw_input,
        'was_corrected'      => $was_corrected,
        'match_mode'         => $match_mode,
        'suggested_courses'  => $suggested_courses,
        'suggested_keywords' => $suggested_keywords,
    ];
}

/**
 * Generates instant autocomplete dropdown data (keywords, courses, categories,
 * partners, spelling correction, and no-match fallback recommendations).
 *
 * @param PDO    $pdo        Active PDO connection
 * @param string $raw_q      User typed query
 * @param string $category   Optional category filter
 * @param string $level      Optional level filter
 * @param string $price_type Optional price filter ('all', 'free', 'paid')
 * @return array Autocomplete JSON payload
 */
function build_autocomplete_data(PDO $pdo, string $raw_q, string $category = 'All', string $level = 'All', string $price_type = 'all'): array
{
    $all_courses = fetch_all_searchable_courses($pdo);
    $dict        = build_search_dictionary($all_courses);
    $norm_q      = normalize_search_text($raw_q);

    // Empty input -> return trending keywords & top recommended courses
    if ($norm_q === '') {
        return [
            'success'           => true,
            'query'             => '',
            'corrected_query'   => '',
            'was_corrected'     => false,
            'keywords'          => ['Generative AI', 'Google Data Analytics', 'Meta Front-End', 'Machine Learning', 'Cybersecurity', 'AWS Cloud'],
            'categories'        => array_slice($dict['categories'], 0, 5),
            'partners'          => array_slice($dict['partners'], 0, 5),
            'courses'           => array_map(static fn($c) => [
                'id'           => (int) $c['id'],
                'title'        => $c['title'],
                'partner_name' => $c['partner_name'],
                'category'     => $c['category'],
                'level'        => $c['level'],
                'price'        => (float) $c['price'],
                'avg_rating'   => (float) $c['avg_rating'],
                'thumbnail'    => $c['thumbnail'],
                'match_type'   => 'popular',
            ], pick_fallback_suggestions($all_courses, 'All', 4)),
            'suggested_courses' => [],
            'is_fallback'       => false,
        ];
    }

    // Spell-correct user query for typo resilience
    $spell       = correct_query_spelling($raw_q, $dict['words']);
    $active_term = $spell['corrected'] !== '' ? $spell['corrected'] : $norm_q;

    // 1. Score matching autocomplete keyword phrases
    $kw_scored = [];
    foreach ($dict['phrases'] as $phrase) {
        $p_norm = normalize_search_text($phrase);
        if ($p_norm === '') {
            continue;
        }
        $kw_score = 0;
        if (strpos($p_norm, $norm_q) === 0) {
            $kw_score = 120;
        } elseif (strpos($p_norm, $active_term) === 0) {
            $kw_score = 100;
        } elseif (strpos($p_norm, $norm_q) !== false) {
            $kw_score = 80;
        } elseif (strpos($p_norm, $active_term) !== false) {
            $kw_score = 65;
        } else {
            // Fuzzy check against individual words in the phrase
            foreach (tokenize_search_query($p_norm) as $pw) {
                if (strlen($active_term) >= 3 && abs(strlen($pw) - strlen($active_term)) <= 3) {
                    $d = levenshtein($active_term, $pw);
                    if ($d <= max_typo_distance(strlen($active_term))) {
                        $kw_score = max($kw_score, 48 - ($d * 8));
                    }
                }
            }
        }

        if ($kw_score > 0) {
            // Prefer concise keyword suggestions over very long course titles
            if (strlen($phrase) <= 32) {
                $kw_score += 10;
            }
            $kw_scored[] = ['text' => $phrase, 'score' => $kw_score];
        }
    }

    usort($kw_scored, static fn($a, $b) => $b['score'] <=> $a['score']);
    $keywords = [];
    foreach ($kw_scored as $item) {
        if (count($keywords) >= 6) {
            break;
        }
        $keywords[] = $item['text'];
    }

    // 2. Matching categories & partners
    $match_cats = array_values(array_filter($dict['categories'], static function ($cat) use ($norm_q, $active_term) {
        $cn = normalize_search_text($cat);
        return strpos($cn, $norm_q) !== false || strpos($cn, $active_term) !== false;
    }));
    $match_partners = array_values(array_filter($dict['partners'], static function ($par) use ($norm_q, $active_term) {
        $pn = normalize_search_text($par);
        return strpos($pn, $norm_q) !== false || strpos($pn, $active_term) !== false;
    }));

    // 3. Matching courses using the smart fuzzy search engine
    $search = search_courses_smart($pdo, [
        'q'          => $raw_q,
        'category'   => $category,
        'level'      => $level,
        'price_type' => $price_type,
        'sort'       => 'relevance',
        'page'       => 1,
        'per_page'   => 5,
    ]);

    $map_course = static fn($c) => [
        'id'           => (int) $c['id'],
        'title'        => $c['title'],
        'partner_name' => $c['partner_name'],
        'category'     => $c['category'],
        'level'        => $c['level'],
        'price'        => (float) $c['price'],
        'avg_rating'   => (float) $c['avg_rating'],
        'thumbnail'    => $c['thumbnail'],
        'match_type'   => $c['match_type'] ?? 'exact',
    ];

    $matched_courses = array_map($map_course, $search['courses']);
    $suggested       = array_map($map_course, $search['suggested_courses']);

    return [
        'success'           => true,
        'query'             => $raw_q,
        'corrected_query'   => $search['was_corrected'] ? $search['corrected_query'] : $raw_q,
        'was_corrected'     => $search['was_corrected'],
        'keywords'          => $keywords,
        'categories'        => array_slice($match_cats, 0, 4),
        'partners'          => array_slice($match_partners, 0, 4),
        'courses'           => $matched_courses,
        'suggested_courses' => $suggested,
        'is_fallback'       => ($search['match_mode'] === 'fallback'),
        'total_count'       => $search['total_count'],
    ];
}
