<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clients - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <div class="shell">
        <?php $activePage = 'clients'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading"><div><p class="auth-eyebrow">Administration</p><h1>Clients</h1></div></div>
                <?php if (!empty($inputError)): ?><p class="auth-error" role="alert"><?= htmlspecialchars($inputError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if (!empty($notice)): ?><p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <section class="data-card">
                    <form class="users-toolbar" action="/clients" method="get">
                        <div class="users-search"><label for="client-search">Recherche</label><input id="client-search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, prénom ou téléphone"></div>
                        <button class="button-primary users-filter-submit" type="submit">Rechercher</button>
                    </form>
                    <div class="table-scroll">
                        <table class="users-table">
                            <thead><tr><th>Client</th><th>Téléphone</th><th>Commandes</th><th>Inscrit le</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php if ($clients === []): ?>
                                    <tr><td class="empty-state" colspan="5">Aucun client enregistré.</td></tr>
                                <?php else: foreach ($clients as $client): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= (int) $client['commandes_count'] ?></td>
                                        <td><?= htmlspecialchars((string) $client['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><a href="/clients/<?= (int) $client['id'] ?>">Détail</a></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <nav class="pagination" aria-label="Pagination">
                            <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                                <a href="/clients?<?= http_build_query(['search' => $search, 'page' => $page]) ?>" <?= $page === (int) $currentPage ? 'aria-current="page"' : '' ?>><?= $page ?></a>
                            <?php endfor; ?>
                        </nav>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
