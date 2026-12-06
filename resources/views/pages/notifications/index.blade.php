<x-app-layout class="bg-gray-50">
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        
        <!-- Header -->
        <div class="mb-6">
            <nav class="flex mb-2" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-2 text-sm text-gray-500">
                    <li><a href="{{ route('dashboard') }}" class="hover:text-gray-700">Dashboard</a></li>
                    <li class="flex items-center">
                        <span class="text-gray-400 mx-2">/</span>
                        <span class="text-gray-700">Notifications</span>
                    </li>
                </ol>
            </nav>
            <h1 class="text-2xl font-semibold text-gray-900">Notifications</h1>
            <p class="text-sm text-gray-500 mt-1">You have {{ $unreadCount }} unread messages.</p>
        </div>

        <!-- Filter Tabs and Mark All Read Button -->
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2">
                <a href="{{ route('notifications.index') }}" 
                   class="px-4 py-2 text-sm font-medium rounded-md {{ !request('filter') ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-300' }}">
                    All
                </a>
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" 
                   class="px-4 py-2 text-sm font-medium rounded-md {{ request('filter') === 'unread' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-300' }}">
                    Unread
                </a>
                <a href="{{ route('notifications.index', ['filter' => 'read']) }}" 
                   class="px-4 py-2 text-sm font-medium rounded-md {{ request('filter') === 'read' ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-300' }}">
                    Read
                </a>
            </div>

            @if($unreadCount > 0)
            <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                @csrf
                <button type="submit"
                    class="px-4 py-2 bg-[#8200DB] text-white text-sm font-medium rounded-md hover:bg-[#6a00b8] transition-colors">
                    Mark all as read
                </button>
            </form>
            @endif
        </div>

        <!-- Notifications List -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            @forelse($notifications as $notification)
            
            @php 
                $isUnread = !$notification->isReadBy(auth()->id());
            @endphp

            <!-- Notification Row -->
            <div class="group flex items-start gap-4 p-5 border-b border-gray-200 last:border-0 hover:bg-gray-50 transition-colors {{ $isUnread ? 'bg-blue-50/30' : '' }}">
                
                <!-- Avatar with Initials -->
                <div class="flex-shrink-0">
                    @if($notification->actor)
                        <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center text-purple-600 font-semibold text-sm">
                            {{ strtoupper(substr($notification->actor->name, 0, 2)) }}
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 font-semibold text-sm">
                            AD
                        </div>
                    @endif
                </div>

                <!-- Content -->
                <div class="flex-1 min-w-0">
                    <!-- Title -->
                    <h3 class="text-sm font-semibold text-gray-900 mb-2">
                        {{ $notification->title }}
                    </h3>

                    <!-- Description -->
                    <p class="text-sm text-gray-600 mb-3">
                        {{ $notification->message }}
                    </p>

                    <!-- Meta Info Row -->
                    <div class="flex items-center flex-wrap gap-x-4 gap-y-2 text-sm">
                        <!-- User Name with Icon -->
                        @if($notification->actor)
                        <div class="flex items-center gap-1.5 text-gray-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span class="font-medium">{{ $notification->actor->name }}</span>
                        </div>
                        @endif

                        <!-- Time with Icon -->
                        <div class="flex items-center gap-1.5 text-gray-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ $notification->created_at->diffForHumans() }}</span>
                        </div>

                        <!-- Amount -->
                        @if($notification->amount)
                        <div class="font-semibold {{ $notification->category === 'income' ? 'text-green-600' : 'text-orange-600' }}">
                            UGX {{ number_format($notification->amount, 0) }}
                        </div>
                        @endif

                        <!-- Receipt ID -->
                        @if($notification->receipt_id)
                        <div class="text-purple-600 font-medium">
                            Receipt: {{ $notification->receipt_id }}
                        </div>
                        @endif

                        <!-- Category Badge -->
                        @if($notification->category)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                            {{ $notification->category === 'income' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700' }}">
                            {{ ucfirst($notification->category) }}
                        </span>
                        @endif
                    </div>
                </div>

                <!-- Action Buttons - Always Visible -->
                <div class="flex items-center gap-2 flex-shrink-0">
                    <a href="{{ route('notifications.show', $notification->id) }}" 
                       class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-md transition-colors"
                       title="View">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </a>
                    
                    <button onclick="deleteNotification({{ $notification->id }})"
                        class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-md transition-colors"
                        title="Delete">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>

            </div>
            @empty
            <div class="text-center py-16 px-4">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <h3 class="mt-4 text-sm font-medium text-gray-900">No notifications</h3>
                <p class="mt-1 text-sm text-gray-500">
                    @if(request('filter') === 'unread')
                        You don't have any unread notifications
                    @elseif(request('filter') === 'read')
                        You don't have any read notifications
                    @else
                        You're all caught up!
                    @endif
                </p>
            </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($notifications->hasPages())
        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function deleteNotification(id) {
            Swal.fire({
                title: 'Delete Notification?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/notifications/${id}`, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Deleted!',
                                    text: 'Notification has been deleted.',
                                    icon: 'success',
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire('Error!', 'Failed to delete notification.', 'error');
                        });
                }
            });
        }
    </script>
</x-app-layout>