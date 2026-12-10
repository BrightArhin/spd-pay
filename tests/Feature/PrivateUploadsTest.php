<?php

namespace Tests\Feature;

use App\Jobs\StoreFile;
use App\Models\Admin\Transaction;
use App\Models\User;
use App\Support\UploadedFiles;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uploaded files (old signature pictures, cheque collection scans) used to sit in a public folder:
 * anyone on the internet who had the address could open them, which is how real signatures were
 * copied onto a forged advice. They are now handed out by the application, to signed-in staff only.
 */
class PrivateUploadsTest extends TestCase
{
    use DatabaseTransactions;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function signedIn(string $role = 'User'): self
    {
        return $this->actingAs(User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail());
    }

    public function test_guests_cannot_open_an_uploaded_file(): void
    {
        Storage::disk('local')->put('uploads/private.png', base64_decode(self::PNG));
        Storage::disk('public')->put('uploads/stillpublic.png', base64_decode(self::PNG));

        $this->get('/storage/uploads/private.png')->assertRedirect('/login');
        $this->get('/storage/uploads/stillpublic.png')->assertRedirect('/login');
        $this->getJson('/storage/uploads/private.png')->assertUnauthorized();
    }

    public function test_signed_in_staff_still_see_uploaded_files(): void
    {
        Storage::disk('local')->put('uploads/private.png', base64_decode(self::PNG));

        $response = $this->signedIn()->get('/storage/uploads/private.png')->assertOk();

        $this->assertSame(base64_decode(self::PNG), file_get_contents($response->baseResponse->getFile()->getPathname()));
        // Never kept by Cloudflare or any other shared cache, or it would be public again.
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_a_signers_own_signature_picture_is_never_kept_by_a_shared_cache(): void
    {
        $user = User::query()->firstOrFail();
        Storage::disk('local')->put('signatures/test.png', base64_decode(self::PNG));
        $id = \Illuminate\Support\Facades\DB::table('user_signatures')->insertGetId(['user_id' => $user->id, 'file_path' => 'signatures/test.png', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        $this->get('/admin/user-signatures/' . $id . '/image')->assertRedirect('/login');
        $cache = (string) $this->signedIn()->get('/admin/user-signatures/' . $id . '/image')->assertOk()->headers->get('Cache-Control');

        $this->assertStringContainsString('private', $cache);
        $this->assertStringNotContainsString('public', $cache);
    }

    public function test_a_file_not_yet_moved_out_of_the_public_folder_is_still_shown_to_staff(): void
    {
        Storage::disk('public')->put('uploads/stillpublic.png', base64_decode(self::PNG));

        $this->signedIn()->get('/storage/uploads/stillpublic.png')->assertOk();
    }

    public function test_only_plain_file_names_are_looked_up(): void
    {
        Storage::disk('local')->put('secret.txt', 'secret');
        Storage::disk('local')->put('uploads/.hidden', 'x');

        foreach (['/storage/uploads/missing.png', '/storage/uploads/..%2Fsecret.txt', '/storage/uploads/.hidden', '/storage/uploads/a/b.png'] as $url) {
            $this->signedIn()->get($url)->assertNotFound();
        }
        $this->assertNull(UploadedFiles::path('../secret.txt'));
        $this->assertNull(UploadedFiles::path('..\\secret.txt'));
    }

    public function test_anything_that_is_not_a_picture_or_pdf_is_downloaded_not_opened(): void
    {
        Storage::disk('local')->put('uploads/page.html', '<script>alert(1)</script>');
        Storage::disk('local')->put('uploads/scan.pdf', '%PDF-1.4');

        $this->assertStringStartsWith('attachment', (string) $this->signedIn()->get('/storage/uploads/page.html')->assertOk()->headers->get('Content-Disposition'));
        $this->assertStringStartsNotWith('attachment', (string) $this->signedIn()->get('/storage/uploads/scan.pdf')->assertOk()->headers->get('Content-Disposition'));
    }

    public function test_existing_files_are_moved_out_of_the_public_folder(): void
    {
        Storage::disk('public')->put('uploads/one.png', 'one');
        Storage::disk('public')->put('uploads/two.pdf', 'two');
        Storage::disk('public')->put('uploads/.gitignore', '*');
        Storage::disk('local')->put('uploads/already.png', 'here');

        $this->artisan('uploads:make-private')->assertExitCode(0);

        $this->assertSame('one', Storage::disk('local')->get('uploads/one.png'));
        $this->assertSame('two', Storage::disk('local')->get('uploads/two.pdf'));
        $this->assertSame('here', Storage::disk('local')->get('uploads/already.png'));
        Storage::disk('public')->assertMissing('uploads/one.png');
        Storage::disk('public')->assertMissing('uploads/two.pdf');

        // Safe to run again.
        $this->artisan('uploads:make-private')->assertExitCode(0);
        $this->assertSame('one', Storage::disk('local')->get('uploads/one.png'));
    }

    public function test_a_different_file_of_the_same_name_is_never_overwritten(): void
    {
        Storage::disk('public')->put('uploads/same.png', 'public copy');
        Storage::disk('local')->put('uploads/same.png', 'private copy');

        $this->artisan('uploads:make-private')->assertExitCode(1);

        $this->assertSame('private copy', Storage::disk('local')->get('uploads/same.png'));
        $this->assertSame('public copy', Storage::disk('public')->get('uploads/same.png'));
    }

    public function test_new_cheque_collection_files_are_stored_privately(): void
    {
        $transaction = Transaction::query()->firstOrFail();
        $upload = UploadedFile::fake()->create('scan.pdf', 10, 'application/pdf');
        $this->app['request']->files->set('file', $upload);

        (new StoreFile($transaction))->handle();

        $name = $transaction->fresh()->file_path;
        $this->assertSame($upload->hashName(), $name);
        Storage::disk('local')->assertExists('uploads/' . $name);
        Storage::disk('public')->assertMissing('uploads/' . $name);
    }

    public function test_the_web_server_is_told_never_to_serve_uploads_itself(): void
    {
        $rules = file_get_contents(public_path('.htaccess'));
        $guard = strpos($rules, 'RewriteRule ^storage/uploads/ index.php [L]');

        $this->assertNotFalse($guard, 'The rule that hands /storage/uploads to the application is missing');
        $this->assertLessThan(strpos($rules, 'Send Requests To Front Controller'), $guard);
    }
}
