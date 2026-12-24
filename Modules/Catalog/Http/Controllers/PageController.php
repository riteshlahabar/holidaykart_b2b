<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Repositories\Contracts\InquiryRepositoryInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Catalog\Http\Requests\ContactRequest;

class PageController extends Controller
{
    public function about(): View
    {
        return view('frontend.about');
    }

    public function contact(): View
    {
        return view('frontend.contact', [
            'contactEmail' => Setting::get('contact_email', 'info@holidaykart.com'),
            'contactPhone' => Setting::get('contact_phone', '+916289684135'),
            'contactAddress' => Setting::get('contact_address', 'Jaipur, Rajasthan, India'),
        ]);
    }

    public function submitContact(ContactRequest $request, InquiryRepositoryInterface $inquiries): RedirectResponse
    {
        $inquiries->recordForVendor($request->user('agent')->id, $request->validated());

        return back()->with('success', 'Thank you for your message. We will get back to you shortly.');
    }
}
