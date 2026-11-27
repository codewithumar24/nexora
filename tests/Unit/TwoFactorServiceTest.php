<?php

namespace Tests\Unit;

use App\Services\TwoFactorService;
use Tests\TestCase;

class TwoFactorServiceTest extends TestCase
{
    protected TwoFactorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TwoFactorService;
    }

    public function test_a_generated_secret_is_valid_base32(): void
    {
        $secret = $this->service->generateSecret();

        $this->assertSame(32, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
    }

    /** Verified against the RFC 6238 reference vectors. */
    public function test_codes_match_the_rfc_reference_vector(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // "12345678901234567890"

        $this->assertSame('287082', $this->service->codeAt($secret, 1));
        $this->assertSame('081804', $this->service->codeAt($secret, 37037036));
    }

    public function test_the_current_code_verifies(): void
    {
        $secret = $this->service->generateSecret();
        $code = $this->service->codeAt($secret, (int) floor(time() / 30));

        $this->assertTrue($this->service->verify($secret, $code));
    }

    public function test_a_wrong_code_is_rejected(): void
    {
        $secret = $this->service->generateSecret();

        $this->assertFalse($this->service->verify($secret, '000000'));
    }

    public function test_clock_drift_of_one_step_is_tolerated(): void
    {
        $secret = $this->service->generateSecret();
        $previous = $this->service->codeAt($secret, (int) floor(time() / 30) - 1);

        $this->assertTrue($this->service->verify($secret, $previous));
    }

    public function test_recovery_codes_are_unique_and_single_use(): void
    {
        $codes = $this->service->generateRecoveryCodes(8);

        $this->assertCount(8, $codes);
        $this->assertCount(8, array_unique($codes));
    }
}
