<?php

use app\controllers\AuthentificationController;
use app\controllers\administrateur\UtilisateursController;
use app\controllers\administrateur\ClientsController;
use app\controllers\administrateur\FournisseurController;
use app\controllers\administrateur\HistoriqueController;
use app\controllers\CategorieController;
use app\controllers\MouvementController;
use app\controllers\CommandeController;
use app\controllers\ProfilController;
use app\controllers\VisiteurController;
use app\controllers\gestionaire\CommandesClientsController as GestionnaireCommandesClientsController;
use app\controllers\employe\CommandesClientsController as EmployeCommandesClientsController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\AuthMiddleware;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// Routes publiques
$router->group('', function(Router $router) {
    $router->get('/', [VisiteurController::class, 'index']);
    $router->get('/boutique', [VisiteurController::class, 'index']);
    $router->get('/boutique/produit/@id:[0-9]+', [VisiteurController::class, 'showProduct']);
    $router->post('/boutique/produit/@id:[0-9]+/ajouter', [VisiteurController::class, 'addToCart']);
    $router->get('/panier', [VisiteurController::class, 'showCart']);
    $router->post('/panier/mettre-a-jour', [VisiteurController::class, 'updateCart']);
    $router->post('/panier/supprimer/@id:[0-9]+', [VisiteurController::class, 'removeFromCart']);
    $router->get('/commande/coordonnees', [VisiteurController::class, 'showCheckout']);
    $router->post('/commande/valider', [VisiteurController::class, 'placeOrder']);
    $router->get('/commande/confirmation', [VisiteurController::class, 'orderConfirmation']);
    $router->get('/connexion', [AuthentificationController::class, 'showLogin']);
    $router->get('/inscription', [AuthentificationController::class, 'showRegistration']);
    $router->post('/inscription', [AuthentificationController::class, 'register']);
    $router->get('/verification-email', [AuthentificationController::class, 'verifyEmail']);
    $router->get('/verification-email/renvoyer', [AuthentificationController::class, 'showResendVerification']);
    $router->post('/verification-email/renvoyer', [AuthentificationController::class, 'resendVerification']);
    $router->post('/connexion', [AuthentificationController::class, 'login']);
    $router->get('/mot-de-passe-oublie', [AuthentificationController::class, 'showForgotPassword']);
    $router->post('/mot-de-passe-oublie', [AuthentificationController::class, 'requestPasswordReset']);
    $router->get('/reinitialiser-mot-de-passe', [AuthentificationController::class, 'showResetPassword']);
    $router->post('/reinitialiser-mot-de-passe', [AuthentificationController::class, 'resetPassword']);

}, [SecurityHeadersMiddleware::class]);

// Routes protégées
$router->group('', function(Router $router) {

    $router->get('/dashboard', [
        AuthentificationController::class,
        'dashboard'
    ]);
    $router->get('/historique', [HistoriqueController::class, 'index']);

    $router->get('/api/dashboard', [
        AuthentificationController::class,
        'getDashboardData'
    ]);

    $router->get('/stock', [
        CategorieController::class,
        'showCategories'
    ]);
    $router->get('/stock/@id:[0-9]+/historique', [
        MouvementController::class,
        'showProductHistory'
    ]);

    $router->get('/categories', [CategorieController::class, 'index']);
    $router->get('/categories/nouveau', [CategorieController::class, 'createCategory']);
    $router->post('/categories', [CategorieController::class, 'storeCategory']);
    $router->get('/categories/@id:[0-9]+/modifier', [CategorieController::class, 'editCategory']);
    $router->post('/categories/@id:[0-9]+', [CategorieController::class, 'updateCategory']);

    $router->get('/fournisseurs', [FournisseurController::class, 'index']);
    $router->post('/fournisseurs', [FournisseurController::class, 'store']);

    $router->get('/commandes', [CommandeController::class, 'index']);
    $router->get('/commandes/nouvelle', [CommandeController::class, 'create']);
    $router->post('/commandes', [CommandeController::class, 'store']);
    $router->get('/commandes/@id:[0-9]+', [CommandeController::class, 'show']);

    $router->get('/gestionnaire/commandes', [GestionnaireCommandesClientsController::class, 'index']);
    $router->get('/gestionnaire/commandes/@id:[0-9]+', [GestionnaireCommandesClientsController::class, 'show']);
    $router->post('/gestionnaire/commandes/@id:[0-9]+/attribuer', [GestionnaireCommandesClientsController::class, 'assign']);

    $router->get('/employe/commandes', [EmployeCommandesClientsController::class, 'index']);
    $router->get('/employe/commandes/@id:[0-9]+', [EmployeCommandesClientsController::class, 'show']);
    $router->post('/employe/commandes/@id:[0-9]+/commencer', [EmployeCommandesClientsController::class, 'startPreparation']);
    $router->post('/employe/commandes/@id:[0-9]+/traiter', [EmployeCommandesClientsController::class, 'process']);

    $router->get('/utilisateurs', [UtilisateursController::class, 'index']);
    $router->get('/clients', [ClientsController::class, 'index']);
    $router->get('/clients/@id:[0-9]+', [ClientsController::class, 'show']);
    $router->post('/clients/@id:[0-9]+/archiver', [ClientsController::class, 'delete']);
    $router->get('/utilisateurs/nouveau', [UtilisateursController::class, 'create']);
    $router->post('/utilisateurs', [UtilisateursController::class, 'store']);
    $router->get('/utilisateurs/@id:[0-9]+/modifier', [UtilisateursController::class, 'edit']);
    $router->post('/utilisateurs/@id:[0-9]+', [UtilisateursController::class, 'update']);
    $router->get('/utilisateurs/@id:[0-9]+', [UtilisateursController::class, 'show']);

    $router->get('/profil', [ProfilController::class, 'show']);
    $router->post('/profil/informations', [ProfilController::class, 'updateProfile']);
    $router->post('/profil/parametres', [ProfilController::class, 'updatePreferences']);
    $router->post('/profil/mot-de-passe', [ProfilController::class, 'changePassword']);

    $router->post('/logout', [
        AuthentificationController::class,
        'logout'
    ]);

	$router->get('/api/produits', [
		CategorieController::class, 
		'listProduit'
	]);

	$router->get('/api/categories', [
		CategorieController::class, 
		'listCategories'
	]);

	$router->post('/api/produits', [
		CategorieController::class, 
		'createProduit'
	]);

	$router->post('/api/produits/modifier', [
		CategorieController::class,
		'updateProduit'
	]);

	$router->post('/api/produits/supprimer', [
		CategorieController::class,
		'deleteProduit'
	]);


    // Corbeille : page et API
    $router->get('/corbeille', [
        CategorieController::class,
        'showCorbeille'
    ]);

    $router->get('/api/corbeille', [
        CategorieController::class,
        'listCorbeille'
    ]);

    $router->post('/api/corbeille/restaurer', [
        CategorieController::class,
        'restaurerProduit'
    ]);

    $router->post('/api/corbeille/supprimer-definitivement', [
        CategorieController::class,
        'supprimerDefinitivementProduit'
    ]);


	$router->get(
		'/mouvements',
		[MouvementController::class, 'showMouvement']
	);

	$router->get(
		'/api/mouvements',
		[MouvementController::class, 'listMouvements']
	);

	$router->post(
		'/api/mouvements',
		[MouvementController::class, 'enregistrerMouvement']
	);

}, [
    SecurityHeadersMiddleware::class,
    AuthMiddleware::class
]);
