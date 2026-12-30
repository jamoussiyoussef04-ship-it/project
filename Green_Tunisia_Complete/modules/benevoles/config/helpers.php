<?php

// Echappe une valeur avant de l'afficher en HTML (protection contre le XSS)
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

// Construit une URL du routeur, exemple : url('benevole', 'modifier', ['id' => 3])
function url(string $controller, string $action, array $params = []): string
{
    return 'index.php?' . http_build_query(array_merge(['controller' => $controller, 'action' => $action], $params));
}

// Indique si l'utilisateur connecte est un administrateur
function estAdmin(): bool
{
    return !empty($_SESSION['benevole_id']) && ($_SESSION['role'] ?? '') === 'admin';
}

// Formate une date AAAA-MM-JJ en JJ/MM/AAAA pour l'affichage
function dateFr(string $date): string
{
    return date('d/m/Y', strtotime($date));
}
