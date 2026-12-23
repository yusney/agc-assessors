<?php

declare(strict_types=1);

use App\Http\Controllers\Public\LegacyRedirectController;
use Illuminate\Support\Facades\Route;

// Permanent redirects from the previous WordPress site (Catalan only).
// Old URLs without an equivalent (sample post, author archive) are left as 404.
$legacyRedirects = [
    'nosaltres' => '/pages/who-we-are',
    'noticies' => '/actualitat',
    'avis-legal' => '/pages/legal-notice',
    // Despite its slug, this page contained the cookie policy.
    'politica-privacidad' => '/pages/cookie-policy',

    'oficina-caldes' => '/oficines/caldes-de-montbui',
    'oficina-mollet-del-v' => '/oficines/mollet-del-valles',
    'oficinas-granollers' => '/oficines/granollers',
    'oficine-sant-celoni' => '/oficines/sant-celoni',
    'prats-de-llucanes' => '/oficines/prats-de-llucanes',

    'serveis/departament-dassegurances' => '/serveis/insurance',
    // The new site has no page for this service yet.
    'serveis/departament-de-transit' => '/serveis',
    'serveis/departament-dimmobiliaria' => '/serveis/real-estate',
    'serveis/departament-fc-diseno-prueba' => '/serveis/assessoria-fiscal',
    'serveis/departament-fiscal-comptable' => '/serveis/assessoria-fiscal',
    'serveis/departament-juridic' => '/serveis/legal-service',
    'serveis/departament-laboral' => '/serveis/assessoria-laboral',
];

foreach ($legacyRedirects as $from => $destination) {
    Route::get($from, LegacyRedirectController::class)->defaults('destination', $destination);
}
