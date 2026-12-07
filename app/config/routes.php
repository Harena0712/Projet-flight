<?php

use app\controllers\AuthentificationController;
use app\controllers\UtilisateursController;
use app\controllers\CategorieController;
use app\controllers\MouvementController;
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

    $router->get('/', [
        AuthentificationController::class,
        'showLogin'
    ]);

    $router->get('/connexion', [
        AuthentificationController::class,
        'showLogin'
    ]);

    $router->post('/connexion', [
        AuthentificationController::class,
        'login'
    ]);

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

    $router->get('/logout', [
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

	$router->post(
		'/api/mouvements',
		[CategorieController::class, 'enregistrerMouvement']
	);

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

	$router->get('/', [ AuthentificationController::class, 'index' ]);
	$router->get('/connexion', [ AuthentificationController::class, 'showLogin' ]);
	$router->post('/connexion', [ AuthentificationController::class, 'login' ]);
	$router->get('/mot-de-passe-oublie', [ AuthentificationController::class, 'showForgotPassword' ]);
	$router->post('/mot-de-passe-oublie', [ AuthentificationController::class, 'requestPasswordReset' ]);
	$router->get('/reinitialiser-mot-de-passe', [ AuthentificationController::class, 'showResetPassword' ]);
	$router->post('/reinitialiser-mot-de-passe', [ AuthentificationController::class, 'resetPassword' ]);
	$router->get('/dashboard', [ AuthentificationController::class, 'dashboard' ]);
	$router->post('/deconnexion', [ AuthentificationController::class, 'logout' ]);
	$router->get('/utilisateurs', [ UtilisateursController::class, 'index' ]);
	$router->get('/utilisateurs/nouveau', [ UtilisateursController::class, 'create' ]);
	$router->post('/utilisateurs', [ UtilisateursController::class, 'store' ]);
	$router->get('/utilisateurs/@id:[0-9]+/modifier', [ UtilisateursController::class, 'edit' ]);
	$router->post('/utilisateurs/@id:[0-9]+', [ UtilisateursController::class, 'update' ]);
	$router->get('/utilisateurs/@id:[0-9]+', [ UtilisateursController::class, 'show' ]);

}, [ SecurityHeadersMiddleware::class ]);

	// $router->get('/', function() use ($app) {
	// 	$controller = new ApiExampleController(Flight::app());
	// 	$produits = $controller->getAll();
	// 	$app->render('accueil', ['produits' => $produits]);
	// });

	// $router->get('/', function() use ($app) {
	// 	$controller = new ApiExampleController(Flight::app());
	// 	$produits = $controller->getAll();
	// 	$app->render('accueil', ['produits' => $produits]);
	// });


	
	// $router->get('/produit/@id', function($id) use ($app) {
	// 	$controller = new ApiExampleController(Flight::app());
	// 	$produit = $controller->getById($id);
	// 	$app->render('produit', ['produit' => $produit]);
	// });
	
	// // $router->get('/', function() use ($app) {
	// // 	$app->render('welcome', [ 'message' => 'You are gonna do great things!' ]);
	// // });

	// $router->get('/hello-world/@name', function($name) {
	// 	echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	// });

	// $router->group('/api', function() use ($router) {
	// 	$router->get('/produits', [ ApiExampleController::class, 'getAll' ]);
	// 	$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
	// 	$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
	// 	$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	// });
	
