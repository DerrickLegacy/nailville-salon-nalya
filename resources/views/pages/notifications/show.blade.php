<x-app-layout class="bg-white">
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <!-- Back Button & Header -->
        <div class="mb-6">
            <a href="{{ route('notifications.index') }}"
               class="inline-flex items-center gap-2 text-gray-600 hover:text-[#8200DB] transition-colors mb-4">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Back to Notifications
            </a>

            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Notification Details</h1>
        </div>

        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Notification Details (70%) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Main Card -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <!-- Header Section -->
                    <div class="bg-gradient-to-r from-[#8200DB] to-[#D90082] px-6 py-8 text-white">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    @if($notification->priority === 'high' || $notification->priority === 'critical')
                                    <span class="px-3 py-1 text-xs font-bold rounded-full bg-red-500 text-white">
                                        {{ strtoupper($notification->priority) }} PRIORITY
                                    </span>
                                    @endif

                                    @if($notification->category)
                                    <span class="px-3 py-1 text-xs font-bold rounded-full bg-white/20">
                                        {{ strtoupper($notification->category) }}
                                    </span>
                                    @endif
                                </div>

                                <h2 class="text-2xl font-bold mb-2">{{ $notification->title }}</h2>
                                <p class="text-purple-100">{{ $notification->message }}</p>
                            </div>

                            <!-- Action Type Icon -->
                            @if($notification->action_type)
                            <div class="flex-shrink-0 ml-4">
                                <div class="w-16 h-16 rounded-full bg-white/20 flex items-center justify-center">
                                    @if($notification->action_type === 'created')
                                        <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd" />
                                        </svg>
                                    @elseif($notification->action_type === 'updated')
                                        <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z" />
                                        </svg>
                                    @elseif($notification->action_type === 'deleted')
                                        <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                        </svg>
                                    @endif
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Details Section -->
                    <div class="p-6 space-y-6">
                        <!-- Actor Information -->
                        @if($notification->actor)
                        <div class="flex items-center gap-4 p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                            <img src="{{ $notification->actor->profile_photo_url ?? asset('images/default-avatar.png') }}"
                                 alt="{{ $notification->actor->name }}"
                                 class="w-16 h-16 rounded-full border-3 border-purple-300">
                            <div>
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $notification->action_type ? ucfirst($notification->action_type) . ' by' : 'Performed by' }}</p>
                                <p class="text-lg font-bold text-gray-900 dark:text-white">{{ $notification->actor->name }}</p>
                                <p class="text-sm text-gray-500">{{ $notification->actor->email }}</p>
                            </div>
                        </div>
                        @endif

                        <!-- Amount (if transaction) -->
                        @if($notification->amount)
                        <div class="p-6 bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 rounded-lg border-2 border-green-200">
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">Amount</p>
                            <p class="text-4xl font-bold text-green-700 dark:text-green-400">
                                UGX {{ number_format($notification->amount, 0) }}
                            </p>
                        </div>
                        @endif

                        <!-- Receipt/Resource Information -->
                        <div class="grid grid-cols-2 gap-4">
                            @if($notification->receipt_id)
                            <div class="p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Receipt ID</p>
                                <p class="text-lg font-bold text-purple-600 dark:text-purple-400">{{ $notification->receipt_id }}</p>
                            </div>
                            @endif

                            @if($notification->resource_type)
                            <div class="p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Resource Type</p>
                                <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ ucfirst($notification->resource_type) }}</p>
                            </div>
                            @endif

                            @if($notification->created_at)
                            <div class="p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Date & Time</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $notification->created_at->format('M d, Y') }}</p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $notification->created_at->format('h:i A') }}</p>
                            </div>
                            @endif

                            @if($notification->created_at)
                            <div class="p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Time Ago</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $notification->created_at->diffForHumans() }}</p>
                            </div>
                            @endif
                        </div>

                        <!-- Additional Details -->
                        @if($notification->details && is_array($notification->details) && count($notification->details) > 0)
                        <div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                                <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Transaction Details
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach($notification->details as $key => $value)
                                <div class="p-4 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-700/50 dark:to-gray-700/30 rounded-lg border border-gray-200 dark:border-gray-600">
                                    <div class="flex items-start gap-3">
                                        <div class="flex-shrink-0 mt-1">
                                            @if($key === 'services')
                                                <svg class="w-5 h-5 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                                                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/>
                                                </svg>
                                            @elseif($key === 'payment_method')
                                                <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4z"/>
                                                    <path fill-rule="evenodd" d="M18 9H2v5a2 2 0 002 2h12a2 2 0 002-2V9zM4 13a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z" clip-rule="evenodd"/>
                                                </svg>
                                            @elseif($key === 'customer_name' || $key === 'employee')
                                                <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
                                                </svg>
                                            @else
                                                <svg class="w-5 h-5 text-gray-600" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                                </svg>
                                            @endif
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">{{ ucwords(str_replace('_', ' ', $key)) }}</p>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                                @if(is_array($value))
                                                    <div class="flex flex-wrap gap-1 mt-1">
                                                        @foreach($value as $item)
                                                            <span class="inline-block px-2 py-1 bg-purple-100 text-purple-700 rounded-full text-xs font-medium">{{ $item }}</span>
                                                        @endforeach
                                                    </div>
                                                @elseif($key === 'old_amount' || $key === 'new_amount')
                                                    <span class="text-base">UGX {{ number_format($value, 0) }}</span>
                                                @else
                                                    {{ $value }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        <!-- Link to Resource -->
                        @if($notification->resource_type === 'transaction' && $notification->resource_id)
                        <div class="pt-4 border-t border-gray-200 dark:border-gray-700">
                            <a href="{{ route('transactions.details', $notification->resource_id) }}"
                               class="inline-flex items-center gap-2 px-6 py-3 bg-[#8200DB] text-white rounded-lg hover:bg-[#6a00b8] transition-colors shadow-md hover:shadow-lg">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                View Transaction Details
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right Column: Read By List (30%) -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 sticky top-6">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                                <path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd" />
                            </svg>
                            Read By
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            @php $readCount = $notification->reads->count(); @endphp
                            {{ $readCount }} {{ $readCount === 1 ? 'person' : 'people' }} read this
                        </p>
                    </div>

                    <div class="p-4 max-h-[600px] overflow-y-auto">
                        @forelse($notification->reads as $read)
                        <div class="flex items-start gap-3 p-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 rounded-lg transition-colors mb-2">
                            <img src="{{ $read->profile_photo_url ?? asset('images/default-avatar.png') }}"
                                 alt="{{ $read->name }}"
                                 class="w-10 h-10 rounded-full border-2 border-purple-200 flex-shrink-0">
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-gray-900 dark:text-white truncate">{{ $read->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $read->email }}</p>
                                <p class="text-xs text-purple-600 dark:text-purple-400 mt-1 flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd" />
                                    </svg>
    {{ \Carbon\Carbon::parse($read->pivot->read_at)->format('M d, H:i') }}
                                </p>
                            </div>
                            <div class="flex-shrink-0">
                                <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-8">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                            </svg>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">No one has read this yet</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>