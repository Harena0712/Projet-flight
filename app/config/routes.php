<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthentificationController;
use app\controllers\UtilisateursController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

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
	
}, [ SecurityHeadersMiddleware::class ]);