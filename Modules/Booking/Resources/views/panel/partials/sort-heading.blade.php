{{-- Needs $column, $label, $sort and $direction. Keeps the current filters in the link. --}}
@php
    $isActive = $sort === $column;
    $next = $isActive && $direction === 'asc' ? 'desc' : 'asc';
@endphp
<th scope="col" class="text-nowrap" aria-sort="{{ $isActive ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <a class="text-reset text-decoration-none" href="{{ request()->fullUrlWithQuery(['sort' => $column, 'direction' => $next, 'page' => null]) }}">
        {{ $label }} <i class="fa {{ $isActive ? ($direction === 'asc' ? 'fa-sort-asc' : 'fa-sort-desc') : 'fa-sort' }}"></i>
    </a>
</th>
