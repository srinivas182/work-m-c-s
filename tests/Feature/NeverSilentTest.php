<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
 * Sprint 115.3: never fail silently. Moving around the app, a refusal with its reason, a file too big or a conflict
 * comes back to the form with the reason in WURK's words — not Inertia's raw error box, and not nothing.
 */

beforeEach(function () {
    Route::middleware('web')->group(function () {
        Route::put('/_never-silent/refuse', fn () => abort(422, 'This one always stays in the menu.'));
        Route::put('/_never-silent/conflict', fn () => abort(409));
        Route::put('/_never-silent/too-big', fn () => abort(413));
    });
});

it('brings a refusal back to the form with its reason', function () {
    $inertia = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'];
    $this->from('/somewhere')->put('/_never-silent/refuse', [], $inertia)
        ->assertStatus(303)->assertRedirect('/somewhere')->assertSessionHas('warning', 'This one always stays in the menu.');
    $this->from('/somewhere')->put('/_never-silent/conflict', [], $inertia)->assertSessionHas('warning', 'That didn’t go through. Please check it and try again.');
    $this->from('/somewhere')->put('/_never-silent/too-big', [], $inertia)->assertSessionHas('warning', 'That file is too big to upload. Try a smaller photo or file (under 20 MB).');
});

it('leaves API and page answers as they were', function () {
    $this->putJson('/_never-silent/refuse')->assertStatus(422)->assertJsonPath('message', 'This one always stays in the menu.');
    $this->put('/_never-silent/refuse')->assertStatus(422); // a full page load: the error page
});
