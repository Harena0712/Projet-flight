<?php

use app\controllers\AuthentificationController;
use app\controllers\PagesAdminController;
use app\controllers\UtilisateursController;
use app\controllers\CategorieController;
use app\controllers\MouvementController;
use app\controllers\ProduitsController;
use app\controllers\ProfilController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\AuthMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// Routes publiques
$router->group('', function(Router $router) {
    $router->get('/', [AuthentificationController::class, 'showLogin']);
    $router->get('/connexion', [AuthentificationController::class, 'showLogin']);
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

    $router->get('/stock', [
        CategorieController::class,
        'showCategories'
    ]);

    $router->get('/utilisateurs', [UtilisateursController::class, 'index']);
    $router->get('/utilisateurs/nouveau', [UtilisateursController::class, 'create']);
    $router->post('/utilisateurs', [UtilisateursController::class, 'store']);
    $router->get('/utilisateurs/@id:[0-9]+/modifier', [UtilisateursController::class, 'edit']);
    $router->post('/utilisateurs/@id:[0-9]+', [UtilisateursController::class, 'update']);
    $router->get('/utilisateurs/@id:[0-9]+', [UtilisateursController::class, 'show']);

    $router->get('/produits', [ProduitsController::class, 'index']);
    $router->get('/produits/nouveau', [ProduitsController::class, 'create']);
    $router->post('/produits', [ProduitsController::class, 'store']);
    $router->get('/produits/@id:[0-9]+/modifier', [ProduitsController::class, 'edit']);
    $router->post('/produits/@id:[0-9]+/modifier', [ProduitsController::class, 'update']);
    $router->get('/produits/@id:[0-9]+', [ProduitsController::class, 'show']);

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

$placeholderPages = [
    'categories',
    'fournisseurs',
    'commandes',
    'corbeille',
    'historique',
];
$router->group('', function(Router $router) use ($app, $placeholderPages) {
    foreach ($placeholderPages as $page) {
        $router->get('/' . $page, function() use ($app, $page): void {
            (new PagesAdminController($app))->show($page);
        });
    }
}, [
    SecurityHeadersMiddleware::class,
    AuthMiddleware::class
]);
