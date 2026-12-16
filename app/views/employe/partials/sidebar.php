<aside class="rail">
    <a class="brand" href="/dashboard">
        <span class="mark"><span class="auth-brand-icon" aria-hidden="true">E</span></span>
        EasyStock
    </a>
    <div>
        <p class="eyebrow">Opérations</p>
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
            <a href="/mouvements" <?= ($activePage ?? '') === 'mouvements' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 6v6l4 3" />
                </svg>
                <span>Mouvements</span>
            </a>
            <a href="/employe/commandes" <?= ($activePage ?? '') === 'commandes-clients' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5" />
                </svg>
                <span>Mes commandes clients</span>
                <?php if ((int) ($pendingClientOrdersCount ?? 0) > 0): ?>
                    <span class="rail-badge" aria-label="<?= (int) $pendingClientOrdersCount ?> commande<?= (int) $pendingClientOrdersCount === 1 ? '' : 's' ?> à traiter"><?= (int) $pendingClientOrdersCount ?></span>
                <?php endif; ?>
            </a>
            <a href="/profil" <?= ($activePage ?? '') === 'profil' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                </svg>
                <span>Mon profil</span>
            </a>
        </nav>
    </div>
    <div class="rail-foot">
        <strong><?= htmlspecialchars((string) ($_SESSION['auth_user']['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
        Employé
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
