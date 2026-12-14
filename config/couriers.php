<?php

return [
    // Partage de position obligatoire pour accéder à l'espace livreur.
    // Désactivé temporairement (false) : le partage reste possible mais n'est plus bloquant.
    'location_sharing_required' => (bool) env('COURIER_LOCATION_REQUIRED', false),
];
