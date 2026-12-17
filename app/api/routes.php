<?php

use app\api\v1\CommandeControllerV1;

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);

    // POST
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);

    // PUT
    Flight::route('PUT /commandes/@id', [CommandeControllerV1::class, 'modifier']);

    // DELETE
    Flight::route('DELETE /commandes/@id', [CommandeControllerV1::class, 'supprimer']);
});