<?php
$productId = (int) $product['id'];
$paginationFilters = array_filter(
    $filters,
    static fn(string $value): bool => $value !== ''
);
$previousUrl = '/stock/' . $productId . '/historique?' . http_build_query(
    $paginationFilters + ['page' => max(1, $pagination['page'] - 1)]
);
$nextUrl = '/stock/' . $productId . '/historique?' . http_build_query(
    $paginationFilters + ['page' => $pagination['page'] + 1]
);
$formatMovementDate = static function (string $value): string {
    $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);

    return $date === false ? $value : $date->format('d/m/Y H:i');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Historique de <?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?> - EasyStock</title>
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
                        <p class="eyebrow">Détail du stock</p>
                        <h1>Historique des mouvements</h1>
                        <p><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?> —
                            <?= htmlspecialchars((string) ($product['description'] ?? 'Aucune description'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="actions">
                        <a class="button" href="/stock">Retour au stock</a>
                    </div>
                </div>

                <section class="panel" aria-labelledby="product-history-title">
                    <div class="panel-head">
                        <h2 id="product-history-title">
                            <?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <span class="tag <?= (int) $product['quantite'] === 0 ? 'red' : ((int) $product['quantite'] <= (int) $product['seuil_minimum'] ? 'amber' : 'green') ?>">
                            Stock actuel : <?= number_format((int) $product['quantite'], 0, ',', ' ') ?>
                        </span>
                    </div>

                    <?php if ($filterError !== null): ?>
                        <div class="pad">
                            <p class="auth-error" role="alert">
                                <?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <form method="get" class="toolbar" aria-label="Filtrer et trier l’historique">
                        <div class="field">
                            <label for="history-type">Type de mouvement</label>
                            <select id="history-type" name="type">
                                <option value="" <?= $filters['type'] === '' ? 'selected' : '' ?>>Tous</option>
                                <option value="entree" <?= $filters['type'] === 'entree' ? 'selected' : '' ?>>Entrées</option>
                                <option value="sortie" <?= $filters['type'] === 'sortie' ? 'selected' : '' ?>>Sorties</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="history-start">Du</label>
                            <input id="history-start" type="date" name="date_debut"
                                value="<?= htmlspecialchars($filters['date_debut'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="field">
                            <label for="history-end">Au</label>
                            <input id="history-end" type="date" name="date_fin"
                                value="<?= htmlspecialchars($filters['date_fin'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="field">
                            <label for="history-sort">Trier par</label>
                            <select id="history-sort" name="tri">
                                <option value="date" <?= $filters['tri'] === 'date' ? 'selected' : '' ?>>Date</option>
                                <option value="type" <?= $filters['tri'] === 'type' ? 'selected' : '' ?>>Type</option>
                                <option value="quantite" <?= $filters['tri'] === 'quantite' ? 'selected' : '' ?>>Quantité</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="history-order">Ordre</label>
                            <select id="history-order" name="ordre">
                                <option value="desc" <?= $filters['ordre'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                                <option value="asc" <?= $filters['ordre'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
                            </select>
                        </div>
                        <div class="actions">
                            <button class="button primary" type="submit">Appliquer</button>
                            <a class="button" href="/stock/<?= $productId ?>/historique">Effacer</a>
                        </div>
                    </form>

                    <div class="table-scroll" tabindex="0" role="region" aria-label="Historique des mouvements du produit">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Référence</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Type</th>
                                    <th scope="col">Quantité</th>
                                    <th scope="col">Stock après</th>
                                    <th scope="col">Commentaire</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($mouvements === []): ?>
                                    <tr>
                                        <td colspan="6" class="empty">
                                            <?= $filterError === null ? 'Aucun mouvement ne correspond à ces filtres.' : 'Corrigez les filtres pour afficher l’historique.' ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($mouvements as $mouvement): ?>
                                        <tr>
                                            <td><strong>MVT-<?= str_pad((string) $mouvement['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                                            <td><?= htmlspecialchars($formatMovementDate((string) $mouvement['date_mouvement']), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <span class="tag <?= $mouvement['type'] === 'entree' ? 'green' : 'red' ?>">
                                                    <?= $mouvement['type'] === 'entree' ? 'Entrée' : 'Sortie' ?>
                                                </span>
                                            </td>
                                            <td><?= $mouvement['type'] === 'entree' ? '+' : '−' ?><?= number_format((int) $mouvement['quantite'], 0, ',', ' ') ?></td>
                                            <td><?= number_format((int) $mouvement['reste'], 0, ',', ' ') ?></td>
                                            <td><?= htmlspecialchars((string) ($mouvement['commentaire'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="table-foot">
                        <span>
                            <?= $pagination['total'] ?> mouvement<?= $pagination['total'] === 1 ? '' : 's' ?>
                            <?php if ($pagination['total'] > 0): ?>
                                — Page <?= $pagination['page'] ?> / <?= $pagination['totalPages'] ?>
                            <?php endif; ?>
                        </span>
                        <div class="actions">
                            <?php if ($pagination['page'] > 1): ?>
                                <a class="button" href="<?= htmlspecialchars($previousUrl, ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
                            <?php else: ?>
                                <span class="button" aria-disabled="true">Précédent</span>
                            <?php endif; ?>
                            <?php if ($pagination['page'] < $pagination['totalPages']): ?>
                                <a class="button" href="<?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
                            <?php else: ?>
                                <span class="button" aria-disabled="true">Suivant</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
