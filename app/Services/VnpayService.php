<?php

namespace App\Services;

use DateTime;
use DateTimeZone;

/**
 * VNPay integration (sandbox environment) following the "PAY" payment documentation, version 2.1.0.
 *
 * Three modes (see mode()):
 *   live : VNPAY_TMN_CODE + VNPAY_HASH_SECRET are set in .env, redirects to sandbox.vnpayment.vn
 *   mock : no keys and APP_DEBUG=true, uses a mock page for demos; signatures are still really verified
 *   off  : no keys and not in debug mode, the VNPay option is hidden
 *
 * This class has no DB/HTTP dependency, so it can be tested on its own.
 */
class VnpayService
{
    public const MODE_LIVE = 'live';
    public const MODE_MOCK = 'mock';
    public const MODE_OFF  = 'off';

    private array $config;
    private bool $debug;
    private string $mockSecret;

    public function __construct(?array $config = null, ?bool $debug = null, ?string $appKey = null)
    {
        $this->config     = $config ?? (array) config('checkout.vnpay');
        $this->debug      = $debug ?? (bool) config('app.debug');
        $this->mockSecret = hash('sha256', 'vnpay-mock|' . ($appKey ?? (string) config('app.key')));
    }

    public function isConfigured(): bool
    {
        return ! empty($this->config['tmn_code']) && ! empty($this->config['hash_secret']);
    }

    public function mode(): string
    {
        if ($this->isConfigured()) {
            return self::MODE_LIVE;
        }

        return $this->debug ? self::MODE_MOCK : self::MODE_OFF;
    }

    /** Every call to VNPay needs a UNIQUE reference, so a timestamp suffix is added for payment retries. */
    public function makeTxnRef(string $checkoutCode, ?int $time = null): string
    {
        return $checkoutCode . '-' . ($time ?? time());
    }

    /** Extract the checkout_code back from vnp_TxnRef. Returns null for unexpected formats. */
    public function checkoutCodeFromTxnRef(string $txnRef): ?string
    {
        return preg_match('/^(CO-\d{14}-[A-Z0-9]{4})-\d+$/', $txnRef, $m) ? $m[1] : null;
    }

    /**
     * Build the URL that sends the customer to the VNPay gateway (live mode).
     *
     * @param  int  $amount  amount in VND (integer; multiplied by 100 here as VNPay requires)
     */
    public function buildPaymentUrl(string $txnRef, int $amount, string $orderInfo, string $returnUrl, string $ip): string
    {
        $tz  = new DateTimeZone('Asia/Ho_Chi_Minh');
        $now = new DateTime('now', $tz);
        $exp = (clone $now)->modify('+' . (int) ($this->config['expire_minutes'] ?? 15) . ' minutes');

        $params = [
            'vnp_Version'    => '2.1.0',
            'vnp_Command'    => 'pay',
            'vnp_TmnCode'    => $this->config['tmn_code'],
            'vnp_Amount'     => $amount * 100,
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_CurrCode'   => 'VND',
            'vnp_IpAddr'     => $ip,
            'vnp_Locale'     => 'en',
            'vnp_OrderInfo'  => $this->asciiOnly($orderInfo),
            'vnp_OrderType'  => 'other',
            'vnp_ReturnUrl'  => $returnUrl,
            'vnp_TxnRef'     => $txnRef,
            'vnp_ExpireDate' => $exp->format('YmdHis'),
        ];

        return $this->config['url'] . '?' . $this->query($params) . '&vnp_SecureHash=' . $this->sign($params, $this->config['hash_secret']);
    }

    /** Build the signed return URL for the mock page, mimicking what VNPay sends back. */
    public function buildMockReturnUrl(string $returnUrl, string $txnRef, int $amount, bool $success): string
    {
        $params = [
            'vnp_Amount'            => $amount * 100,
            'vnp_BankCode'          => 'NCB',
            'vnp_BankTranNo'        => 'MOCK' . random_int(10000000, 99999999),
            'vnp_CardType'          => 'ATM',
            'vnp_OrderInfo'         => 'Thanh toan gia lap',
            'vnp_PayDate'           => (new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('YmdHis'),
            'vnp_ResponseCode'      => $success ? '00' : '24',
            'vnp_TmnCode'           => 'MOCK',
            'vnp_TransactionNo'     => (string) random_int(10000000, 99999999),
            'vnp_TransactionStatus' => $success ? '00' : '02',
            'vnp_TxnRef'            => $txnRef,
        ];

        $sep = str_contains($returnUrl, '?') ? '&' : '?';

        return $returnUrl . $sep . $this->query($params) . '&vnp_SecureHash=' . $this->sign($params, $this->mockSecret);
    }

    /** Verify the signature of the data VNPay sends back. Wrong signature => never trust the result. */
    public function verifyReturn(array $query): bool
    {
        $given = (string) ($query['vnp_SecureHash'] ?? '');

        if ($given === '') {
            return false;
        }

        $params = [];
        foreach ($query as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'vnp_') && ! in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true)) {
                $params[$key] = is_scalar($value) ? (string) $value : '';
            }
        }

        $secret = match ($this->mode()) {
            self::MODE_LIVE => $this->config['hash_secret'],
            self::MODE_MOCK => $this->mockSecret,
            default         => null,
        };

        if ($secret === null) {
            return false;
        }

        return hash_equals(strtolower($this->sign($params, $secret)), strtolower($given));
    }

    /** A transaction succeeds only when both vnp_ResponseCode and vnp_TransactionStatus are 00. */
    public function isSuccess(array $query): bool
    {
        return ($query['vnp_ResponseCode'] ?? null) === '00'
            && ($query['vnp_TransactionStatus'] ?? '00') === '00';
    }

    /** Explain common error codes to the customer. */
    public function describeResponseCode(?string $code): string
    {
        return match ($code) {
            '00'    => 'Transaction successful.',
            '07'    => 'The transaction was flagged as suspicious.',
            '09'    => 'The card/account is not registered for Internet Banking.',
            '10'    => 'Card/account authentication failed more than 3 times.',
            '11'    => 'The payment time limit has expired.',
            '12'    => 'The card/account is locked.',
            '13'    => 'Wrong authentication password (OTP).',
            '24'    => 'You cancelled the transaction.',
            '51'    => 'Insufficient balance.',
            '65'    => 'The daily transaction limit was exceeded.',
            '75'    => 'The bank is under maintenance.',
            '79'    => 'Wrong payment password entered too many times.',
            default => 'Transaction failed.',
        };
    }

    // ---------------------------------------------------------------------------------

    /** Data string to sign: sorted by key name, each pair url-encoded. */
    private function hashData(array $params): string
    {
        ksort($params);

        $pairs = [];
        foreach ($params as $key => $value) {
            $pairs[] = urlencode((string) $key) . '=' . urlencode((string) $value);
        }

        return implode('&', $pairs);
    }

    private function query(array $params): string
    {
        return $this->hashData($params);
    }

    private function sign(array $params, string $secret): string
    {
        return hash_hmac('sha512', $this->hashData($params), $secret);
    }

    /** VNPay recommends order descriptions without diacritics or special characters. */
    private function asciiOnly(string $text): string
    {
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
        ];
        $text = strtr(mb_strtolower($text), $map);

        return trim(preg_replace('/[^a-z0-9 \-_.:]/', '', $text));
    }
}
