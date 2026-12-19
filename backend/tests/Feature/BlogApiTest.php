<?php

use App\Models\Admin;
use App\Models\Blog;
use App\Models\Category;

function makePost(array $overrides = []): Blog
{
    static $n = 0;
    $n++;

    return Blog::create(array_merge([
        'admin_id' => 0,
        'title'    => "Post {$n}",
        'slug'     => "post-{$n}",
        'status'   => 'published',
        'body'     => ['blocks' => [['type' => 'paragraph', 'data' => ['text' => "Hello <b>world</b> {$n}"]]]],
    ], $overrides));
}

it('lists only published posts and never exposes admin contact details', function () {
    $admin = Admin::create(['first_name' => 'A', 'last_name' => 'B', 'email' => 'a@b.test', 'password' => bcrypt('x'), 'phone' => '123']);
    makePost(['admin_id' => $admin->id]);
    makePost(['status' => 'draft', 'slug' => 'draft-one', 'title' => 'Draft']);

    $res = $this->getJson('/api/blogs')->assertOk()->assertJsonCount(1);

    expect($res->json('0.image'))->toBeNull();
    expect($res->json('0.admin'))->not->toHaveKeys(['email', 'phone', 'birthday']);
});

it('returns 404 JSON for a draft or unknown post', function () {
    makePost(['status' => 'draft', 'slug' => 'secret']);

    $this->getJson('/api/blogs/secret')->assertNotFound();
    $this->getJson('/api/blogs/nope')->assertNotFound();
});

it('searches with the "query" parameter the frontend sends', function () {
    makePost(['title' => 'Diabetes basics', 'slug' => 'diabetes-basics']);
    makePost(['title' => 'Heart health', 'slug' => 'heart-health']);

    $this->getJson('/api/blogs/search?query=diabetes')->assertOk()->assertJsonCount(1);
    $this->getJson('/api/blogs/search?query=')->assertOk()->assertJsonCount(0);
});

it('filters by category and 404s on unknown categories', function () {
    $cat = Category::create(['title' => 'Healthy Eating', 'slug' => 'healthy-eating']);
    makePost()->categories()->attach($cat);
    makePost();

    $this->getJson('/api/blogs?category=healthy-eating')->assertOk()->assertJsonCount(1);
    $this->getJson('/api/blogs?category=unknown')->assertOk()->assertJsonCount(0);
    $this->getJson('/api/categories/healthy-eating')->assertOk()->assertJsonPath('name', 'Healthy Eating');
    $this->getJson('/api/categories/unknown')->assertNotFound();
});

it('only suggests published related posts', function () {
    $cat = Category::create(['title' => 'Cat', 'slug' => 'cat']);
    $a = makePost(); $b = makePost(); $draft = makePost(['status' => 'draft']);
    foreach ([$a, $b, $draft] as $p) { $p->categories()->attach($cat); }

    $this->getJson("/api/blogs/{$a->id}/related")->assertOk()->assertJsonCount(1);
});

it('sanitises editor.js html', function () {
    $post = makePost(['body' => ['blocks' => [
        ['type' => 'paragraph', 'data' => ['text' => 'ok<script>alert(1)</script><a href="javascript:alert(1)" onclick="x()">l</a>']],
        ['type' => 'list', 'data' => ['style' => 'ordered', 'items' => ['one', ['content' => 'two', 'items' => []]]]],
    ]]]);

    $html = $this->getJson("/api/blogs/{$post->slug}")->assertOk()->json('body_html');

    expect($html)->not->toContain('<script')->not->toContain('onclick')->not->toContain('javascript:')
        ->and($html)->toContain('<ol><li>one</li><li>two</li></ol>');
});
