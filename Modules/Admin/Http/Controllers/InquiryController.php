<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\InquiryReplyRequest;
use Modules\Admin\Http\Requests\InquiryStatusRequest;
use Modules\Admin\Repositories\InquiryRepository;

class InquiryController extends Controller
{
    public function __construct(private readonly InquiryRepository $inquiries) {}

    public function index(): View
    {
        return view('admin.inquiries.index', ['inquiries' => $this->inquiries->paginate()]);
    }

    public function show(Inquiry $inquiry): View
    {
        if ($inquiry->status === 'unread') {
            $this->inquiries->update($inquiry, ['status' => 'read']);
        }

        return view('admin.inquiries.show', ['inquiry' => $inquiry->load('b2bVendor')]);
    }

    public function update(InquiryStatusRequest $request, Inquiry $inquiry): RedirectResponse
    {
        $this->inquiries->update($inquiry, $request->validated());

        return back()->with('success', 'Inquiry status updated successfully.');
    }

    public function reply(InquiryReplyRequest $request, Inquiry $inquiry): RedirectResponse
    {
        $this->inquiries->update($inquiry, ['status' => 'replied'] + $request->validated());

        return back()->with('success', 'Reply saved successfully.');
    }

    public function destroy(Inquiry $inquiry, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($inquiry);

        return redirect()->route('admin.inquiries.index')->with('success', 'Inquiry deleted successfully.');
    }
}
