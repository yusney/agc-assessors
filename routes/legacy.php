<?php

declare(strict_types=1);

use App\Http\Controllers\Public\LegacyRedirectController;
use Illuminate\Support\Facades\Route;

// Permanent redirects from the previous sites.
// agcassessors.com: WordPress, Catalan only. Old URLs without an equivalent (sample post, author archive) are left as 404.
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
    // The vehicle services page keeps the slug of the service it replaced.
    'serveis/departament-de-transit' => '/serveis/assessoria-comptable',
    'serveis/departament-dimmobiliaria' => '/serveis/real-estate',
    'serveis/departament-fc-diseno-prueba' => '/serveis/assessoria-fiscal',
    'serveis/departament-fiscal-comptable' => '/serveis/assessoria-fiscal',
    'serveis/departament-juridic' => '/serveis/legal-service',
    'serveis/departament-laboral' => '/serveis/assessoria-laboral',

    // agc.cat: unprefixed URLs, with the Catalan version under /ca.
    'ca' => '/',
    'empresa' => '/pages/who-we-are',
    'ca/empresa-ca' => '/pages/who-we-are',
    'actualidad' => '/actualitat',
    'ca/actualidad-ca' => '/actualitat',
    'contacto' => '/contacte',
    'ca/contacte' => '/contacte',
    'politica-cookies' => '/pages/cookie-policy',
    'informacion-legal' => '/pages/legal-notice',
    'normas-uso' => '/pages/legal-notice',

    'ca/oficines-ca' => '/oficines',
    'oficina-caldes-de-montbui' => '/oficines/caldes-de-montbui',
    'ca/oficina-caldes-de-montbui-ca' => '/oficines/caldes-de-montbui',
    'oficina-granollers-1' => '/oficines/granollers',
    'ca/oficina-granollers-ca-1' => '/oficines/granollers',
    'oficina-sant-celoni' => '/oficines/sant-celoni',
    'ca/oficina-sant-celoni-ca' => '/oficines/sant-celoni',

    // The tax service also covers accounting and auditing.
    'departament-fiscal-comptable' => '/serveis/assessoria-fiscal',
    'ca/departament-fiscal-comptable-ca' => '/serveis/assessoria-fiscal',
    'auditoria-de-comptes' => '/serveis/assessoria-fiscal',
    'ca/auditoria-de-comptes-ca' => '/serveis/assessoria-fiscal',
    'departament-laboral' => '/serveis/assessoria-laboral',
    'ca/departament-laboral-ca' => '/serveis/assessoria-laboral',
    'gestoria-de-vehicles' => '/serveis/assessoria-comptable',
    'ca/gestoria-de-vehicles-ca' => '/serveis/assessoria-comptable',
    'departament-juridic' => '/serveis/legal-service',
    'ca/departament-juridic-ca' => '/serveis/legal-service',
    'departament-d-assegurances' => '/serveis/insurance',
    'ca/departament-d-assegurances-ca' => '/serveis/insurance',
    'gestio-de-finques' => '/serveis/real-estate',
    'ca/gestio-de-finques-ca' => '/serveis/real-estate',
    // No page of their own on the new site.
    'departament-financer' => '/serveis',
    'ca/departament-financer-ca' => '/serveis',
    'serveis-exteriors' => '/serveis',
    'ca/serveis-exteriors-ca' => '/serveis',
];

foreach ($legacyRedirects as $from => $destination) {
    Route::get($from, LegacyRedirectController::class)->defaults('destination', $destination);
}
