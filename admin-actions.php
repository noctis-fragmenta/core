<?php
/* AJAX endpoint for admin.php — replaces the WordPress wp_ajax_chards_admin handler.
   Contract (from the old JS): POST sub=<action> [+ fields] + csrf; replies {success, data:{...}}. */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function chards_ok(array $data = []): void {
    echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}
function chards_fail(string $msg): void {
    echo json_encode(['success' => false, 'data' => ['msg' => $msg]], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); chards_fail('POST only.'); }

require_once __DIR__ . '/config/db-connection.php';
if (!$pdo) { http_response_code(500); chards_fail('Database unavailable.'); }

if (session_status() === PHP_SESSION_NONE) session_start();

/* The CSRF token only exists in sessions that already passed chards_require_app_access('admin')
   on admin.php (app User-Agent or dev_bypass), so a valid token is the access check here.
   Re-running the helper would break dev_bypass, which isn't sent on POST requests. */
$sent = (string)($_POST['csrf'] ?? '');
$real = (string)($_SESSION['chards_admin_csrf'] ?? '');
if ($real === '' || !hash_equals($real, $sent)) { http_response_code(403); chards_fail('Session expired — reload the page.'); }

$isDev = getenv('DB_HOST') !== false;   /* Docker = dev: show real DB errors */

function in_s(string $k): string { return trim((string)($_POST[$k] ?? '')); }
function in_i(string $k): int { return (int)($_POST[$k] ?? 0); }
function in_null(string $k): ?string { $v = in_s($k); return $v === '' ? null : $v; }
function in_int_null(string $k): ?int { $v = in_s($k); return $v === '' ? null : (int)$v; }
function valid_url(string $u): bool { return (bool)filter_var($u, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $u); }

$sub = in_s('sub');

