<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Tour;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WelcomeTourTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $role): User
    {
        $user = User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail();
        DB::table('users')->where('id', $user->id)->update(['tour_seen_at' => null]);

        return $user->fresh();
    }

    private function titles(User $user): array
    {
        return array_column(Tour::stepsFor($user), 'title');
    }

    public function test_each_role_is_shown_its_own_work(): void
    {
        $frontDesk = $this->titles($this->user('Front Desk Cashier'));
        $this->assertContains('Record payments here', $frontDesk);
        $this->assertContains('Prepare the bank advice', $frontDesk);
        $this->assertNotContains('Sign bank advice', $frontDesk);
        $this->assertNotContains("SPD's money at a glance", $frontDesk);

        $cashier = $this->titles($this->user('Chief Cashier'));
        $this->assertContains('Choose the bank account', $cashier);
        $this->assertContains('Send to the bank', $cashier);
        $this->assertContains("SPD's money at a glance", $cashier);

        $finance = $this->titles($this->user('Deputy Director Finance'));
        $this->assertContains('Your signature is needed here', $finance);
        $this->assertNotContains('Record payments here', $finance);

        $admin = $this->titles($this->user('Admin'));
        $this->assertContains('Set up banks', $admin);
        $this->assertContains('People and signatures', $admin);

        // Every role starts with a welcome and ends pointing at the user guide.
        foreach ([$frontDesk, $cashier, $finance, $admin] as $titles) {
            $this->assertStringStartsWith('Welcome to SPD PAY', $titles[0]);
            $this->assertSame('Help is always here', end($titles));
        }
    }

    public function test_menu_steps_point_at_links_the_user_actually_has(): void
    {
        $user = $this->user('Front Desk Cashier');
        $html = $this->actingAs($user)->get(route('home'))->assertOk()->getContent();

        foreach (Tour::stepsFor($user) as $step) {
            if (!empty($step['target']) && strpos($step['target'], '.sidebar a.nav-link[href="') === 0) {
                $href = substr($step['target'], strlen('.sidebar a.nav-link[href="'), -2);
                $this->assertStringContainsString('href="' . $href . '"', $html, $step['title']);
            }
        }
    }

    public function test_tour_starts_once_on_the_dashboard_and_can_be_replayed(): void
    {
        $user = $this->user('Chief Cashier');

        $this->actingAs($user)->get(route('home'))->assertSee('window.SPD_TOUR', false);
        $this->actingAs($user)->get(route('guide'))->assertDontSee('window.SPD_TOUR', false);

        $audits = DB::table('audits')->count();
        $this->actingAs($user)->postJson(route('tour.seen'))->assertNoContent();
        $this->assertNotNull($user->fresh()->tour_seen_at);
        $this->assertSame($audits, DB::table('audits')->count(), 'Finishing the tour should not fill the audit trail');

        $this->actingAs($user->fresh())->get(route('home'))->assertDontSee('window.SPD_TOUR', false);
        $this->actingAs($user->fresh())->get(route('home', ['tour' => 1]))->assertSee('window.SPD_TOUR', false);
    }
}
