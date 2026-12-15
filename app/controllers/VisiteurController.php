<?php

namespace app\controllers;

use app\models\Categorie;
use app\models\Client;
use app\models\CommandeClient;
use app\models\CommandeClientLigne;
use app\models\JournalActivite;
use app\models\Produit;
use flight\Engine;
use PDO;

class VisiteurController
{
    private Engine $app;
    private PDO $db;
    private Produit $produits;
    private Categorie $categories;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->db = $app->db();
        $this->produits = new Produit($this->db);
        $this->categories = new Categorie($this->db);
        $this->startSession();
    }

    public function index(): void
    {
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';
        $pageValue = $_GET['page'] ?? '1';
        $sort = $_GET['sort'] ?? 'nom';
        $direction = $_GET['direction'] ?? 'asc';
        $error = null;

        if (!is_string($search) || strlen($search) > 100) {
            $search = '';
            $error = 'La recherche est invalide.';
        } else {
            $search = trim($search);
        }
        $categoryId = null;
        if ($category !== '') {
            $categoryId = is_string($category) ? filter_var($category, FILTER_VALIDATE_INT) : false;
            if ($categoryId === false || $categoryId < 1 || $this->categories->getById((int) $categoryId) === null) {
                $categoryId = null;
                $error = 'La catégorie sélectionnée est invalide.';
            }
        }
        $page = is_string($pageValue) ? filter_var($pageValue, FILTER_VALIDATE_INT) : false;
        if ($page === false || $page < 1) {
            $page = 1;
            $error = 'La page sélectionnée est invalide.';
        }
        if (!is_string($sort) || !in_array($sort, ['nom', 'prix', 'quantite'], true)) {
            $sort = 'nom';
            $error = 'Le tri sélectionné est invalide.';
        }
        if (!is_string($direction) || !in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
            $error = 'Le sens du tri est invalide.';
        }

        $total = $this->produits->count($search, $categoryId);
        $perPage = 12;
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min((int) $page, $totalPages);
        $this->app->render('public/catalogue', [
            'products' => $this->produits->getPagination(
                $perPage,
                ($page - 1) * $perPage,
                $search,
                $categoryId,
                '',
                $sort,
                $direction
            ),
            'categories' => $this->categories->getAll(),
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
            'direction' => $direction,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalProducts' => $total,
            'error' => $error,
            'cartCount' => array_sum($this->cart()),
        ]);
    }

    public function showProduct(string $id): void
    {
        $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $product = $productId === false ? null : $this->produits->getDetailsById((int) $productId);
        if ($product === null) {
            $this->app->response()->status(404);
            $this->app->render('public/produit', [
                'product' => null,
                'error' => 'Ce produit n’existe pas ou n’est plus disponible.',
                'csrfToken' => $this->csrfToken(),
                'cartCount' => array_sum($this->cart()),
            ]);
            return;
        }

        $this->app->render('public/produit', [
            'product' => $product,
            'error' => $_SESSION['store_error'] ?? null,
            'csrfToken' => $this->csrfToken(),
            'cartCount' => array_sum($this->cart()),
        ]);
        unset($_SESSION['store_error']);
    }

    public function addToCart(string $id): void
    {
        $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$this->hasValidCsrfToken() || $productId === false || $quantity === false) {
            $_SESSION['store_error'] = 'La sélection est invalide ou votre session a expiré.';
            $this->app->redirect('/boutique');
            return;
        }

        $product = $this->produits->getDetailsById((int) $productId);
        $cart = $this->cart();
        $alreadySelected = $cart[(int) $productId] ?? 0;
        $available = $product === null ? 0 : $this->availableQuantity($product);
        if (
            $product === null
            || $available < 1
            || $alreadySelected + (int) $quantity > $available
        ) {
            $_SESSION['store_error'] = 'La quantité demandée dépasse le stock disponible.';
            $this->app->redirect('/boutique/produit/' . (int) $productId);
            return;
        }

        $cart[(int) $productId] = $alreadySelected + (int) $quantity;
        $_SESSION['panier'] = $cart;
        $_SESSION['store_notice'] = 'Le produit a été ajouté au panier.';
        $this->app->redirect('/panier');
    }

    public function showCart(): void
    {
        $this->renderCart($_SESSION['store_error'] ?? null, $_SESSION['store_notice'] ?? null);
        unset($_SESSION['store_error'], $_SESSION['store_notice']);
    }

    public function updateCart(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->renderCart('Votre session a expiré. Veuillez réessayer.');
            return;
        }
        $submitted = $_POST['quantites'] ?? null;
        if (!is_array($submitted)) {
            $this->renderCart('Les quantités transmises sont invalides.');
            return;
        }

        $cart = $this->cart();
        $updated = $cart;
        foreach ($cart as $productId => $oldQuantity) {
            $value = $submitted[(string) $productId] ?? (string) $oldQuantity;
            $quantity = is_string($value)
                ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
                : false;
            $product = $this->produits->getDetailsById((int) $productId);
            if ($quantity === false || $product === null || (int) $quantity > $this->availableQuantity($product)) {
                $this->renderCart('Une quantité est invalide ou dépasse le stock disponible.');
                return;
            }
            if ($quantity === 0) {
                unset($updated[$productId]);
            } else {
                $updated[$productId] = (int) $quantity;
            }
        }

        $_SESSION['panier'] = $updated;
        $_SESSION['store_notice'] = 'Le panier a été mis à jour.';
        $this->app->redirect('/panier');
    }

    public function removeFromCart(string $id): void
    {
        if (!$this->hasValidCsrfToken()) {
            $_SESSION['store_error'] = 'Votre session a expiré. Veuillez réessayer.';
            $this->app->redirect('/panier');
            return;
        }
        $productId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($productId !== false) {
            $cart = $this->cart();
            unset($cart[(int) $productId]);
            $_SESSION['panier'] = $cart;
        }
        $this->app->redirect('/panier');
    }

    public function showCheckout(): void
    {
        if ($this->cart() === []) {
            $this->app->redirect('/panier');
            return;
        }
        $_SESSION['checkout_nonce'] = bin2hex(random_bytes(32));
        $this->renderCheckout();
    }

    public function placeOrder(): void
    {
        $nonce = $_POST['checkout_nonce'] ?? '';
        if (
            !$this->hasValidCsrfToken()
            || !is_string($nonce)
            || !is_string($_SESSION['checkout_nonce'] ?? null)
            || !hash_equals($_SESSION['checkout_nonce'], $nonce)
        ) {
            $this->renderCheckout('Votre session a expiré. Veuillez recharger le formulaire.');
            return;
        }

        $customer = [
            'nom' => $_POST['nom'] ?? '',
            'prenom' => $_POST['prenom'] ?? '',
            'telephone' => $_POST['telephone'] ?? '',
            'adresse' => $_POST['adresse'] ?? '',
        ];
        foreach ($customer as $value) {
            if (!is_string($value)) {
                $this->renderCheckout('Veuillez saisir des coordonnées valides.');
                return;
            }
        }
        $customer = array_map('trim', $customer);
        $digits = preg_replace('/\D+/', '', $customer['telephone']);
        if (
            $customer['nom'] === ''
            || $customer['prenom'] === ''
            || strlen($customer['nom']) > 100
            || strlen($customer['prenom']) > 100
            || strlen($customer['telephone']) > 30
            || !is_string($digits)
            || strlen($digits) < 7
            || strlen($digits) > 15
            || strlen($customer['adresse']) < 5
            || strlen($customer['adresse']) > 500
        ) {
            $this->renderCheckout('Veuillez vérifier votre nom, prénom, téléphone et adresse.');
            return;
        }

        $cart = $this->cart();
        if ($cart === []) {
            $this->renderCart('Votre panier est vide.');
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $lines = [];
            foreach ($cart as $productId => $quantity) {
                $product = $this->produits->getDetailsById((int) $productId);
                if ($product === null || $quantity > $this->availableQuantity($product)) {
                    $this->db->rollBack();
                    $this->renderCart('Le stock a changé depuis votre sélection. Veuillez mettre à jour le panier.');
                    return;
                }
                $lines[] = ['product' => $product, 'quantity' => $quantity];
            }

            $clientId = (new Client($this->db))->findOrCreate(
                $customer['nom'],
                $customer['prenom'],
                $customer['telephone'],
                $customer['adresse'],
                $now
            );
            $command = new CommandeClient($this->db);
            $orderId = $command->createHeader(
                $customer['nom'],
                $customer['prenom'],
                $customer['telephone'],
                $customer['adresse'],
                $now,
                $clientId
            );
            $orderLines = new CommandeClientLigne($this->db);
            foreach ($lines as $line) {
                $product = $line['product'];
                $orderLines->create(
                    $orderId,
                    (int) $product['id'],
                    (string) $product['nom'],
                    (int) $line['quantity'],
                    (float) $product['prix']
                );
            }
            $order = $command->getById($orderId);
            if ($order === null) {
                throw new \RuntimeException('La commande créée ne peut pas être relue.');
            }
            (new JournalActivite($this->db))->record(
                'commande_client_creation',
                'commande_client',
                $orderId,
                'Nouvelle commande visiteur ' . $order['reference'] . ' enregistrée.',
                null,
                $now
            );
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        unset($_SESSION['panier'], $_SESSION['checkout_nonce']);
        $_SESSION['order_success'] = $order['reference'];
        $this->app->redirect('/commande/confirmation');
    }

    public function orderConfirmation(): void
    {
        $reference = $_SESSION['order_success'] ?? null;
        unset($_SESSION['order_success']);
        if (!is_string($reference)) {
            $this->app->redirect('/boutique');
            return;
        }
        $this->app->render('public/confirmation', ['reference' => $reference]);
    }

    private function renderCart(?string $error = null, ?string $notice = null): void
    {
        $items = [];
        $total = 0.0;
        foreach ($this->cart() as $id => $quantity) {
            $product = $this->produits->getDetailsById((int) $id);
            if ($product === null) {
                $items[] = ['product' => null, 'id' => (int) $id, 'quantity' => $quantity, 'subtotal' => 0];
                continue;
            }
            $subtotal = (float) $product['prix'] * $quantity;
            $items[] = ['product' => $product, 'id' => (int) $id, 'quantity' => $quantity, 'subtotal' => $subtotal];
            $total += $subtotal;
        }
        $this->app->render('public/panier', [
            'items' => $items,
            'total' => $total,
            'error' => $error,
            'notice' => $notice,
            'csrfToken' => $this->csrfToken(),
            'cartCount' => array_sum($this->cart()),
        ]);
    }

    private function renderCheckout(?string $error = null): void
    {
        $cart = $this->cart();
        $total = 0.0;
        $items = [];
        foreach ($cart as $id => $quantity) {
            $product = $this->produits->getDetailsById((int) $id);
            if ($product !== null) {
                $subtotal = (float) $product['prix'] * $quantity;
                $items[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => $subtotal];
                $total += $subtotal;
            }
        }
        $this->app->render('public/checkout', [
            'items' => $items,
            'total' => $total,
            'error' => $error,
            'csrfToken' => $this->csrfToken(),
            'checkoutNonce' => $_SESSION['checkout_nonce'] ?? '',
            'cartCount' => array_sum($cart),
            'input' => [
                'nom' => $_POST['nom'] ?? '',
                'prenom' => $_POST['prenom'] ?? '',
                'telephone' => $_POST['telephone'] ?? '',
                'adresse' => $_POST['adresse'] ?? '',
            ],
        ]);
    }

    private function cart(): array
    {
        $cart = $_SESSION['panier'] ?? [];
        if (!is_array($cart)) {
            return [];
        }
        $valid = [];
        foreach ($cart as $id => $quantity) {
            $productId = filter_var((string) $id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($productId !== false && is_int($quantity) && $quantity > 0) {
                $valid[(int) $productId] = $quantity;
            }
        }

        return $valid;
    }

    private function availableQuantity(array $product): int
    {
        return (int) ($product['quantite_disponible'] ?? $product['quantite'] ?? 0);
    }

    private function hasValidCsrfToken(): bool
    {
        $submitted = $_POST['csrf_token'] ?? '';
        $session = $_SESSION['csrf_token'] ?? '';

        return is_string($submitted) && is_string($session) && $session !== '' && hash_equals($session, $submitted);
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }
}
