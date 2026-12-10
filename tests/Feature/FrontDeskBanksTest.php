<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The Front Desk Cashier keeps the banks as the administrator does: adds, renames and deletes banks
 * and branches, and keeps each branch's accounts, email contacts, reference formats and PV formats.
 * Advice settings (sending PINs) stay with the administrator; other roles change none of it.
 */
class FrontDeskBanksTest extends TestCase
{
    use DatabaseTransactions;

    private $bank;
    private $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bank = $this->row('banks', ['name' => 'Test Bank ' . uniqid()]);
        $this->branch = $this->row('branches', ['name' => 'Test Branch ' . uniqid()]);
        $this->row('bank_branches', ['bank_id' => $this->bank, 'branch_id' => $this->branch]);
    }

    private function row(string $table, array $values): int
    {
        return DB::table($table)->insertGetId($values + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function as(string $role): self
    {
        return $this->actingAs(User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail());
    }

    private function base(): string
    {
        return '/admin/banks/' . $this->bank . '/branches/' . $this->branch;
    }

    public function test_the_front_desk_can_add_change_and_remove_a_bank_email(): void
    {
        $this->as('Front Desk Cashier')->postJson($this->base() . '/contacts', ['email' => 'advice@bank.test'])->assertOk();
        $id = DB::table('contacts')->where('bank_id', $this->bank)->where('branch_id', $this->branch)->value('id');
        $this->assertNotNull($id);

        $this->as('Front Desk Cashier')->putJson($this->base() . '/contacts/' . $id, ['email' => 'payments@bank.test'])->assertOk();
        $this->assertSame('payments@bank.test', DB::table('contacts')->where('id', $id)->value('email'));

        $this->as('Front Desk Cashier')->deleteJson($this->base() . '/contacts/' . $id)->assertOk();
        $this->assertNull(DB::table('contacts')->where('id', $id)->value('id'));
    }

    public function test_a_bad_email_address_is_refused(): void
    {
        $this->as('Front Desk Cashier')->postJson($this->base() . '/contacts', ['email' => 'not an email'])->assertStatus(422);
    }

    public function test_the_front_desk_can_keep_a_branchs_accounts_and_formats(): void
    {
        $this->as('Front Desk Cashier')->postJson($this->base() . '/accounts', ['account_number' => '1234567890', 'current_cheque_no' => '100'])->assertOk();
        $account = DB::table('bank_accounts')->where('bank_id', $this->bank)->where('branch_id', $this->branch)->first();
        $this->assertSame('1234567890', $account->account_number);

        $this->as('Front Desk Cashier')->putJson($this->base() . '/accounts/' . $account->id, ['account_number' => '1234567899', 'current_cheque_no' => '150'])->assertOk();
        $this->assertSame('1234567899', DB::table('bank_accounts')->where('id', $account->id)->value('account_number'));

        $this->as('Front Desk Cashier')->postJson($this->base() . '/references', ['code' => 'TST/REF', 'increment' => 0])->assertOk();
        $this->as('Front Desk Cashier')->postJson($this->base() . '/pvs', ['code' => 'TST/PV', 'increment' => 0])->assertOk();
        $this->assertSame(1, DB::table('references')->where('bank_id', $this->bank)->count());
        $this->assertSame(1, DB::table('p_v__numbers')->where('bank_id', $this->bank)->count());

        $this->as('Front Desk Cashier')->deleteJson($this->base() . '/accounts/' . $account->id)->assertOk();
        $this->assertSame(0, DB::table('bank_accounts')->where('bank_id', $this->bank)->count());
    }

    public function test_the_front_desk_can_add_rename_and_remove_branches(): void
    {
        $this->as('Front Desk Cashier')->postJson('/admin/banks/' . $this->bank . '/branches', ['name' => 'New Branch ' . uniqid()])->assertOk();
        $this->assertSame(2, DB::table('bank_branches')->where('bank_id', $this->bank)->count());

        $this->as('Front Desk Cashier')->putJson($this->base(), ['name' => 'Renamed Branch ' . uniqid()])->assertOk();
        $this->as('Front Desk Cashier')->deleteJson('/admin/banks/' . $this->bank . '/branches/'
            . DB::table('bank_branches')->where('bank_id', $this->bank)->orderByDesc('id')->value('branch_id'))->assertOk();
        $this->assertSame(1, DB::table('bank_branches')->where('bank_id', $this->bank)->count());
    }

    public function test_the_front_desk_can_add_rename_and_delete_a_bank(): void
    {
        $name = 'Another Bank ' . uniqid();
        $this->as('Front Desk Cashier')->post('/admin/banks', ['name' => $name])->assertRedirect();
        $id = DB::table('banks')->where('name', $name)->value('id');
        $this->assertNotNull($id);

        $this->as('Front Desk Cashier')->putJson('/admin/banks/' . $id, ['name' => $name . ' Ltd'])->assertSuccessful();
        $this->assertSame($name . ' Ltd', DB::table('banks')->where('id', $id)->value('name'));

        $this->as('Front Desk Cashier')->deleteJson('/admin/banks/' . $id)->assertSuccessful();
        $this->assertNull(DB::table('banks')->where('id', $id)->value('id'));
    }

    public function test_a_bank_in_use_still_cannot_be_deleted(): void
    {
        $this->row('bank_accounts', ['account_number' => '5550001', 'bank_id' => $this->bank, 'branch_id' => $this->branch]);

        $this->as('Front Desk Cashier')->deleteJson('/admin/banks/' . $this->bank)->assertStatus(409);
        $this->assertNotNull(DB::table('banks')->where('id', $this->bank)->value('id'));
    }

    public function test_other_roles_cannot_change_banks(): void
    {
        foreach (['Chief Cashier', 'Cash Book Cashier', 'User'] as $role) {
            $this->as($role)->postJson($this->base() . '/contacts', ['email' => 'x@bank.test'])->assertForbidden();
            $this->as($role)->postJson($this->base() . '/accounts', ['account_number' => '999'])->assertForbidden();
            $this->as($role)->postJson('/admin/banks/' . $this->bank . '/branches', ['name' => 'X'])->assertForbidden();
            $this->as($role)->putJson('/admin/banks/' . $this->bank, ['name' => 'X'])->assertForbidden();
            $this->as($role)->postJson('/admin/banks', ['name' => 'X'])->assertForbidden();
        }
        $this->assertSame(0, DB::table('contacts')->where('bank_id', $this->bank)->count());
        $this->assertSame(0, DB::table('bank_accounts')->where('bank_id', $this->bank)->count());
    }

    public function test_the_front_desk_sees_the_whole_bank_page(): void
    {
        $this->row('contacts', ['email' => 'advice@bank.test', 'bank_id' => $this->bank, 'branch_id' => $this->branch]);

        $html = $this->as('Front Desk Cashier')->get(route('admin.banks.setup', $this->bank))->assertOk()->getContent();

        $this->assertStringContainsString('advice@bank.test', $html);
        foreach (['Add branch', 'Rename bank', 'Rename branch', 'Remove branch', '\/accounts', '\/contacts', '\/references', '\/pvs'] as $shown) {
            $this->assertStringContainsString($shown, $html, $shown);
        }
    }

    public function test_the_front_desk_can_open_the_bank_lists(): void
    {
        $this->as('Front Desk Cashier')->get(route('admin.banks.index'))->assertOk()->assertSee('New bank');
        $this->as('Front Desk Cashier')->get(route('admin.banks.create'))->assertOk();
        foreach (['admin.contacts.index', 'admin.bankAccounts.index', 'admin.references.index'] as $route) {
            $this->as('Front Desk Cashier')->get(route($route))->assertOk();
        }
        $this->as('Front Desk Cashier')->get(route('admin.adviceSettings.edit'))->assertRedirect();
        $this->as('Chief Cashier')->get(route('admin.banks.index'))->assertRedirect();
    }

    public function test_the_menu_shows_the_front_desk_the_bank_pages(): void
    {
        $user = User::whereHas('role', function ($q) { $q->where('name', 'Front Desk Cashier'); })->firstOrFail();
        $this->actingAs($user)->get('/home');
        $labels = collect(Navigation::for($user))->pluck('items')->flatten(1)
            ->flatMap(function ($item) { return array_merge([$item['label']], collect($item['children'] ?? [])->pluck('label')->all()); })->all();

        foreach (['Banks & branches', 'Bank accounts', 'Bank contacts', 'Reference formats'] as $label) {
            $this->assertContains($label, $labels);
        }
        $this->assertNotContains('Advice settings', $labels);
    }
}
