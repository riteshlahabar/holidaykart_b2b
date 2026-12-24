<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Exceptions\TestMailFailed;
use Modules\Admin\Http\Requests\SmtpSettingRequest;
use Modules\Admin\Http\Requests\TestEmailRequest;
use Modules\Admin\Services\SmtpSettingService;

class SmtpSettingController extends Controller
{
    public function __construct(private readonly SmtpSettingService $smtp) {}

    public function index(): View
    {
        return view('admin.smtp.index', ['settings' => $this->smtp->getSettings()]);
    }

    public function update(SmtpSettingRequest $request): RedirectResponse
    {
        $this->smtp->updateSettings(['status' => $request->boolean('status')] + $request->validated());

        return redirect()->route('admin.smtp.index')->with('success', 'SMTP settings updated successfully.');
    }

    public function sendTest(TestEmailRequest $request): RedirectResponse
    {
        try {
            $this->smtp->sendTestEmail($request->validated('test_email'));
        } catch (TestMailFailed $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', 'Test email sent successfully! Please check your inbox.');
    }
}
