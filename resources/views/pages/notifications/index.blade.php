<x-app-layout class="bg-[#f7f8fa]">
    {{-- <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto"> --}}

    <div class="mx-auto w-full max-w-9xl px-4 py-6 sm:px-6 lg:px-8 lg:py-7">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <nav class="mb-3 flex items-center gap-2 text-xs text-gray-500 sm:text-sm" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="hover:text-gray-900">Dashboard</a><span>/</span><span
                        class="font-medium text-gray-800">Notifications</span>
                </nav>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900">Notifications</h1>
                <p class="mt-1 text-xs text-gray-500 sm:text-sm">You have {{ number_format($unreadCount) }} unread
                    messages</p>
            </div>
            @if ($unreadCount > 0)
                <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                    @csrf
                    <button
                        class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-[#6258dc] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-[#5147ca] sm:w-auto">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd"
                                d="M16.704 5.29a1 1 0 010 1.414l-7.1 7.1a1 1 0 01-1.414 0l-3.1-3.1a1 1 0 011.414-1.414l2.393 2.393 6.393-6.393a1 1 0 011.414 0z"
                                clip-rule="evenodd" />
                        </svg>
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>

        <div class="mb-4 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
            <div class="inline-flex w-fit overflow-hidden rounded-md border border-violet-300 bg-white" role="group" aria-label="Notification status">
                <a href="{{ route('notifications.index', request()->except('filter')) }}" class="border-r border-violet-200 px-3 py-2 text-xs font-medium sm:text-sm {{ !request('filter') ? 'bg-violet-100 text-violet-900' : 'text-gray-700 hover:bg-violet-50' }}">All</a>
                <a href="{{ route('notifications.index', array_merge(request()->except('filter'), ['filter' => 'unread'])) }}" class="border-r border-violet-200 px-3 py-2 text-xs font-medium sm:text-sm {{ request('filter') === 'unread' ? 'bg-violet-100 text-violet-900' : 'text-gray-700 hover:bg-violet-50' }}">Unread ({{ number_format($unreadCount) }})</a>
                <a href="{{ route('notifications.index', array_merge(request()->except('filter'), ['filter' => 'read'])) }}" class="px-3 py-2 text-xs font-medium sm:text-sm {{ request('filter') === 'read' ? 'bg-violet-100 text-violet-900' : 'text-gray-700 hover:bg-violet-50' }}">Read</a>
            </div>

            <form id="notification-filters" method="GET" action="{{ route('notifications.index') }}" class="grid w-full grid-cols-1 gap-2 sm:grid-cols-2 xl:flex xl:w-auto xl:items-center">
                @if(request('filter'))<input type="hidden" name="filter" value="{{ request('filter') }}">@endif
                <label class="min-w-0"><span class="sr-only">Notification type</span>
                    <select name="category" class="h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-700 focus:border-violet-500 focus:ring-violet-500 xl:w-36">
                        <option value="">All types</option>
                        <option value="income" @selected(request('category') === 'income')>Income</option>
                        <option value="expense" @selected(request('category') === 'expense')>Expense</option>
                    </select>
                </label>
                <label class="min-w-0"><span class="sr-only">Sort notifications by date</span>
                    <select name="sort" class="h-10 w-full rounded-md border border-gray-300 bg-white px-3 text-sm text-gray-700 focus:border-violet-500 focus:ring-violet-500 xl:w-40">
                        <option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest first</option>
                        <option value="oldest" @selected(request('sort') === 'oldest')>Oldest first</option>
                    </select>
                </label>
                <div class="min-w-0 sm:col-span-2 xl:col-span-1"><x-datepicker class="w-full" /></div>
                <label class="relative min-w-0 sm:col-span-2 xl:col-span-1 xl:w-56"><span class="sr-only">Search notifications</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="m16 16 4 4"/></svg>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search..." class="h-10 w-full rounded-md border border-gray-300 bg-white pl-9 pr-3 text-sm text-gray-800 placeholder:text-gray-400 focus:border-violet-500 focus:ring-violet-500">
                </label>
                <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-violet-300 bg-white px-3 text-sm font-medium text-violet-800 shadow-sm hover:bg-violet-50 sm:col-span-2 xl:col-span-1">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="1.8" d="M4 6h16M7 12h10m-7 6h4"/></svg>Filter
                </button>
            </form>
        </div>

        <section class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm"
            aria-label="Notifications">
            @if ($notifications->count())
                <div class="border-b border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-700 sm:px-4">
                    Today</div>
            @endif
            @forelse($notifications as $notification)
                @php
                    $isUnread = !$notification->isReadBy(auth()->id());
                    $category = strtolower($notification->category ?? '');
                    $initials = $notification->actor
                        ? strtoupper(
                            collect(explode(' ', trim($notification->actor->name)))
                                ->take(2)
                                ->map(fn($part) => substr($part, 0, 1))
                                ->implode(''),
                        )
                        : 'NV';
                @endphp
                <article data-notification-row data-category="{{ $category }}" data-url="{{ route('notifications.show', $notification->id) }}" role="link" tabindex="0"
                    class="flex min-h-[82px] cursor-pointer items-start gap-3 border-b border-gray-200 px-3 py-3 last:border-b-0 hover:bg-violet-100/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-violet-500 sm:items-center sm:gap-4 sm:px-4 sm:py-3.5 {{ $isUnread ? 'bg-violet-50/70' : 'bg-white' }}">
                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        <span class="h-2 w-2 rounded-full {{ $isUnread ? 'bg-[#6d63d9]' : 'bg-transparent' }}"
                            aria-label="{{ $isUnread ? 'Unread' : 'Read' }}"></span>
                        <div
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-[#f0edff] text-xs font-semibold text-[#373082]">
                            {{ $initials }}</div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm font-semibold leading-5 text-gray-900">{{ $notification->title }}</h2>
                        <p class="mt-0.5 break-words text-xs leading-5 text-gray-600 sm:text-sm">
                            {{ $notification->message }}</p>
                        <div
                            class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] leading-4 text-gray-500 sm:text-xs">
                            @if ($notification->actor)
                                <span>{{ $notification->actor->name }}</span><span aria-hidden="true">·</span>
                            @endif
                            <span>{{ $notification->created_at->diffForHumans() }}</span>
                            @if ($notification->receipt_id)
                                <span aria-hidden="true">·</span><span>Receipt: {{ $notification->receipt_id }}</span>
                            @endif
                            @if ($category)
                                <span aria-hidden="true">·</span><span
                                    class="rounded px-2 py-0.5 font-medium {{ $category === 'income' ? 'bg-emerald-100 text-emerald-800' : ($category === 'expense' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700') }}">{{ ucfirst($category) }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-0.5 self-start sm:self-center">
                        @if ($isUnread)
                            <button type="button" onclick="event.stopPropagation(); markNotificationRead({{ $notification->id }}, this)"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-violet-200 bg-violet-100 text-violet-700 transition hover:border-violet-300 hover:bg-violet-200 hover:text-violet-900"
                                title="Mark as read" aria-label="Mark as read">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="m5 12 4 4L19 6" />
                                </svg>
                            </button>
                        @else
                            <span class="inline-flex h-9 w-9" aria-hidden="true"></span>
                        @endif
                        <a href="{{ route('notifications.show', $notification->id) }}" onclick="event.stopPropagation()"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-sky-200 bg-sky-50 text-sky-700 transition hover:bg-sky-100 hover:text-sky-900"
                            title="View" aria-label="View notification">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M2.5 12s3.4-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.4 6.5-9.5 6.5S2.5 12 2.5 12Z" />
                                <circle cx="12" cy="12" r="2.5" stroke-width="1.8" />
                            </svg>
                        </a>
                        <button type="button" onclick="event.stopPropagation(); deleteNotification({{ $notification->id }})"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-rose-200 bg-rose-50 text-rose-700 transition hover:bg-rose-100 hover:text-rose-900"
                            title="Delete" aria-label="Delete notification">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M4 7h16M10 11v6m4-6v6M5 7l1 13h12l1-13M9 7V4h6v3" />
                            </svg>
                        </button>
                    </div>
                </article>
            @empty
                <div class="px-5 py-16 text-center">
                    <svg class="mx-auto h-10 w-10 text-gray-400" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 00-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 01-6 0v-1m6 0H9" />
                    </svg>
                    <h2 class="mt-3 text-sm font-semibold text-gray-900">No notifications</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        @if (request('filter') === 'unread')
                            You don't have any unread notifications.
                        @elseif(request('filter') === 'read')
                            You don't have any read notifications.@elseYou're all caught up!
                        @endif
                    </p>
                </div>
            @endforelse
        </section>
        @if ($notifications->hasPages())
            <div class="mt-5">{{ $notifications->links() }}</div>
        @endif
    </div>

    <script>
        const notificationFilters = document.getElementById('notification-filters');
        const notificationDateInput = document.getElementById('dateSelect');
        const requestedNotificationDates = @json(request('dateSelect'));

        document.querySelectorAll('#notification-filters select').forEach(select => {
            select.addEventListener('change', () => notificationFilters.requestSubmit());
        });
        notificationDateInput?.addEventListener('dateRangeSelected', () => {
            if (notificationDateInput._flatpickr?.selectedDates.length === 2) notificationFilters.requestSubmit();
        });

        document.querySelectorAll('[data-notification-row]').forEach(row => {
            row.addEventListener('click', event => {
                if (event.target.closest('button, a, input, select')) return;
                window.location.href = row.dataset.url;
            });
            row.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    window.location.href = row.dataset.url;
                }
            });
        });

        document.addEventListener('DOMContentLoaded', () => {
            if (requestedNotificationDates && notificationDateInput?._flatpickr) {
                notificationDateInput._flatpickr.setDate(requestedNotificationDates.split(' - '), false);
            }
        });

        function markNotificationRead(id, button) {
            fetch(`/notifications/${id}/mark-read`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                })
                .then(response => {
                    if (!response.ok) throw new Error('Request failed');
                    button.closest('[data-notification-row]')?.remove();
                })
                .catch(() => Swal.fire('Error', 'Could not mark notification as read.', 'error'));
        }

        function deleteNotification(id) {
            Swal.fire({
                title: 'Delete notification?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Delete',
                cancelButtonText: 'Cancel'
            }).then(result => {
                if (!result.isConfirmed) return;
                fetch(`/notifications/${id}`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    })
                    .then(response => response.json()).then(data => {
                        if (data.success) location.reload();
                        else throw new Error('Delete failed');
                    })
                    .catch(() => Swal.fire('Error', 'Failed to delete notification.', 'error'));
            });
        }
    </script>
</x-app-layout>
