<header class="store-nav">
    <a class="store-brand" href="/boutique">EasyStock <span>Produits</span></a>
    <nav aria-label="Navigation principale">
        <a href="/boutique">Boutique</a>
        <a class="store-cart-link" href="/panier">Panier <span><?= (int) ($cartCount ?? 0) ?></span></a>
        <a href="/connexion">Espace équipe</a>
    </nav>
</header>
