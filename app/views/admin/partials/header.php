<?php
$headerUser = $_SESSION['auth_user'] ?? [];
$headerEmail = is_string($headerUser['email'] ?? null) ? $headerUser['email'] : '';
$headerName = trim((string) ($headerUser['prenom'] ?? '') . ' ' . (string) ($headerUser['nom'] ?? ''));
$headerIdentity = $headerName !== '' ? $headerName : ($headerEmail !== '' ? $headerEmail : 'Visiteur');
$initialSource = $headerName !== ''
    ? $headerName
    : (explode('@', $headerEmail, 2)[0] ?? '');
$initialParts = preg_split('/[\s._-]+/u', trim($initialSource), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$headerInitials = '';
foreach (array_slice($initialParts, 0, 2) as $initialPart) {
    $character = function_exists('mb_substr') ? mb_substr($initialPart, 0, 1, 'UTF-8') : substr($initialPart, 0, 1);
    $headerInitials .= function_exists('mb_strtoupper') ? mb_strtoupper($character, 'UTF-8') : strtoupper($character);
}
$headerInitials = $headerInitials !== '' ? $headerInitials : 'U';

$breadcrumbLabels = [
    'dashboard' => 'Tableau de bord',
    'stock' => 'Stock',
    'mouvements' => 'Mouvements',
    'commandes' => 'Commandes reçues',
    'categories' => 'Catégories',
    'fournisseurs' => 'Fournisseurs',
    'utilisateurs' => 'Utilisateurs',
    'corbeille' => 'Corbeille',
    'historique' => 'Historique',
    'profil' => 'Mon profil',
    'not-found' => 'Page introuvable',
];
if (!isset($breadcrumbs) || !is_array($breadcrumbs) || $breadcrumbs === []) {
    $pageKey = $activePage ?? '';
    $currentLabel = $pageTitle ?? $breadcrumbLabels[$pageKey] ?? 'Page';
    $breadcrumbs = [['label' => $currentLabel]];
}
?>
<header class="topbar">
    <div class="trail"><?php include __DIR__ . '/../../breadcrumb.php'; ?></div>
    <div class="top-actions">
        <button class="history-back-button" type="button" data-history-back
            data-history-fallback="<?= $headerEmail !== '' ? '/dashboard' : '/connexion' ?>">
            Retour
        </button>
        <?php if ($headerEmail !== ''): ?>
            <span class="header-identity"><?= htmlspecialchars($headerEmail, ENT_QUOTES, 'UTF-8') ?></span>
            <button id="theme" type="button" aria-pressed="false">Mode sombre</button>
            <span class="avatar" aria-label="<?= htmlspecialchars($headerIdentity, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($headerInitials, ENT_QUOTES, 'UTF-8') ?></span>
        <?php else: ?>
            <a class="header-login" href="/connexion">Connexion</a>
        <?php endif; ?>
    </div>
</header>
<script src="/js/admin-header.js" defer></script>
<script src="/js/history-back.js" defer></script>
