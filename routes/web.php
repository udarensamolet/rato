<?php

use App\Http\Controllers\ColorCatalogController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

/*
 | Public website — GET only.
 |
 | RATO is a catalogue and social-ordering gateway, not a shop. There is
 | deliberately no cart, no checkout, no public order form and no customer
 | accounts, so no write routes exist here. Everything a visitor can do ends
 | in an outbound link to a messaging channel.
 |
 | The admin panel registers its own routes under /admin (Filament).
 */

Route::get('/', [PublicPageController::class, 'home'])->name('home');
// Colour catalogue. Filtering happens through the query string, so these stay
// the only two routes and both are GET.
Route::get('/colors', [ColorCatalogController::class, 'index'])->name('colors');
Route::get('/colors/{color:slug}', [ColorCatalogController::class, 'show'])->name('color');
Route::get('/offers', [PublicPageController::class, 'offers'])->name('offers');
Route::get('/order', [PublicPageController::class, 'order'])->name('order');
Route::get('/contact', [PublicPageController::class, 'contact'])->name('contact');

/*
 | Machine-facing endpoints.
 |
 | robots.txt is a route, not a static file, so the Sitemap: line always
 | carries the current host. public/robots.txt was removed deliberately —
 | .htaccess serves an existing file before routing, so leaving it there would
 | silently shadow this route. tests/Feature/RobotsTest.php asserts it is gone.
 */
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');
