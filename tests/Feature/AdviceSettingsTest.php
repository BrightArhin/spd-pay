<?php

namespace Tests\Feature;

use App\Models\Admin\Advice;
use App\Models\User;
use App\Services\AdviceSigner;
use App\Support\AdviceSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdviceSettingsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('app.settings');
        // Settings are cached outside the transaction; drop the cache once the rollback has run.
        $this->beforeApplicationDestroyed(function () {
            Cache::forget('app.settings');
        });
    }

    private function userWithRole(string $role): User
    {
        return User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail();
    }

    public function test_admin_sets_a_multi_line_finance_title(): void
    {
        $this->actingAs($this->userWithRole('Admin'))
            ->put(route('admin.adviceSettings.update'), ['finance_title' => "  Ag. Deputy   Director \r\n\r\n Finance & Admin "])
            ->assertRedirect(route('admin.adviceSettings.edit'));

        $this->assertSame("Ag. Deputy Director\nFinance & Admin", AdviceSettings::financeTitle());
        $this->assertSame('<p>Ag. Deputy Director<br>Finance &amp; Admin</p>', AdviceSettings::financeTitleHtml());
    }

    public function test_title_is_required_and_limited_to_three_lines(): void
    {
        $admin = $this->userWithRole('Admin');

        $this->actingAs($admin)->put(route('admin.adviceSettings.update'), ['finance_title' => " \n "])
            ->assertSessionHasErrors('finance_title');
        $this->actingAs($admin)->put(route('admin.adviceSettings.update'), ['finance_title' => "A\nB\nC\nD"])
            ->assertSessionHasErrors('finance_title');

        $this->assertSame(AdviceSettings::DEFAULT_FINANCE_TITLE, AdviceSettings::financeTitle());
    }

    public function test_only_admins_can_change_the_title(): void
    {
        $this->actingAs($this->userWithRole('Deputy Director Finance'))
            ->put(route('admin.adviceSettings.update'), ['finance_title' => 'HACKED']);

        $this->assertSame(AdviceSettings::DEFAULT_FINANCE_TITLE, AdviceSettings::financeTitle());
    }

    public function test_signed_advice_shows_the_current_finance_title(): void
    {
        $ddf = $this->userWithRole('Deputy Director Finance');
        $cashier = $this->userWithRole('Chief Cashier');
        foreach ([$ddf, $cashier] as $user) {
            DB::table('user_signatures')->insert(['user_id' => $user->id, 'file_path' => 'signatures/test.png', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        $bank = DB::table('banks')->insertGetId(['name' => 'Test Bank ' . uniqid()]);
        $branch = DB::table('branches')->insertGetId(['name' => 'Test Branch ' . uniqid()]);
        $account = DB::table('bank_accounts')->insertGetId(['bank_id' => $bank, 'branch_id' => $branch, 'account_number' => '123']);
        $advice = Advice::create(['bank_id' => $bank, 'bank_account_id' => $account, 'branch_id' => $branch,
            'from_date' => '2026-12-01', 'to_date' => '2026-12-02', 'status' => 'PENDING', 'is_online' => 'NO']);

        AdviceSettings::setFinanceTitle('DIRECTOR OF FINANCE');
        $this->assertSame('<p>CHIEF CASHIER</p>', AdviceSigner::sign($advice, $cashier, AdviceSigner::CHIEF_CASHIER)['role']);
        $this->assertSame('<p>DIRECTOR OF FINANCE</p>', AdviceSigner::sign($advice, $ddf->fresh(), AdviceSigner::FINANCE)['role']);

        AdviceSettings::setFinanceTitle('DEPUTY DIRECTOR (FINANCE)');
        $this->assertSame('<p>DEPUTY DIRECTOR (FINANCE)</p>', AdviceSigner::rendered($advice->fresh(), AdviceSigner::FINANCE)['role']);
        $this->assertSame('<p>CHIEF CASHIER</p>', AdviceSigner::rendered($advice->fresh(), AdviceSigner::CHIEF_CASHIER)['role']);
    }
}
