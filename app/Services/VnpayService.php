<?php

namespace App\Services;

use DateTime;
use DateTimeZone;

/**
 * Tích hợp VNPay (môi trường sandbox) theo tài liệu "Thanh toán PAY" phiên bản 2.1.0.
 *
 * Có 3 chế độ (xem mode()):
 *   live : đã điền VNPAY_TMN_CODE + VNPAY_HASH_SECRET trong .env, chuyển hướng sang sandbox.vnpayment.vn
 *   mock : chưa điền khóa và APP_DEBUG=true, dùng trang giả lập để demo, chữ ký vẫn được kiểm tra thật
 *   off  : chưa điền khóa và không ở chế độ debug, ẩn lựa chọn VNPay
 *
 * Lớp này không phụ thuộc DB/HTTP nên có thể kiểm thử độc lập.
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

    /** Mỗi lần gọi sang VNPay cần mã tham chiếu KHÔNG trùng, nên thêm hậu tố thời gian cho các lần thanh toán lại. */
    public function makeTxnRef(string $checkoutCode, ?int $time = null): string
    {
        return $checkoutCode . '-' . ($time ?? time());
    }

    /** Tách lại checkout_code từ vnp_TxnRef. Trả về null nếu định dạng lạ. */
    public function checkoutCodeFromTxnRef(string $txnRef): ?string
    {
        return preg_match('/^(CO-\d{14}-[A-Z0-9]{4})-\d+$/', $txnRef, $m) ? $m[1] : null;
    }

    /**
     * Tạo URL chuyển khách sang cổng VNPay (chế độ live).
     *
     * @param  int  $amount  số tiền VND (số nguyên, hàm tự nhân 100 theo yêu cầu của VNPay)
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
            'vnp_Locale'     => 'vn',
            'vnp_OrderInfo'  => $this->asciiOnly($orderInfo),
            'vnp_OrderType'  => 'other',
            'vnp_ReturnUrl'  => $returnUrl,
            'vnp_TxnRef'     => $txnRef,
            'vnp_ExpireDate' => $exp->format('YmdHis'),
        ];

        return $this->config['url'] . '?' . $this->query($params) . '&vnp_SecureHash=' . $this->sign($params, $this->config['hash_secret']);
    }

    /** Tạo URL quay về (đã ký) cho trang giả lập, mô phỏng đúng những gì VNPay trả về. */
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

    /** Kiểm tra chữ ký của dữ liệu VNPay gửi về. Sai chữ ký => tuyệt đối không tin kết quả. */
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

    /** Giao dịch thành công khi cả vnp_ResponseCode và vnp_TransactionStatus đều là 00. */
    public function isSuccess(array $query): bool
    {
        return ($query['vnp_ResponseCode'] ?? null) === '00'
            && ($query['vnp_TransactionStatus'] ?? '00') === '00';
    }

    /** Diễn giải mã lỗi hay gặp để báo cho khách. */
    public function describeResponseCode(?string $code): string
    {
        return match ($code) {
            '00'    => 'Giao dịch thành công.',
            '07'    => 'Giao dịch bị nghi ngờ gian lận.',
            '09'    => 'Thẻ/tài khoản chưa đăng ký Internet Banking.',
            '10'    => 'Xác thực thông tin thẻ/tài khoản quá 3 lần.',
            '11'    => 'Đã hết thời gian chờ thanh toán.',
            '12'    => 'Thẻ/tài khoản đang bị khóa.',
            '13'    => 'Nhập sai mật khẩu xác thực (OTP).',
            '24'    => 'Bạn đã hủy giao dịch.',
            '51'    => 'Tài khoản không đủ số dư.',
            '65'    => 'Tài khoản vượt hạn mức giao dịch trong ngày.',
            '75'    => 'Ngân hàng đang bảo trì.',
            '79'    => 'Nhập sai mật khẩu thanh toán quá số lần quy định.',
            default => 'Giao dịch không thành công.',
        };
    }

    // ---------------------------------------------------------------------------------

    /** Chuỗi dữ liệu để ký: sắp xếp theo tên khóa, urlencode từng cặp. */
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

    /** VNPay khuyến nghị mô tả đơn hàng không dấu, không ký tự đặc biệt. */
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
