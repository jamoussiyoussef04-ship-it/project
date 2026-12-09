<?php
// Fonctions utilitaires du Back Office (session, messages flash, CSRF, URLs).
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Échappe une valeur pour l'affichage HTML (protection XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Construit une URL du Back Office : url('articles', ['categorie' => 2]). */
function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Message affiché une seule fois après une redirection. */
function flash(string $type, string $message): void
{
    $_SESSION['flash_articles'][] = ['type' => $type, 'msg' => $message];
}

function get_flash(): array
{
    $messages = $_SESSION['flash_articles'] ?? [];
    unset($_SESSION['flash_articles']);
    return $messages;
}

/** Protection CSRF pour tous les formulaires POST. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/** Date AAAA-MM-JJ -> JJ/MM/AAAA. */
function fdate(?string $date): string
{
    $d = $date ? DateTime::createFromFormat('Y-m-d', substr($date, 0, 10)) : false;
    return $d ? $d->format('d/m/Y') : '';
}

/** Texte coupé à $max caractères. */
function excerpt(?string $text, int $max = 80): string
{
    $text = trim((string) $text);
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max) . '…' : $text;
}

/** URL d'une image d'article si le fichier existe, sinon null (évite l'icône cassée). */
function image_url(?string $image, string $webBase = '../public/images/'): ?string
{
    if (!$image) {
        return null;
    }
    $file = basename($image);
    return is_file(__DIR__ . '/../public/images/' . $file) ? $webBase . rawurlencode($file) : null;
}

/** Étoiles en lecture seule (note arrondie). */
function stars(float $note): string
{
    $n = (int) round($note);
    return '<span class="stars" title="' . number_format($note, 1) . '/5">'
        . str_repeat('★', $n) . '<span>' . str_repeat('★', 5 - $n) . '</span></span>';
}

/** Temps de lecture estimé (environ 200 mots par minute). */
function reading_time(string $text): int
{
    return max(1, (int) ceil(count(preg_split('/\s+/u', trim($text))) / 200));
}

/** Identifiant anonyme du visiteur (cookie d'un an) pour les avis. */
function visitor_id(): string
{
    $id = $_COOKIE['gt_visiteur'] ?? '';
    if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/', $id)) {
        $id = bin2hex(random_bytes(16));
        setcookie('gt_visiteur', $id, ['expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        $_COOKIE['gt_visiteur'] = $id;
    }
    return $id;
}
