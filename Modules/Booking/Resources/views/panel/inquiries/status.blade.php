@php $colours = ['unread' => 'danger', 'replied' => 'info', 'deal_done' => 'success', 'canceled' => 'dark']; @endphp
<span class="badge bg-{{ $colours[$inquiry->status] ?? 'secondary' }}">{{ $statuses[$inquiry->status] ?? ucfirst(str_replace('_', ' ', $inquiry->status)) }}</span>
