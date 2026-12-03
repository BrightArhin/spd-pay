<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PayeeMatcher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PayeeDuplicatesTest extends TestCase
{
    use DatabaseTransactions;

    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        $this->user = User::whereHas('role', function ($q) { $q->where('name', 'Admin'); })->firstOrFail();
        DB::table('payees')->insert([
            ['name' => 'Zakari Abubakari Farms', 'phone_number' => 201234567, 'type' => 'COMPANY'],
            ['name' => 'Efua Quansah Ltd', 'phone_number' => 209876543, 'type' => 'COMPANY'],
        ]);
    }

    private function names(array $matches): array
    {
        return array_column($matches, 'name');
    }

    public function test_similar_payees_match_on_name_parts_typos_and_phone(): void
    {
        $this->assertContains('Zakari Abubakari Farms', $this->names(PayeeMatcher::similar('Abubakari Zakari')));
        $this->assertContains('Zakari Abubakari Farms', $this->names(PayeeMatcher::similar('Zakary Abubakary')));
        $this->assertContains('Efua Quansah Ltd', $this->names(PayeeMatcher::similar('E. Quansah Enterprise')));
        $this->assertContains('Efua Quansah Ltd', $this->names(PayeeMatcher::similar('Someone Else', ['+233 20 987 6543'])));
        $this->assertContains('Efua Quansah Ltd', $this->names(PayeeMatcher::similar('Someone Else', ['0209876543'])));

        $this->assertNotContains('Efua Quansah Ltd', $this->names(PayeeMatcher::similar('Ltd Enterprise Company')));
        $this->assertSame([], PayeeMatcher::similar('Xylophone Qwerty', ['0551112223']));
    }

    public function test_quick_create_warns_then_saves_once_confirmed(): void
    {
        $this->actingAs($this->user)
            ->postJson('/storePayee', ['name' => 'Zakari Abubakary', 'type' => 'INDIVIDUAL', 'phone_number' => '024 555 0001'])
            ->assertStatus(409)
            ->assertJsonPath('similar.0.name', 'Zakari Abubakari Farms');
        $this->assertDatabaseMissing('payees', ['name' => 'Zakari Abubakary']);

        $this->actingAs($this->user)
            ->postJson('/storePayee', ['name' => 'Zakari Abubakary', 'type' => 'INDIVIDUAL', 'phone_number' => '024 555 0001', 'confirm_similar' => 1])
            ->assertOk()
            ->assertJsonPath('inserted_payee.name', 'Zakari Abubakary');
        // Stored without the leading 0, so the SMS job's "+233" prefix gives a valid number.
        $this->assertDatabaseHas('payees', ['name' => 'Zakari Abubakary', 'phone_number' => 245550001]);
    }

    public function test_payees_page_asks_for_confirmation_when_similar_payees_exist(): void
    {
        $this->actingAs($this->user)
            ->post(route('admin.payees.store'), ['name' => 'Someone New', 'type' => 'STAFF', 'phone_number' => '0201234567'])
            ->assertRedirect(route('admin.payees.create'))
            ->assertSessionHas('similar_payees');
        $this->assertDatabaseMissing('payees', ['name' => 'Someone New']);

        $this->actingAs($this->user)
            ->post(route('admin.payees.store'), ['name' => 'Someone New', 'type' => 'STAFF', 'phone_number' => '0201234567', 'confirm_similar' => 1])
            ->assertRedirect(route('admin.payees.index'));
        $this->assertDatabaseHas('payees', ['name' => 'Someone New']);
    }

    public function test_invalid_phone_numbers_are_rejected(): void
    {
        $this->actingAs($this->user)
            ->postJson('/storePayee', ['name' => 'Brand New Payee', 'type' => 'STAFF', 'phone_number' => '12345'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone_number');
    }

    public function test_editing_a_payee_shows_and_keeps_normalised_phones(): void
    {
        $id = DB::table('payees')->where('name', 'Efua Quansah Ltd')->value('id');
        $this->actingAs($this->user)->get(route('admin.payees.edit', $id))
            ->assertOk()
            ->assertSee('value="0209876543"', false)
            ->assertDontSee('id="payee_similar"', false);

        $this->actingAs($this->user)
            ->patch(route('admin.payees.update', $id), ['name' => 'Efua Quansah Ltd', 'type' => 'COMPANY', 'phone_number' => '+233 20 987 6543', 'phone_number_2' => '0501112223'])
            ->assertRedirect(route('admin.payees.index'));
        $this->assertDatabaseHas('payees', ['id' => $id, 'phone_number' => 209876543, 'phone_number_2' => 501112223]);
    }

    public function test_lookup_matches_words_in_any_order_and_phone_digits(): void
    {
        $this->actingAs($this->user)->postJson('/findPayee', ['searchTerm' => 'abubakari zak'])
            ->assertJsonPath('payee.0.name', 'Zakari Abubakari Farms')
            ->assertJsonPath('payee.0.phone', '020 123 4567');
        $this->actingAs($this->user)->postJson('/findPayee', ['searchTerm' => '0209876'])
            ->assertJsonPath('payee.0.name', 'Efua Quansah Ltd');
    }

    public function test_transaction_edit_forms_show_the_current_payee_in_the_picker(): void
    {
        $payee = DB::table('payees')->where('name', 'Efua Quansah Ltd')->value('id');
        $type = DB::table('account_types')->insertGetId(['name' => 'Test Type ' . uniqid()]);
        foreach (['PENDING', 'BANK_DETAILS_ADDED'] as $status) {
            $tx = DB::table('transactions')->insertGetId(['payee_id' => $payee, 'amount' => 50, 'user_id' => $this->user->id,
                'is_online' => 'NO', 'status' => $status, 'account_type_id' => $type]);

            $this->actingAs($this->user)->get(route('admin.transactions.edit', $tx))
                ->assertOk()
                ->assertSee('data-spd-payee', false)
                ->assertSee('value="' . $payee . '" data-name="Efua Quansah Ltd"', false);
        }
    }
}
