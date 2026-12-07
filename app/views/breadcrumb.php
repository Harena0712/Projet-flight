<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="/dashboard">Accueil</a>
    <?php foreach ($breadcrumbs as $index => $breadcrumb): ?>
        <span aria-hidden="true">/</span>
        <?php if (isset($breadcrumb['url']) && $index < count($breadcrumbs) - 1): ?>
            <a href="<?= htmlspecialchars($breadcrumb['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($breadcrumb['label'], ENT_QUOTES, 'UTF-8') ?></a>
        <?php else: ?>
            <span aria-current="page"><?= htmlspecialchars($breadcrumb['label'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
