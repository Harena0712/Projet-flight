<?php
$currentRole = $_SESSION['auth_user']['role'] ?? '';
$isAdmin = $currentRole === 'admin';
$isManager = $currentRole === 'gestionnaire';
?>
<aside class="rail">
    <a class="brand" href="/dashboard">
        <span class="mark"><span class="auth-brand-icon" aria-hidden="true">E</span></span>
        EasyStock
    </a>
    <div>
        <p class="eyebrow"><?= $isAdmin ? 'Administration' : 'Opérations' ?></p>
        <nav aria-label="Navigation principale">
            <a href="/dashboard" <?= ($activePage ?? '') === 'dashboard' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1" />
                    <rect x="14" y="3" width="7" height="7" rx="1" />
                    <rect x="3" y="14" width="7" height="7" rx="1" />
                    <rect x="14" y="14" width="7" height="7" rx="1" />
                </svg>
                <span>Tableau de bord</span>
            </a>
            <?php if ($isAdmin): ?>
                <a href="/utilisateurs" <?= ($activePage ?? '') === 'utilisateurs' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="9" cy="8" r="4" />
                        <path d="M2 21v-2a7 7 0 0 1 14 0v2M19 8v6m3-3h-6" />
                    </svg>
                    <span>Utilisateurs</span>
                </a>
                <a href="/clients" <?= ($activePage ?? '') === 'clients' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m17-9v6m3-3h-6M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                    </svg>
                    <span>Clients</span>
                </a>
                <a href="/corbeille" <?= ($activePage ?? '') === 'corbeille' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="M3 6h18M8 6V4h8v2m3 0-1 15H6L5 6m4 4v7m6-7v7" />
                    </svg>
                    <span>Corbeille</span>
                </a>
                <a href="/historique" <?= ($activePage ?? '') === 'historique' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5m4-1v5l4 2" />
                    </svg>
                    <span>Historique</span>
                </a>
                <a href="/profil" <?= ($activePage ?? '') === 'profil' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="8" r="4" />
                        <path d="M4 21a8 8 0 0 1 16 0" />
                    </svg>
                    <span>Mon profil</span>
                </a>
            <?php else: ?>
                <?php if ($isManager): ?>
                    <a href="/gestionnaire/commandes" <?= ($activePage ?? '') === 'commandes-clients' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5" />
                        </svg>
                        <span>Commandes clients</span>
                    </a>
                    <a href="/categories" <?= ($activePage ?? '') === 'categories' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <rect x="3" y="3" width="8" height="8" rx="1" />
                            <rect x="13" y="3" width="8" height="8" rx="1" />
                            <rect x="3" y="13" width="8" height="8" rx="1" />
                            <rect x="13" y="13" width="8" height="8" rx="1" />
                        </svg>
                        <span>Catégories</span>
                    </a>
                    <a href="/commandes" <?= ($activePage ?? '') === 'commandes' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5" />
                        </svg>
                        <span>Commandes reçues</span>
                    </a>
                    <a href="/fournisseurs" <?= ($activePage ?? '') === 'fournisseurs' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M3 21V8l9-5 9 5v13M3 21h18M8 21v-6h8v6M7 10h2m6 0h2m-10 3h2m6 0h2" />
                        </svg>
                        <span>Fournisseurs</span>
                    </a>
                    <a href="/clients" <?= ($activePage ?? '') === 'clients' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m17-9v6m3-3h-6M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                        </svg>
                        <span>Clients</span>
                    </a>
                    <a href="/corbeille" <?= ($activePage ?? '') === 'corbeille' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M3 6h18M8 6V4h8v2m3 0-1 15H6L5 6m4 4v7m6-7v7" />
                        </svg>
                        <span>Corbeille</span>
                    </a>
                    <a href="/historique" <?= ($activePage ?? '') === 'historique' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5m4-1v5l4 2" />
                        </svg>
                        <span>Historique</span>
                    </a>
                <?php else: ?>
                    <?php $pendingClientOrdersCount = max(0, (int) ($pendingClientOrdersCount ?? 0)); ?>
                    <a href="/employe/commandes" <?= ($activePage ?? '') === 'commandes-clients' ? 'aria-current="page"' : '' ?>>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5" />
                        </svg>
                        <span>Mes commandes clients</span>
                        <?php if ($pendingClientOrdersCount > 0): ?>
                            <span class="rail-badge" aria-label="<?= $pendingClientOrdersCount ?> commande<?= $pendingClientOrdersCount === 1 ? '' : 's' ?> à traiter"><?= $pendingClientOrdersCount ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
                <a href="/profil" <?= ($activePage ?? '') === 'profil' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="8" r="4" />
                        <path d="M4 21a8 8 0 0 1 16 0" />
                    </svg>
                    <span>Mon profil</span>
                </a>
            <?php endif; ?>
        </nav>
    </div>
    <div class="rail-foot">
        <strong><?= htmlspecialchars((string) ($_SESSION['auth_user']['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
        <?= $isAdmin ? 'Administrateur' : ($isManager ? 'Gestionnaire' : 'Employé') ?>
    </div>
    <form action="/logout" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="logout-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M10 17l5-5-5-5" />
                <path d="M15 12H3" />
                <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
            </svg>
            <span>Déconnexion</span>
        </button>
    </form>
</aside>
