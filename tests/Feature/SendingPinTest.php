<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SendingPin;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The 4-digit PIN, set by the administrator, that is needed to email a bank advice. Every test rolls back. */
class SendingPinTest extends TestCase
{
    use DatabaseTransactions;

    private $admin;
    private $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->userWithRole('Admin');
        $this->cashier = $this->userWithRole('Chief Cashier');
        SendingPin::remove($this->cashier);
        $this->cashier = $this->cashier->fresh();
    }

    private function userWithRole(string $role): User
    {
        return User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail();
    }

    private function setPin(User $as, User $for, string $pin, ?string $again = null)
    {
        return $this->actingAs($as)->from(route('admin.adviceSettings.edit'))
            ->put(route('admin.adviceSettings.setPin', $for->id), ['pin' => $pin, 'pin_confirmation' => $again ?? $pin]);
    }

    private function trySend(string $pin)
    {
        // advice_id 0 never exists: the PIN is checked before the advice is looked up.
        return $this->actingAs($this->cashier)->postJson(route('admin.email.SendBankEmail'), ['advice_id' => 0, 'pin' => $pin]);
    }

    public function test_admin_sets_a_hashed_pin_and_easy_or_mistyped_pins_are_refused(): void
    {
        $this->setPin($this->admin, $this->cashier, '1234')->assertSessionHasErrorsIn('pin', ['pin']);
        $this->setPin($this->admin, $this->cashier, '7777')->assertSessionHasErrorsIn('pin', ['pin']);
        $this->setPin($this->admin, $this->cashier, '12a4')->assertSessionHasErrorsIn('pin', ['pin']);
        $this->setPin($this->admin, $this->cashier, '4826', '4862')->assertSessionHasErrorsIn('pin', ['pin']);
        $this->assertNull(DB::table('users')->where('id', $this->cashier->id)->value('sending_pin'));
        $this->assertArrayNotHasKey('pin', session()->getOldInput(), 'The PIN is never kept in the session');

        $this->setPin($this->admin, $this->cashier, '4826')->assertRedirect()->assertSessionHasNoErrors();
        $row = DB::table('users')->find($this->cashier->id);
        $this->assertNotSame('4826', $row->sending_pin);
        $this->assertTrue(Hash::check('4826', $row->sending_pin));
        $this->assertSame($this->admin->id, (int) $row->sending_pin_set_by);
        $this->assertArrayNotHasKey('sending_pin', $this->cashier->fresh()->toArray());

        $this->get(route('admin.adviceSettings.edit'))->assertOk()->assertSee('Sending PINs')->assertSee('PIN set');
    }

    public function test_only_the_admin_can_set_pins_and_only_for_people_who_can_send(): void
    {
        $this->setPin($this->cashier, $this->cashier, '4826');
        $this->assertNull(DB::table('users')->where('id', $this->cashier->id)->value('sending_pin'));

        $frontDesk = $this->userWithRole('Front Desk Cashier');
        $this->setPin($this->admin, $frontDesk, '4826')->assertNotFound();
    }

    public function test_sending_without_a_pin_is_explained(): void
    {
        $this->trySend('4826')->assertStatus(422)->assertJson(['field' => 'pin', 'pin' => 'none'])
            ->assertJsonFragment(['message' => 'You don\'t have a sending PIN yet. Ask the administrator to set one for you.']);
    }

    public function test_five_wrong_pins_lock_it_until_the_admin_sets_a_new_one(): void
    {
        $this->setPin($this->admin, $this->cashier, '4826');

        $this->trySend('1111')->assertStatus(422)->assertJsonFragment(['message' => 'That PIN is not correct. 4 tries left before it locks.']);
        $this->trySend('4826')->assertStatus(404); // right PIN: past the check, then no such advice
        $this->assertSame(0, (int) DB::table('users')->where('id', $this->cashier->id)->value('sending_pin_failures'), 'A right PIN resets the count');

        foreach (range(1, 4) as $i) {
            $this->trySend('1111')->assertStatus(422);
        }
        $this->trySend('1111')->assertStatus(422)->assertJson(['pin' => 'locked']);
        $this->trySend('4826')->assertStatus(422)->assertJsonFragment(['message' => SendingPin::lockedMessage()]);

        $this->actingAs($this->admin)->get(route('admin.adviceSettings.edit'))->assertSee('Locked');

        $this->setPin($this->admin, $this->cashier, '5039');
        $this->trySend('5039')->assertStatus(404);

        $this->actingAs($this->admin)->delete(route('admin.adviceSettings.removePin', $this->cashier->id))->assertRedirect();
        $this->trySend('5039')->assertStatus(422)->assertJson(['pin' => 'none']);
    }
}
