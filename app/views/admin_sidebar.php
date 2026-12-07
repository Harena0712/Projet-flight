<aside class="admin-sidebar">
    <a class="admin-sidebar-brand" href="/dashboard">EasyStock <span>ADMIN</span></a>
    <nav aria-label="Navigation administrateur">
        <a class="<?= $activePage === 'dashboard' ? 'is-active' : '' ?>" href="/dashboard">Tableau de bord</a>
        <button type="button" disabled>Stock</button>
        <button type="button" disabled>Catégories</button>
        <button type="button" disabled>Mouvements</button>
        <button type="button" disabled>Fournisseurs</button>
        <button type="button" disabled>Commandes</button>
        <a class="<?= $activePage === 'utilisateurs' ? 'is-active' : '' ?>" href="/utilisateurs">Utilisateurs</a>
        <button type="button" disabled>Corbeille</button>
        <button type="button" disabled>Historique</button>
        <button type="button" disabled>Mon profil</button>
    </nav>
    <form action="/deconnexion" method="post" class="admin-sidebar-logout">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Déconnexion</button>
    </form>
</aside>
