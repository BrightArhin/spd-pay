<?php

namespace Tests\Feature;

use App\Models\Admin\Advice;
use App\Services\AdviceDocument;
use App\Services\AdviceSigner;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Advice signed before signatures were kept per user stores the signer's picture as an uploaded
 * file (/storage/uploads/...). The PDF sent to the bank must still carry that picture: an advice
 * can be signed the old way by the Chief Cashier and the new way by finance.
 */
class LegacySignaturePdfTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['app.url' => 'https://spdpay.cocobod.net']);
        Storage::disk('public')->put('uploads/02LdKswWnjZGgwCqTKUi.png', base64_decode(self::PNG));
    }

    private function signedTheOldWay(string $signatureHtml): Advice
    {
        $advice = new Advice;
        $advice->cashier_sign_id = 2;
        $advice->cc_signature = $signatureHtml;
        $advice->cc_name = '<p>Dormenyo Agbo</p>';
        $advice->cc_role = '<p>CHIEF CASHIER</p>';

        return $advice;
    }

    public function test_the_pdf_carries_a_signature_made_the_old_way(): void
    {
        $advice = $this->signedTheOldWay('<img width="200" height=100 src=https://spdpay.cocobod.net/storage/uploads/02LdKswWnjZGgwCqTKUi.png>');

        $signer = AdviceDocument::signer($advice, AdviceSigner::CHIEF_CASHIER);

        $this->assertTrue($signer['signed']);
        $this->assertSame('Dormenyo Agbo', $signer['name']);
        $this->assertNotNull($signer['image'], 'The old signature picture is missing from the PDF');
        $this->assertStringStartsWith('data:image/png;base64,', $signer['image']);
        $this->assertStringContainsString(self::PNG, $signer['image']);
    }

    public function test_only_this_applications_own_uploads_are_put_in_the_pdf(): void
    {
        foreach ([
            '<img src="https://evil.test/storage/uploads/02LdKswWnjZGgwCqTKUi.png">',
            '<img src="/storage/uploads/../../../.env">',
            '<img src="/storage/uploads/missing.png">',
            '<img src="file:///etc/passwd">',
            '',
        ] as $html) {
            $this->assertNull(AdviceDocument::signer($this->signedTheOldWay($html), AdviceSigner::CHIEF_CASHIER)['image'], $html);
        }
    }

    public function test_an_unsigned_advice_gets_no_picture(): void
    {
        $advice = new Advice;
        $advice->cc_signature = '<img src="/storage/uploads/02LdKswWnjZGgwCqTKUi.png">';

        $this->assertNull(AdviceDocument::signer($advice, AdviceSigner::CHIEF_CASHIER)['image']);
    }
}
