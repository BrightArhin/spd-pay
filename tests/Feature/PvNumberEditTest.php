<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Changing a PV format's last number never worked: the form shows the format code but cannot change
 * it (the box is disabled, so the browser does not send it), while saving required that code. Every
 * save failed with "The code field is required". The last number is now saved on its own and the
 * format code stays as the Admin set it on the bank's page.
 */
class PvNumberEditTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $role): User
    {
        return User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail();
    }

    private function pv(): int
    {
        $bank = DB::table('banks')->insertGetId(['name' => 'Test Bank', 'created_at' => now(), 'updated_at' => now()]);
        $branch = DB::table('branches')->insertGetId(['name' => 'Test Branch', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('p_v__numbers')->insertGetId(['code' => 'TST/PV', 'increment' => 41, 'bank_id' => $bank, 'branch_id' => $branch,
            'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_the_front_desk_can_set_the_last_pv_number(): void
    {
        $id = $this->pv();

        // Exactly what the form sends: the disabled code box is left out.
        $this->actingAs($this->user('Front Desk Cashier'))
            ->patch(route('admin.pVNumbers.update', $id), ['increment' => 120])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.pVNumbers.index'));

        $row = DB::table('p_v__numbers')->find($id);
        $this->assertSame(120, (int) $row->increment);
        $this->assertSame('TST/PV', $row->code, 'The format code is left as it was');
    }

    public function test_the_format_code_cannot_be_changed_here(): void
    {
        $id = $this->pv();

        $this->actingAs($this->user('Front Desk Cashier'))
            ->patch(route('admin.pVNumbers.update', $id), ['code' => 'OTHER', 'increment' => 42]);

        $this->assertSame('TST/PV', DB::table('p_v__numbers')->where('id', $id)->value('code'));
    }

    public function test_the_last_number_must_be_a_whole_number(): void
    {
        $id = $this->pv();

        foreach (['', 'abc', '-1', '1.5'] as $bad) {
            $this->actingAs($this->user('Front Desk Cashier'))
                ->patch(route('admin.pVNumbers.update', $id), ['increment' => $bad])
                ->assertSessionHasErrors('increment');
        }
        $this->assertSame(41, (int) DB::table('p_v__numbers')->where('id', $id)->value('increment'));
    }

    public function test_the_edit_form_explains_what_the_number_does(): void
    {
        $id = $this->pv();

        $this->actingAs($this->user('Front Desk Cashier'))->get(route('admin.pVNumbers.edit', $id))->assertOk()
            ->assertSee('name="increment"', false)
            ->assertSee('The next PV gets 42');
    }

    public function test_other_roles_cannot_change_it(): void
    {
        $id = $this->pv();

        foreach (['Chief Cashier', 'Petty Cashier', 'User'] as $role) {
            $this->actingAs($this->user($role))->patch(route('admin.pVNumbers.update', $id), ['increment' => 999]);
        }
        $this->assertSame(41, (int) DB::table('p_v__numbers')->where('id', $id)->value('increment'));
    }
}
