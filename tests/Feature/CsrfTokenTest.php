<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Saves are refused with "CSRF token mismatch" when a page sends a token the session no longer
 * holds (the sign-in ran out while the page was open, or the user signed in again in another tab).
 * Every signed-in page carries the token and a script that keeps it current, and the current token
 * can be fetched again without reloading the page.
 */
class CsrfTokenTest extends TestCase
{
    use DatabaseTransactions;

    private function as(string $role): self
    {
        return $this->actingAs(User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail());
    }

    public function test_signed_in_pages_carry_the_token_and_the_script_that_keeps_it_current(): void
    {
        $html = $this->as('Admin')->get(route('admin.payees.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<meta name="csrf-token" content="[^"]{20,}">/', $html);
        $this->assertStringContainsString('js/spd-csrf.js', $html);
        $this->assertStringContainsString('data-token-url="' . route('csrf.token') . '"', $html);
    }

    public function test_a_signed_in_user_can_fetch_the_current_token(): void
    {
        $response = $this->as('Admin')->getJson(route('csrf.token'))->assertOk();

        $this->assertSame(session()->token(), $response->json('token'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_someone_signed_out_gets_no_token(): void
    {
        $this->getJson(route('csrf.token'))->assertStatus(401);
    }

    public function test_every_form_that_sends_data_carries_a_token(): void
    {
        $missing = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $file) {
            if (!$file->isFile() || substr($file->getFilename(), -10) !== '.blade.php') {
                continue;
            }
            $text = file_get_contents($file->getPathname());
            preg_match_all('/<form\b[^>]*>/is', $text, $forms, PREG_OFFSET_CAPTURE);
            foreach ($forms[0] as [$tag, $at]) {
                if (!preg_match('/method\s*=\s*["\']?\s*(post|put|patch|delete)/i', $tag)) {
                    continue;
                }
                $end = strpos($text, '</form>', $at);
                $body = substr($text, $at, ($end === false ? 4000 : $end - $at));
                if (!preg_match('/@csrf|csrf_field\(\)|csrf_token\(\)|name=["\']_token["\']/i', $body)) {
                    $missing[] = str_replace(resource_path('views') . DIRECTORY_SEPARATOR, '', $file->getPathname())
                        . ':' . (substr_count($text, "\n", 0, $at) + 1);
                }
            }
        }

        $this->assertSame([], $missing, 'Forms that send data without a CSRF token');
    }
}
