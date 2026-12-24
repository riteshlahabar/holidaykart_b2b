<?php

namespace Modules\Booking\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Booking\Http\Requests\Panel\ListInquiriesRequest;
use Modules\Booking\Repositories\AgentInquiryRepository;

class InquiryController extends Controller
{
    public function __construct(private readonly AgentInquiryRepository $inquiries) {}

    public function index(ListInquiriesRequest $request): View
    {
        $sort = $request->validated('sort') ?? 'created_at';
        $direction = $request->validated('direction') ?? 'desc';

        return view('booking::panel.inquiries.index', [
            'inquiries' => $this->inquiries->paginate(
                (int) $request->user('agent')->getKey(),
                $request->validated('search'),
                $request->validated('status'),
                $sort,
                $direction,
            ),
            'statuses' => ListInquiriesRequest::STATUSES,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    /** Unlike the admin page this does not mark the inquiry as read: that status tells admin what is new. */
    public function show(Request $request, int $id): View
    {
        return view('booking::panel.inquiries.show', [
            'inquiry' => $this->inquiries->findOrFail((int) $request->user('agent')->getKey(), $id),
            'statuses' => ListInquiriesRequest::STATUSES,
        ]);
    }
}
