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

    <meta name="csrf-token"
          content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <title>Corbeille - EasyStock</title>

    <link rel="stylesheet" href="/css/style.css">
</head>

<body class="admin-corbeille-page">

    <a class="skip-link" href="#main">Aller au contenu</a>

    <div class="shell">

        <!-- Sidebar -->
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="content">

            <!-- Header -->
            <?php include __DIR__ . '/../partials/header.php'; ?>

            <main class="main" id="main">

                <!-- En-tête de page -->
                <div class="page-head">
                    <div>
                        <p class="eyebrow">Administration</p>

                        <h1>Corbeille</h1>

                        <p>
                            Consultez, recherchez et gérez les produits supprimés.
                            Vous pouvez les restaurer ou les supprimer définitivement.
                        </p>
                    </div>

                    <button type="button" id="refresh-trash">
                        Actualiser
                    </button>
                </div>

                <!-- Tableau de la corbeille -->
                <section class="panel">

                    <div class="panel-head">
                        <h2>Produits supprimés</h2>

                        <span id="trash-count">
                            Chargement...
                        </span>
                    </div>

                    <!-- Filtres et recherche -->
                    <div class="trash-filters">

                        <div class="trash-search">
                            <label for="trash-search">
                                Rechercher un produit
                            </label>

                            <input
                                type="search"
                                id="trash-search"
                                placeholder="Nom, description ou catégorie..."
                                autocomplete="off"
                            >
                        </div>

                        <div class="trash-limit">
                            <label for="trash-limit">
                                Nombre de produits
                            </label>

                            <select id="trash-limit">
                                <option value="5">5 par page</option>
                                <option value="10">10 par page</option>
                                <option value="20">20 par page</option>
                                <option value="50">50 par page</option>
                            </select>
                        </div>

                    </div>

                    <!-- Tableau -->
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
                                    <td colspan="6">
                                        Chargement des produits...
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                    </div>

                    <!-- Pagination -->
                    <div class="trash-pagination">

                        <button
                            type="button"
                            id="trash-prev"
                            disabled
                        >
                            &larr; Précédent
                        </button>

                        <span id="trash-page-info">
                            Page 1 / 1
                        </span>

                        <button
                            type="button"
                            id="trash-next"
                            disabled
                        >
                            Suivant &rarr;
                        </button>

                    </div>

                </section>

                <!-- Messages -->
                <p
                    id="trash-message"
                    role="status"
                    aria-live="polite"
                ></p>

            </main>

        </div>

    </div>

    <!-- Scripts -->
    <script src="/js/admin-header.js" defer></script>
    <script src="/js/corbeille.js" defer></script>

</body>
</html>
