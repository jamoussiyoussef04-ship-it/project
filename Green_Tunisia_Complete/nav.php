<?php
// Habillage commun : style, barre du haut, menu admin, assistant et pied de page.
require_once __DIR__ . '/auth.php';
ob_start(function (string $html): string {
    if (!preg_match('/<body[^>]*>/i', $html)) return $html;
    $script = $_SERVER['SCRIPT_NAME'];
    $pos = strpos($script, '/modules/');
    $base = $pos === false ? rtrim(dirname($script), '/\\') : substr($script, 0, $pos);
    $here = substr($script, strlen($base) + 1);
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $link = function (string $url, string $label, string $class = '') use ($base, $here, $query) {
        [$path, $q] = array_pad(explode('?', $url, 2), 2, '');
        if ($path === $here && ($q === '' ? !str_contains($query, 'page=') && !str_contains($query, 'space=back') : str_contains($query, $q))) $class .= ' on';
        return '<a class="' . $class . '" href="' . htmlspecialchars("$base/$url") . '">' . $label . '</a>';
    };
    $p = 'modules/partenaires/public/index.php';
    $d = 'modules/dons/view';
    $user = !empty($_SESSION['gt_user']);
    $admin = ($_SESSION['role'] ?? '') === 'admin';
    $back = [
        'modules/articles/articles/admin/index.php' => 'Articles',
        'modules/campagnes/index.php?space=back' => 'Campagnes',
        'modules/benevoles/index.php?controller=benevole&action=liste' => 'Bénévoles',
        "$d/backoffice/liste_dons.php" => 'Dons',
        "$d/backoffice/gestion_partenaires.php" => 'Partenaires (dons)',
        "$p?page=dashboard" => 'Tableau de bord',
    ];
    $items = '';
    foreach ($back as $url => $label) $items .= $link($url, $label);
    $nav = '<nav id="gt"><a href="' . "$base/index.php" . '"><img src="' . "$base/assets/photos/logo-web.png" . '" alt="Green Tunisia"></a><span class="push"></span>'
        . $link('index.php', 'Accueil') . $link('modules/articles/articles/index.php', 'Articles')
        . $link('modules/campagnes/index.php', 'Campagnes') . $link('modules/benevoles/index.php', 'Bénévoles')
        . $link("$d/frontoffice/faire_don.php", 'Faire un don') . $link("$d/frontoffice/partenaires.php", 'Partenaires')
        . ($admin ? "<details><summary>Administration</summary><div>$items</div></details>" : '')
        . '<button type="button" title="Mode sombre" onclick="var r=document.documentElement,v=r.dataset.gt===\'dark\'?\'\':\'dark\';r.dataset.gt=v;try{localStorage.gt=v}catch(e){}">🌙</button>'
        . ($user ? $link("$p?page=logout", 'Déconnexion', 'pill') : $link('login.php', 'Connexion', 'pill')) . '</nav>';
    $adminArea = preg_match('#/(admin|backoffice)/#', $script) || str_contains($query, 'space=back');
    $side = $admin && $adminArea && !str_contains($html, 'sidebar-wrapper');
    if ($side) $nav .= '<aside id="gt-side">' . $items . '</aside>';
    $end = ($user ? '<a id="gt-chat" title="Assistant" href="' . "$base/$p?page=chatbot" . '">💬</a>' : '') . '<footer class="gt-foot">© ' . date('Y') . ' Green Tunisia</footer>';
    $head = '<link rel="stylesheet" href="' . "$base/assets/theme.css" . '"><script>try{document.documentElement.dataset.gt=localStorage.gt||""}catch(e){}</script>';
    $html = str_ireplace('</head>', "$head</head>", $html);
    $html = preg_replace_callback('/<body([^>]*)>/i', function ($m) use ($nav, $side) {
        $tag = $m[0];
        if ($side) $tag = str_contains($tag, 'class="') ? str_replace('class="', 'class="gt-side ', $tag) : '<body class="gt-side"' . $m[1] . '>';
        return $tag . $nav;
    }, $html, 1);
    return str_ireplace('</body>', "$end</body>", $html);
});
