<?php

namespace app\middlewares;

class RoleMiddleware
{
    private array $rolesAutorises;

    public function __construct(array $rolesAutorises)
    {
        $this->rolesAutorises = $rolesAutorises;
    }

    public function before(array $params): void
    {
        $role = $_SESSION['auth_user']['role'] ?? null;

        if (
            $role === null ||
            !in_array($role, $this->rolesAutorises, true)
        ) {
            \Flight::jsonHalt([
                'success' => false,
                'message' => 'Vous n avez pas la permission.'
            ], 403);
        }
    }
}
