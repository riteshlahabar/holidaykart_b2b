<?php

namespace Modules\Booking\Repositories;

use App\Models\Inquiry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class AgentInquiryRepository
{
    public const SORTS = ['created_at', 'name', 'subject', 'status'];

    public function findOrFail(int $vendorId, int $id): Inquiry
    {
        return $this->owned($vendorId)->findOrFail($id);
    }

    public function count(int $vendorId): int
    {
        return $this->owned($vendorId)->count();
    }

    public function paginate(
        int $vendorId,
        ?string $search,
        ?string $status,
        string $sort,
        string $direction,
        int $perPage = 15,
    ): LengthAwarePaginator {
        return $this->owned($vendorId)
            ->when($status, fn (Builder $q, string $value) => $q->where('status', $value))
            ->when($search, fn (Builder $q, string $term) => $q->where(
                fn (Builder $match) => $match
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('subject', 'like', "%{$term}%")
            ))
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    private function owned(int $vendorId): Builder
    {
        return Inquiry::query()->where('b2b_vendor_id', $vendorId);
    }
}
