<?php

use App\Mail\VerifySubscriptionEmail;
use App\Models\Contact;
use App\Models\Subscription;
use Illuminate\Support\Facades\Mail;

it('accepts a single-word name and sends a verification e-mail', function () {
    Mail::fake();
    $list = Subscription::create(['title' => 'Newsletter', 'description' => 'Weekly tips']);

    $this->postJson("/api/subscriptions/{$list->id}/subscribe", ['name' => 'Ada', 'email' => 'ADA@example.com'])
        ->assertStatus(202);

    expect(Contact::where('email', 'ada@example.com')->value('last_name'))->toBe('');
    Mail::assertSent(VerifySubscriptionEmail::class);
});

it('returns JSON validation errors (not a redirect)', function () {
    $list = Subscription::create(['title' => 'Newsletter', 'description' => 'Weekly tips']);

    $this->post("/api/subscriptions/{$list->id}/subscribe", ['email' => 'nope'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email']);
});

it('404s for an unknown list', function () {
    $this->postJson('/api/subscriptions/999/subscribe', ['name' => 'A', 'email' => 'a@b.co'])->assertNotFound();
});

it('completes the subscription from the e-mailed link', function () {
    $list = Subscription::create(['title' => 'Newsletter', 'description' => 'Weekly tips']);
    $contact = Contact::create(['first_name' => 'A', 'last_name' => '', 'email' => 'a@b.co']);
    cache()->put('subscription_verify:tok', ['subscription_id' => $list->id, 'contact_id' => $contact->id], now()->addHour());

    $this->get('/subscriptions/verify/tok')->assertRedirectContains('/subscription/confirmed?status=ok');

    expect($contact->fresh()->email_verified_at)->not->toBeNull()
        ->and($list->contacts()->count())->toBe(1);
});

it('rejects unsigned unsubscribe links', function () {
    $list = Subscription::create(['title' => 'Newsletter', 'description' => 'Weekly tips']);

    $this->get("/api/subscriptions/{$list->id}/unsubscribe?contact_id=1")->assertForbidden();
});

it('blocks password setup without a verified OTP', function () {
    $user = \App\Models\User::create(['first_name' => 'U', 'last_name' => 'U', 'email' => 'u@u.test']);

    $this->postJson('/api/setup-password', [
        'identifier' => 'u@u.test', 'password' => 'longenough1', 'password_confirmation' => 'longenough1',
    ])->assertForbidden();

    expect($user->fresh()->password)->toBeNull();
});
