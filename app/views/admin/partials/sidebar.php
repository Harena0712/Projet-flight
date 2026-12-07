<?php $isAdmin = ($_SESSION['auth_user']['role'] ?? '') === 'admin'; ?>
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
            <a href="/stock" <?= ($activePage ?? '') === 'stock' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="m3 7 9-5 9 5v10l-9 5-9-5ZM3 7l9 5 9-5M12 12v10M7 4.8l10 5.5" />
                </svg>
                <span>Stock</span>
            </a>
            <a href="/produits" <?= ($activePage ?? '') === 'produits' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="m12 2 9 5v10l-9 5-9-5V7l9-5Z" />
                    <path d="m3.3 7 8.7 5 8.7-5M12 12v10M8 4.3l8.7 5" />
                </svg>
                <span>Gestion des produits</span>
            </a>
            <?php if ($isAdmin): ?>
                <a href="/categories" <?= ($activePage ?? '') === 'categories' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <rect x="3" y="3" width="8" height="8" rx="1" />
                        <rect x="13" y="3" width="8" height="8" rx="1" />
                        <rect x="3" y="13" width="8" height="8" rx="1" />
                        <rect x="13" y="13" width="8" height="8" rx="1" />
                    </svg>
                    <span>Catégories</span>
                </a>
            <?php endif; ?>
            <a href="/mouvements" <?= ($activePage ?? '') === 'mouvements' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 6v6l4 3" />
                </svg>
                <span>Mouvements</span>
            </a>
            <?php if ($isAdmin): ?>
                <a href="/fournisseurs" <?= ($activePage ?? '') === 'fournisseurs' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="8" r="4" />
                        <path d="M4 22v-3a8 8 0 0 1 16 0v3" />
                    </svg>
                    <span>Fournisseurs</span>
                </a>
                <a href="/commandes" <?= ($activePage ?? '') === 'commandes' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1" />
                    </svg>
                    <span>Commandes</span>
                </a>
                <a href="/utilisateurs" <?= ($activePage ?? '') === 'utilisateurs' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="9" cy="8" r="4" />
                        <path d="M2 21v-2a7 7 0 0 1 14 0v2M19 8v6m3-3h-6" />
                    </svg>
                    <span>Utilisateurs</span>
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
                <a href="/fournisseurs" <?= ($activePage ?? '') === 'fournisseurs' ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="8" r="4" />
                        <path d="M4 22v-3a8 8 0 0 1 16 0v3" />
                    </svg>
                    <span>Fournisseurs</span>
                </a>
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
        <?= $isAdmin ? 'Administrateur' : 'Employé' ?>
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