try {
    switch ($sub) {

    /* ── Story cards ── */
    case 'add_card':
    case 'edit_card':
        $name = in_s('name');
        $page = in_i('panel_page');
        $num  = in_i('panel_number');
        $img  = in_s('image_url');
        if ($name === '') chards_fail('Card name is required.');
        if ($page < 1 || $num < 1 || $num > 12) chards_fail('Panel page must be 1+ and panel number 1–12.');
        if ($sub === 'add_card' && !valid_url($img)) chards_fail('A valid image URL is required.');
        if ($img !== '' && !valid_url($img)) chards_fail('Image URL is not valid.');
        $vals = [$name, in_null('description'), in_null('flavour_text'), in_i('chapter_id'), in_i('rarity_id'),
                 in_int_null('card_number'), in_null('artist'), $page, $num, $img === '' ? null : $img];
        if ($sub === 'add_card') {
            $pdo->prepare("INSERT INTO chards_cards
                (name, description, flavour_text, chapter_id, rarity_id, card_number, artist,
                 panel_page, panel_number, image_url, card_type, is_active, is_available)
                VALUES (?,?,?,?,?,?,?,?,?,?, 'story', 1, 1)")->execute($vals);
            chards_ok(['msg' => 'Story card added.']);
        }
        $vals[] = isset($_POST['is_active']) ? 1 : 0;
        $vals[] = in_i('card_id');
        $pdo->prepare("UPDATE chards_cards SET name=?, description=?, flavour_text=?, chapter_id=?, rarity_id=?,
                card_number=?, artist=?, panel_page=?, panel_number=?, image_url=?, is_active=?
                WHERE id=? AND card_type='story'")->execute($vals);
        chards_ok(['msg' => 'Card updated.']);

    /* ── Collectibles / events (collectibles get one tier row per rarity) ── */
    case 'add_collectible':
        $type = in_s('card_type') === 'event' ? 'event' : 'collectible';
        $name = in_s('name');
        $img  = in_s('image_url');
        $rar  = in_i('rarity_id');
        if ($name === '') chards_fail('Card name is required.');
        if (!valid_url($img)) chards_fail('A valid image URL is required.');
        $pdo->beginTransaction();
        $ins = $pdo->prepare("INSERT INTO chards_cards
            (name, description, flavour_text, card_type, chapter_id, rarity_id, card_number, print_run,
             artist, image_url, base_card_id, is_active, is_available)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1)");
        $ins->execute([$name, in_null('description'), in_null('flavour_text'), $type, in_i('chapter_id'), $rar,
                       in_int_null('card_number'), in_int_null('print_run'), in_null('artist'), $img, null, 1]);
        $root = (int)$pdo->lastInsertId();
        if ($type === 'collectible') {
            $others = $pdo->prepare("SELECT id FROM chards_rarities WHERE id <> ? ORDER BY sort_order");
            $others->execute([$rar]);
            foreach ($others->fetchAll(PDO::FETCH_COLUMN) as $rid) {
                $ins->execute([$name, in_null('description'), in_null('flavour_text'), 'collectible', in_i('chapter_id'),
                               (int)$rid, null, in_int_null('print_run'), in_null('artist'), '', $root, 0]);
            }
        }
        $pdo->commit();
        chards_ok(['msg' => ucfirst($type) . ' card added.']);

    case 'update_tier':
        $img = in_s('image_url');
        if ($img !== '' && !valid_url($img)) chards_fail('Image URL is not valid.');
        $pdo->prepare("UPDATE chards_cards SET image_url=?, is_active=? WHERE id=? AND card_type='collectible'")
            ->execute([$img, isset($_POST['is_active']) ? 1 : 0, in_i('tier_id')]);
        chards_ok(['msg' => 'Tier saved.']);

    /* ── Chapters ── */
    case 'add_chapter':
        $name = in_s('chapter_name');
        if ($name === '') chards_fail('Chapter name is required.');
        $pdo->prepare("INSERT INTO chards_chapters (name, release_date, is_active) VALUES (?,?,?)")
            ->execute([$name, in_null('release_date'), isset($_POST['is_active']) ? 1 : 0]);
        chards_ok(['msg' => 'Chapter added.']);

    case 'reset_finds':
        $st = $pdo->prepare("UPDATE chards_cards SET is_available=1 WHERE chapter_id=? AND card_type='story'");
        $st->execute([in_i('reset_chapter_id')]);
        chards_ok(['msg' => $st->rowCount() . ' panel(s) reset.']);

    /* ── Fragmenta ── */
    case 'register_fragmenta':
        $uid = strtoupper(in_s('uid'));
        if (!preg_match('/^[0-9A-F]{2}(:[0-9A-F]{2}){3,9}$/', $uid)) chards_fail('UID must look like 04:A3:B2:1F.');
        $t = $pdo->prepare("SELECT COUNT(*) FROM chards_fragmenta_types WHERE id=?");
        $t->execute([in_i('type_id')]);
        if (!$t->fetchColumn()) chards_fail('Pick a valid Fragmenta type.');
        $pdo->prepare("INSERT INTO chards_fragmenta (uid, type_id) VALUES (?,?)")->execute([$uid, in_i('type_id')]);
        chards_ok(['msg' => 'Fragmenta registered.']);

    case 'toggle_fragmenta_lock':
        $id = in_i('frag_id');
        $pdo->prepare("UPDATE chards_fragmenta SET is_locked = 1 - is_locked WHERE id=?")->execute([$id]);
        $st = $pdo->prepare("SELECT is_locked FROM chards_fragmenta WHERE id=?");
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) chards_fail('Fragmenta not found.');
        chards_ok(['is_locked' => (int)$row['is_locked'] === 1]);

    case 'delete_fragmenta':
        $pdo->prepare("DELETE FROM chards_fragmenta WHERE id=?")->execute([in_i('frag_id')]);
        chards_ok();

    case 'fragmenta_log':
        $st = $pdo->prepare("SELECT pl.opened_at, u.username
            FROM chards_pack_log pl LEFT JOIN chards_users u ON u.id = pl.user_id
            WHERE pl.fragmenta_id = ? ORDER BY pl.opened_at DESC LIMIT 50");
        $st->execute([in_i('frag_id')]);
        chards_ok(['log' => $st->fetchAll()]);

    /* ── Fragmenta types ── */
    case 'add_fragmenta_type':
    case 'edit_fragmenta_type':
        $name = in_s('type_name');
        $cool = in_i('cooldown_minutes');
        $cpp  = in_i('cards_per_pack');
        $sc   = (float)($_POST['story_chance'] ?? -1);
        $minr = max(0, in_i('minimum_rarity'));
        if ($name === '') chards_fail('Type name is required.');
        if ($cool < 1) chards_fail('Cooldown must be at least 1 minute.');
        if ($cpp < 1 || $cpp > 20) chards_fail('Cards per pack must be 1–20.');
        if ($sc < 0 || $sc > 1) chards_fail('Story chance must be between 0 and 1.');
        if ($sub === 'add_fragmenta_type') {
            $pdo->prepare("INSERT INTO chards_fragmenta_types (name, cooldown_minutes, cards_per_pack, story_chance, minimum_rarity)
                           VALUES (?,?,?,?,?)")->execute([$name, $cool, $cpp, $sc, $minr]);
            chards_ok(['msg' => 'Type added.']);
        }
        $pdo->prepare("UPDATE chards_fragmenta_types SET name=?, cooldown_minutes=?, cards_per_pack=?, story_chance=?, minimum_rarity=?
                       WHERE id=?")->execute([$name, $cool, $cpp, $sc, $minr, in_i('type_id')]);
        chards_ok(['msg' => 'Type updated.']);

    case 'delete_fragmenta_type':
        $id = in_i('type_id');
        $st = $pdo->prepare("SELECT COUNT(*) FROM chards_fragmenta WHERE type_id=?");
        $st->execute([$id]);
        if ((int)$st->fetchColumn() > 0) chards_fail('Cannot delete: Fragmenta cards still use this type.');
        $pdo->prepare("DELETE FROM chards_fragmenta_types WHERE id=?")->execute([$id]);
        chards_ok();

    default:
        chards_fail('Unknown action.');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('admin-actions [' . $sub . ']: ' . $e->getMessage());
    if ($e->getCode() === '23000') chards_fail($isDev ? $e->getMessage() : 'That conflicts with an existing record (duplicate or still in use).');
    chards_fail($isDev ? 'DB error: ' . $e->getMessage() : 'Database error — see the server log.');
}
