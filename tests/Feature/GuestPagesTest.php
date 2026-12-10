<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class GuestPagesTest extends TestCase
{
    private function user(): User
    {
        return User::whereHas('role', function ($q) { $q->where('name', 'Front Desk Cashier'); })->firstOrFail();
    }

    private function loginPageFrom(?string $previous, array $headers = [])
    {
        $request = $this->actingAs($this->user());
        if ($previous !== null) {
            $request = $request->withSession(['_previous' => ['url' => $previous]]);
        }

        return $request->get('/login', $headers);
    }

    public function test_signed_in_users_are_sent_back_to_the_page_they_came_from(): void
    {
        $this->loginPageFrom(url('/admin/transactions?filter%5Bstatus%5D%5B%5D=PENDING&page=2'))
            ->assertRedirect(url('/admin/transactions?filter%5Bstatus%5D%5B%5D=PENDING&page=2'));

        // A form that was open in a pop-up comes back as its full page.
        $this->loginPageFrom(url('/admin/payees/create?modal=1'))->assertRedirect(url('/admin/payees/create'));
        $this->loginPageFrom(url('/home?tour=1&x=1'))->assertRedirect(url('/home?x=1'));
    }

    public function test_they_go_to_the_dashboard_when_there_is_nowhere_safe_to_go_back_to(): void
    {
        $home = url('/home');

        $this->loginPageFrom(null)->assertRedirect($home);
        $this->loginPageFrom(url('/login'))->assertRedirect($home);
        $this->loginPageFrom(url('/password/reset'))->assertRedirect($home);
        // Never to another website.
        $this->loginPageFrom(null, ['referer' => 'https://evil.example.com/phish'])->assertRedirect($home);
        $this->loginPageFrom('https://evil.example.com/phish')->assertRedirect($home);
    }

    public function test_every_sign_in_page_is_guarded(): void
    {
        // There is no /register page: accounts are created by an Admin (see SecurityHardeningTest).
        foreach (['/login', '/password/reset', '/password/reset/some-token'] as $page) {
            $this->actingAs($this->user())->get($page)->assertRedirect(url('/home'));
        }
    }

    public function test_the_sign_in_form_is_never_cached_for_the_back_button(): void
    {
        $response = $this->get('/login')->assertOk();

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
