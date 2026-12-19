<?php

it('returns a JSON 404 for unknown API routes', function () {
    $this->get('/api/does-not-exist')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

it('shows the custom HTML 404 page for unknown web routes', function () {
    $this->get('/definitely-not-a-page')
        ->assertNotFound()
        ->assertSee('Page not found');
});

it('shows the custom 404 inside the admin area too', function () {
    $this->get('/admin/definitely-not-a-page')
        ->assertNotFound()
        ->assertSee('Page not found');
});

it('no longer exposes the old maintenance routes', function () {
    foreach (['/migrate', '/seed', '/artisan-command/optimize'] as $uri) {
        $this->get($uri)->assertNotFound();
    }
});

it('does not loop on the home route', function () {
    $this->get('/')->assertRedirect(route('admin.login'));
});
