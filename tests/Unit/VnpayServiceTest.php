<?php

namespace Tests\Unit;

use App\Services\VnpayService;
use PHPUnit\Framework\TestCase;

/** Pure PHP tests (no DB/Laravel needed). Run: php artisan test --filter=VnpayServiceTest */
class VnpayServiceTest extends TestCase
{
    private function live(): VnpayService
    {
        return new VnpayService(['tmn_code' => 'TESTCODE', 'hash_secret' => 'TESTSECRET', 'url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html', 'expire_minutes' => 15], false, 'app-key');
    }

    private function mock(): VnpayService
    {
        return new VnpayService(['tmn_code' => null, 'hash_secret' => null], true, 'app-key');
    }

    public function test_mode_depends_on_configuration_and_debug(): void
    {
        $this->assertSame('live', $this->live()->mode());
        $this->assertSame('mock', $this->mock()->mode());
        $this->assertSame('off', (new VnpayService(['tmn_code' => null, 'hash_secret' => null], false, 'k'))->mode());
    }

    public function test_payment_url_contains_required_fields_and_valid_signature(): void
    {
        $svc = $this->live();
        $url = $svc->buildPaymentUrl($svc->makeTxnRef('CO-20261126101010-AB12', 1700000000), 150000, 'Thanh toán đơn hàng', 'http://localhost/return', '127.0.0.1');

        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        $this->assertSame('15000000', $q['vnp_Amount']);         // VNPay requires multiplying by 100
        $this->assertSame('TESTCODE', $q['vnp_TmnCode']);
        $this->assertSame('VND', $q['vnp_CurrCode']);
        $this->assertSame('CO-20261126101010-AB12-1700000000', $q['vnp_TxnRef']);
        $this->assertSame('thanh toan don hang', $q['vnp_OrderInfo']);   // diacritics stripped
        $this->assertTrue($svc->verifyReturn($q));
    }

    public function test_tampering_breaks_signature(): void
    {
        $svc = $this->mock();
        $url = $svc->buildMockReturnUrl('http://x/return', 'CO-20261126101010-AB12-1', 150000, true);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        $this->assertTrue($svc->verifyReturn($q));
        $this->assertTrue($svc->isSuccess($q));

        $bad = $q; $bad['vnp_Amount'] = '100';
        $this->assertFalse($svc->verifyReturn($bad));

        $bad = $q; $bad['vnp_ResponseCode'] = '00'; unset($bad['vnp_SecureHash']);
        $this->assertFalse($svc->verifyReturn($bad));
    }

    public function test_signature_from_other_secret_is_rejected(): void
    {
        $url = (new VnpayService(['tmn_code' => 'A', 'hash_secret' => 'ONE', 'url' => 'http://x'], false, 'k'))
            ->buildPaymentUrl('CO-20261126101010-AB12-1', 1000, 'x', 'http://x', '1.1.1.1');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        $this->assertFalse((new VnpayService(['tmn_code' => 'A', 'hash_secret' => 'TWO', 'url' => 'http://x'], false, 'k'))->verifyReturn($q));
    }

    public function test_failed_and_cancelled_responses(): void
    {
        $svc = $this->mock();
        $url = $svc->buildMockReturnUrl('http://x/return', 'CO-20261126101010-AB12-1', 5000, false);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        $this->assertTrue($svc->verifyReturn($q));     // signature is valid
        $this->assertFalse($svc->isSuccess($q));       // but the transaction did not succeed
        $this->assertSame('You cancelled the transaction.', $svc->describeResponseCode('24'));
    }

    public function test_txn_ref_round_trip(): void
    {
        $svc = $this->live();
        $ref = $svc->makeTxnRef('CO-20261126101010-AB12', 123);

        $this->assertSame('CO-20261126101010-AB12', $svc->checkoutCodeFromTxnRef($ref));
        $this->assertNull($svc->checkoutCodeFromTxnRef("' OR 1=1 --"));
        $this->assertNull($svc->checkoutCodeFromTxnRef('CO-1'));
    }
}
