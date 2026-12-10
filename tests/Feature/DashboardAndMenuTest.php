<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Dashboard tasks are named like the menu, the green welcome panel stays, and the rarely used
 * receipt and PV lists sit together under Setup > Codes and numbering.
 */
class DashboardAndMenuTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $role): User
    {
        return User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail();
    }

    public function test_dashboard_tasks_are_named_like_the_menu(): void
    {
        $this->actingAs($this->user('Chief Cashier'))->get('/home')->assertOk()
            ->assertSee('class="dash-hero"', false)
            ->assertSee('Chief Cashier sign-off')
            ->assertSee('Ready to send')
            ->assertSee('class="dash-tasks"', false)
            ->assertDontSee('Pending approvals');

        $this->actingAs($this->user('Front Desk Cashier'))->get('/home')->assertOk()
            ->assertSee('Awaiting completion');
    }

    public function test_codes_and_numbering_group_under_setup(): void
    {
        $labels = function (string $role) {
            $out = [];
            foreach (Navigation::for($this->user($role)) as $section) {
                foreach ($section['items'] as $item) {
                    $out[$section['title'] . ' > ' . $item['label']] = array_column($item['children'] ?? [], 'label');
                }
            }
            return $out;
        };

        $frontDesk = $labels('Front Desk Cashier');
        $this->assertSame(['Receipt codes', 'Receipt numbering', 'PV numbers'], $frontDesk['Setup > Codes and numbering']);
        $this->assertArrayNotHasKey('Payments > PV numbers', $frontDesk);
        $this->assertArrayNotHasKey('Receipts > Receipt codes', $frontDesk);

        $petty = $labels('Petty Cashier');
        $this->assertSame(['Receipt codes', 'Receipt numbering'], $petty['Setup > Codes and numbering']);
    }
}
