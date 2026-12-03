<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Gửi email đơn hàng bằng PHPMailer (TV4).
 *
 *  - MAIL_MAILER=smtp : gửi thật qua SMTP, dùng các dòng MAIL_* trong .env (đúng như README của nhóm)
 *  - mọi giá trị khác (mặc định "log"): KHÔNG gửi đi, chỉ ghi log và lưu bản HTML xem thử vào
 *    storage/app/private/mail-preview/ để demo mà không cần tài khoản email.
 *
 * Lỗi gửi mail không bao giờ làm hỏng việc đặt hàng: chỉ ghi log và trả về false.
 */
class OrderMailService
{
    /** Email xác nhận sau khi đặt hàng thành công (gộp tất cả đơn của lần checkout vào 1 email). */
    public function sendOrderConfirmation(User $buyer, Collection $orders): bool
    {
        if ($orders->isEmpty()) {
            return false;
        }

        $orders->loadMissing(['items', 'shop']);
        $checkoutCode = $orders->first()->checkout_code;

        $html = view('emails.order-confirmation', [
            'buyer'  => $buyer,
            'orders' => $orders,
            'total'  => (int) $orders->sum('total'),
            'method' => $orders->first()->payment_method,
            'bank'   => config('checkout.bank'),
        ])->render();

        return $this->deliver($buyer->email, $buyer->name, "[Handmade Market] Xác nhận đơn hàng {$checkoutCode}", $html);
    }

    /** Email báo đơn đã hủy. */
    public function sendOrderCancelled(Order $order): bool
    {
        $order->loadMissing(['items', 'shop', 'buyer']);

        $html = view('emails.order-cancelled', ['order' => $order])->render();

        return $this->deliver(
            $order->buyer->email,
            $order->buyer->name,
            "[Handmade Market] Đơn hàng {$order->order_code} đã được hủy",
            $html
        );
    }

    private function deliver(string $to, string $toName, string $subject, string $html): bool
    {
        $altBody = trim(html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/tr|\/h\d)[^>]*>/i', "\n", $html))));
        $altBody = preg_replace("/\n{3,}/", "\n\n", $altBody);

        if (config('mail.default') !== 'smtp') {
            return $this->writeToLog($to, $subject, $html);
        }

        try {
            $mail = $this->makeMailer();
            $mail->addAddress($to, $toName);
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body    = $html;
            $mail->AltBody = $altBody;
            $mail->send();

            return true;
        } catch (MailException $e) {
            Log::error('Gửi email thất bại: ' . $e->getMessage(), ['to' => $to, 'subject' => $subject]);
        } catch (\Throwable $e) {
            Log::error('Lỗi khi gửi email: ' . $e->getMessage(), ['to' => $to, 'subject' => $subject]);
        }

        return false;
    }

    /** Tạo đối tượng PHPMailer đã cấu hình SMTP theo .env. */
    public function makeMailer(): PHPMailer
    {
        $smtp = config('mail.mailers.smtp');

        $mail = new PHPMailer(true);   // true = ném exception khi lỗi
        $mail->isSMTP();
        $mail->CharSet  = PHPMailer::CHARSET_UTF8;
        $mail->Encoding = PHPMailer::ENCODING_BASE64;
        $mail->Host     = $smtp['host'];
        $mail->Port     = (int) $smtp['port'];
        $mail->Timeout  = 10;

        if (! empty($smtp['username'])) {
            $mail->SMTPAuth = true;
            $mail->Username = $smtp['username'];
            $mail->Password = (string) $smtp['password'];
        }

        if ($mail->Port === 465) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;          // Gmail cổng 465
        } elseif (in_array($smtp['host'], ['127.0.0.1', 'localhost'], true)) {
            $mail->SMTPSecure  = '';                                  // Mailpit/MailHog nội bộ không dùng TLS
            $mail->SMTPAutoTLS = false;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;       // Gmail cổng 587
        }

        $mail->setFrom(config('mail.from.address'), config('mail.from.name'));

        return $mail;
    }

    private function writeToLog(string $to, string $subject, string $html): bool
    {
        try {
            $file = 'mail-preview/' . now()->format('Ymd-His') . '-' . Str::random(4) . '.html';
            Storage::disk('local')->put($file, $html);

            Log::info("[MAIL giả lập] Gửi tới {$to} | {$subject} | bản xem thử: storage/app/private/{$file}");

            return true;
        } catch (\Throwable $e) {
            Log::warning('Không ghi được email xem thử: ' . $e->getMessage());

            return false;
        }
    }
}
