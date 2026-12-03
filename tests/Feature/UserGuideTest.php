<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Guide;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserGuideTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $role): User
    {
        return User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail();
    }

    public function test_every_role_sees_the_whole_guide_with_their_own_jobs_first(): void
    {
        $expected = [
            'Front Desk Cashier' => ['Recording a new payment', 'Preparing the bank advice'],
            'Chief Cashier' => ['Choosing the bank account', 'Sending the advice and alerting payees'],
            'Deputy Director Finance' => ['Signing the bank advice'],
            'Admin' => ['Setting up banks, branches and accounts', 'Adding people and choosing their role'],
        ];

        foreach ($expected as $role => $jobs) {
            $page = $this->actingAs($this->user($role))->get(route('guide'))->assertOk()->assertSee('User guide');
            $this->assertSame($jobs, array_values(array_intersect(Guide::jobsFor($role), $jobs)), $role);
            foreach ($jobs as $job) {
                $page->assertSee($job);
            }
            // Every topic is on the page for everyone, whatever their role.
            foreach (Guide::chapters() as $chapter) {
                foreach (array_keys($chapter['topics']) as $id) {
                    $page->assertSee('id="' . $id . '"', false);
                }
            }
        }

        $this->assertNotContains('Signing the bank advice', Guide::jobsFor('Front Desk Cashier'));
    }

    public function test_the_guide_is_linked_from_the_menu_and_needs_sign_in(): void
    {
        $this->get(route('guide'))->assertRedirect('/login');
        $this->actingAs($this->user('Front Desk Cashier'))->get(route('home'))->assertSee(route('guide'), false);
    }

    public function test_a_payment_on_a_bank_advice_cannot_be_cancelled(): void
    {
        $frontDesk = $this->user('Front Desk Cashier');
        $make = function (string $status) use ($frontDesk) {
            return DB::table('transactions')->insertGetId(['amount' => 10, 'status' => $status, 'user_id' => $frontDesk->id, 'is_online' => 'NO']);
        };
        $ready = $make('READY_FOR_ADVICE');
        $sent = $make('ADVICE_SENT');

        $this->actingAs($frontDesk)->postJson('/admin/transactions/cancel', ['id' => $ready])->assertOk();
        $this->assertSame('CANCELLED', DB::table('transactions')->where('id', $ready)->value('status'));

        $this->actingAs($frontDesk)->postJson('/admin/transactions/cancel', ['id' => $sent])->assertStatus(422);
        $this->assertSame('ADVICE_SENT', DB::table('transactions')->where('id', $sent)->value('status'));
    }
}
