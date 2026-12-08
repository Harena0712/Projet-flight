<?php

namespace app\controllers;

use app\models\JournalActivite;
use flight\Engine;

class HistoriqueController
{
    private Engine $app;
    private JournalActivite $journal;

    private const ACTIONS = [
        'creation' => 'Création',
        'modification' => 'Modification',
        'suppression' => 'Suppression',
        'restauration' => 'Restauration',
        'suppression_definitive' => 'Suppression définitive',
        'mouvement_entree' => 'Entrée de stock',
        'mouvement_sortie' => 'Sortie de stock',
        'connexion' => 'Connexion',
        'deconnexion' => 'Déconnexion',
        'changement_mot_de_passe' => 'Changement de mot de passe',
        'reinitialisation_mot_de_passe' => 'Réinitialisation du mot de passe',
        'preferences' => 'Paramètres',
    ];

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->journal = new JournalActivite($app->db());
    }

    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (($_SESSION['auth_user']['role'] ?? '') !== 'admin') {
            $_SESSION['auth_error'] = 'Cette page est réservée aux administrateurs.';
            $this->app->redirect('/dashboard');
            return;
        }

        $filterError = null;
        $search = $_GET['search'] ?? '';
        if (!is_string($search)) {
            $search = '';
            $filterError = 'La recherche saisie est invalide.';
        } else {
            $search = trim($search);
            if (strlen($search) > 100) {
                $search = substr($search, 0, 100);
                $filterError = 'La recherche ne peut pas dépasser 100 caractères.';
            }
        }

        $action = $_GET['action'] ?? '';
        if (!is_string($action) || ($action !== '' && !isset(self::ACTIONS[$action]))) {
            $action = '';
            $filterError = 'Le type d’action sélectionné est invalide.';
        }

        $pageValue = $_GET['page'] ?? '1';
        $page = is_string($pageValue) ? filter_var($pageValue, FILTER_VALIDATE_INT) : false;
        if ($page === false || $page < 1) {
            $page = 1;
            $filterError = 'Le numéro de page est invalide.';
        }

        $pagination = $this->journal->getPaginated($search, $action, $page, 20);
        $this->app->render('admin/historique/index', [
            'actions' => $pagination['actions'],
            'totalActions' => $pagination['totalActions'],
            'totalPages' => $pagination['totalPages'],
            'currentPage' => $pagination['currentPage'],
            'search' => $search,
            'actionFilter' => $action,
            'actionLabels' => self::ACTIONS,
            'filterError' => $filterError,
            'activePage' => 'historique',
            'pageTitle' => 'Historique des actions',
            'breadcrumbs' => [['label' => 'Historique des actions']],
        ]);
    }
}
