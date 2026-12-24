<?php

namespace Modules\Admin\Services;

use App\Mail\TestSmtpMail;
use App\Models\Setting;
use App\Models\SmtpSetting;
use App\Services\MailService;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\Admin\Exceptions\TestMailFailed;
use Throwable;

/** Saves the mail server and sends a test mail. Logs never hold addresses, user names or passwords. */
class SmtpSettingService
{
    private const CONFIG_KEYS = [
        'mail.default', 'mail.mailers.smtp.host', 'mail.mailers.smtp.port', 'mail.mailers.smtp.username', 'mail.mailers.smtp.password',
        'mail.mailers.smtp.encryption', 'mail.mailers.smtp.scheme', 'mail.mailers.smtp.url', 'mail.from.address', 'mail.from.name',
    ];

    public function __construct(private readonly MailManager $mail) {}

    public function getSettings(): SmtpSetting
    {
        return SmtpSetting::first() ?? new SmtpSetting;
    }

    /** An empty password keeps the saved one. */
    public function updateSettings(array $data): SmtpSetting
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $smtp = $this->getSettings();
        $smtp->fill($data)->save();

        Log::info('SMTP settings updated.', ['user_id' => Auth::guard('web')->id()]);
        $this->mail->forgetMailers();

        return $smtp;
    }

    /** @throws TestMailFailed */
    public function sendTestEmail(string $recipient): void
    {
        $smtp = SmtpSetting::first() ?? throw new TestMailFailed('SMTP configuration not found. Please save settings before testing.');
        $original = array_combine(self::CONFIG_KEYS, array_map(fn (string $key) => config($key), self::CONFIG_KEYS));

        try {
            $this->useServer($smtp);
            MailService::$bypassStatusCheck = true;

            $this->mail->mailer()->to($recipient)->send(new TestSmtpMail(
                Setting::get('site_name', 'HolidayKart'),
                now('Asia/Kolkata')->format('d/m/Y H:i'),
                'Connected Successfully',
                'The connection to SMTP server was established successfully, and the authentication details are correct.',
            ));

            Log::info('SMTP test email sent.', ['user_id' => Auth::guard('web')->id()]);
        } catch (Throwable $e) {
            Log::error('SMTP test email failed.', ['user_id' => Auth::guard('web')->id(), 'exception' => $e::class]);

            throw new TestMailFailed('SMTP Connection Error: '.$e->getMessage(), previous: $e);
        } finally {
            MailService::$bypassStatusCheck = false;
            config($original);
            $this->mail->forgetMailers();
        }
    }

    private function useServer(SmtpSetting $smtp): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $smtp->host,
            'mail.mailers.smtp.port' => $smtp->port,
            'mail.mailers.smtp.username' => $smtp->username,
            'mail.mailers.smtp.password' => $smtp->password,
            'mail.mailers.smtp.encryption' => $smtp->encryption === 'none' ? null : $smtp->encryption,
            'mail.mailers.smtp.scheme' => $smtp->encryption === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.url' => null,
            'mail.from.address' => $smtp->from_email,
            'mail.from.name' => $smtp->from_name,
        ]);
        $this->mail->forgetMailers();
    }
}
