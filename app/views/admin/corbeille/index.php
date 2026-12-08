<?php
$activePage = 'corbeille';
$pageTitle = 'Corbeille';

if (!isset($csrfToken)) {
    $csrfToken = $_SESSION['csrf_token'] ?? '';
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>Corbeille - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <a class="skip-link" href="#main">Aller au contenu</a>

    <div class="shell">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>

            <main class="main" id="main">
                <div class="page-head">
                    <div>
                        <p class="eyebrow">Administration</p>
                        <h1>Corbeille</h1>
                        <p>Consultez, restaurez ou supprimez définitivement les produits.</p>
                    </div>

                    <button type="button" id="refresh-trash">
                        Actualiser
                    </button>
                </div>

                <section class="panel">
                    <div class="panel-head">
                        <h2>Produits supprimés</h2>
                        <span id="trash-count">Chargement...</span>
                    </div>

                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th>Catégorie</th>
                                    <th>Prix</th>
                                    <th>Quantité</th>
                                    <th>Date de suppression</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="trash-table-body">
                                <tr>
                                    <td colspan="6">Chargement des produits...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <p id="trash-message" role="status" aria-live="polite"></p>
            </main>
        </div>
    </div>

    <script src="/js/admin-header.js" defer></script>
    <script src="/js/corbeille.js" defer></script>
</body>
</html>
