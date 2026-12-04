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
 * Sends order emails with PHPMailer (TV4).
 *
 *  - MAIL_MAILER=smtp : really sends over SMTP, using the MAIL_* lines in .env (as in the team README)
 *  - any other value (default "log"): does NOT send; it only logs and stores an HTML preview in
 *    storage/app/private/mail-preview/ so you can demo without an email account.
 *
 * A mail failure never breaks checkout: it is only logged and false is returned.
 */
class OrderMailService
{
    /** Confirmation email after a successful checkout (all orders of the checkout in one email). */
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

        return $this->deliver($buyer->email, $buyer->name, "[Handmade Market] Order confirmation {$checkoutCode}", $html);
    }

    /** Email telling the customer an order was cancelled. */
    public function sendOrderCancelled(Order $order): bool
    {
        $order->loadMissing(['items', 'shop', 'buyer']);

        $html = view('emails.order-cancelled', ['order' => $order])->render();

        return $this->deliver(
            $order->buyer->email,
            $order->buyer->name,
            "[Handmade Market] Order {$order->order_code} has been cancelled",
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
            Log::error('Sending email failed: ' . $e->getMessage(), ['to' => $to, 'subject' => $subject]);
        } catch (\Throwable $e) {
            Log::error('Error while sending email: ' . $e->getMessage(), ['to' => $to, 'subject' => $subject]);
        }

        return false;
    }

    /** Build a PHPMailer instance configured for SMTP from .env. */
    public function makeMailer(): PHPMailer
    {
        $smtp = config('mail.mailers.smtp');

        $mail = new PHPMailer(true);   // true = throw exceptions on error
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
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;          // Gmail port 465
        } elseif (in_array($smtp['host'], ['127.0.0.1', 'localhost'], true)) {
            $mail->SMTPSecure  = '';                                  // local Mailpit/MailHog does not use TLS
            $mail->SMTPAutoTLS = false;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;       // Gmail port 587
        }

        $mail->setFrom(config('mail.from.address'), config('mail.from.name'));

        return $mail;
    }

    private function writeToLog(string $to, string $subject, string $html): bool
    {
        try {
            $file = 'mail-preview/' . now()->format('Ymd-His') . '-' . Str::random(4) . '.html';
            Storage::disk('local')->put($file, $html);

            Log::info("[MAIL simulated] To {$to} | {$subject} | preview: storage/app/private/{$file}");

            return true;
        } catch (\Throwable $e) {
            Log::warning('Could not write the email preview: ' . $e->getMessage());

            return false;
        }
    }
}
