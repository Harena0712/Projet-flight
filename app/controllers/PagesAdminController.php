<?php

namespace app\controllers;

use flight\Engine;

class PagesAdminController
{
    private Engine $app;

    private const PAGE_TITLES = [
        'categories' => 'Catégories',
        'fournisseurs' => 'Fournisseurs',
        'commandes' => 'Commandes',
        'corbeille' => 'Corbeille',
        'historique' => 'Historique',
    ];

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function show(string $page): void
    {
        if (!isset(self::PAGE_TITLES[$page])) {
            $this->renderNotFound('Cette page n’existe pas encore.');
            return;
        }

        if (!isset($_SESSION['auth_user']['id'])) {
            $this->app->redirect('/connexion');
            return;
        }

        $isAdmin = ($_SESSION['auth_user']['role'] ?? '') === 'admin';
        if (!$isAdmin && !in_array($page, ['fournisseurs'], true)) {
            $this->app->redirect('/dashboard');
            return;
        }

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->app->render('admin/' . $page . '/index', [
            'pageTitle' => self::PAGE_TITLES[$page],
            'activePage' => $page,
        ]);
    }

    private function renderNotFound(string $message): void
    {
        $isAuthenticated = isset($_SESSION['auth_user']['id']);
        if ($isAuthenticated && !isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->app->response()->status(404);
        $this->app->render('admin/404/index', [
            'isAuthenticated' => $isAuthenticated,
            'message' => $message,
        ]);
    }
}
