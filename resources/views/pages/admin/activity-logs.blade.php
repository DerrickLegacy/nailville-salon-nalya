<x-app-layout>
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
        <!-- Page Header -->
        <div class="mb-6">
            <nav class="flex mb-2" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-2 text-sm">
                    <li><a href="#" class="text-gray-500 hover:text-purple-600">Admin</a></li>
                    <li class="flex items-center">
                        <span class="text-gray-400 mx-2">›</span>
                        <span class="text-gray-500">Activity Logs</span>
                    </li>
                </ol>
            </nav>
            <h1 class="text-3xl font-bold text-gray-800 dark:text-gray-100">
                Activity Logs
            </h1>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                Track all system activities including edits, deletions, and updates
            </p>
        </div>

        <!-- Filters Section -->
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-4 mb-6">
            <div class="flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Action</label>
                    <select id="filterAction" class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:ring-1 focus:ring-purple-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                        <option value="">All Actions</option>
                        <option value="create">Create</option>
                        <option value="update">Update</option>
                        <option value="delete">Delete</option>
                        <option value="login">Login</option>
                        <option value="logout">Logout</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Model Type</label>
                    <select id="filterModelType" class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:ring-1 focus:ring-purple-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                        <option value="">All Models</option>
                        <option value="Transaction">Transaction</option>
                        <option value="Employee">Employee</option>
                        <option value="User">User</option>
                        <option value="Service">Service</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[140px]">
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">From Date</label>
                    <input type="date" id="filterFromDate" class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:ring-1 focus:ring-purple-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                </div>
                <div class="flex-1 min-w-[140px]">
                    <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">To Date</label>
                    <input type="date" id="filterToDate" class="w-full px-2 py-1.5 text-sm border border-gray-300 rounded focus:ring-1 focus:ring-purple-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-100">
                </div>
                <div class="flex gap-2">
                    <button id="applyFiltersBtn" class="px-3 py-1.5 text-sm bg-purple-600 text-white rounded hover:bg-purple-700 transition-colors">
                        Apply
                    </button>
                    <button id="resetFiltersBtn" class="px-3 py-1.5 text-sm bg-gray-200 text-gray-800 rounded hover:bg-gray-300 transition-colors">
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <!-- Activity Logs Table -->
        <div class="bg-white dark:bg-gray-800 shadow-lg rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table id="activityLogsTable" class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Model</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Model ID</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Time</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200">
                        <!-- DataTables will populate this -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Details Modal -->
    <div id="detailsModal" class="fixed inset-0 hidden z-50" style="backdrop-filter: blur(4px);">
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Activity Log Details</h3>
                        <button id="closeModal" type="button" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div id="modalContent" class="space-y-4">
                        <!-- Content will be populated by JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            let table = $('#activityLogsTable').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100, 250],
                order: [[0, 'desc']],
                ajax: {
                    url: "{{ route('admin.activity-logs.list') }}",
                    data: function(d) {
                        d.action = $('#filterAction').val();
                        d.model_type = $('#filterModelType').val();
                        d.from_date = $('#filterFromDate').val();
                        d.to_date = $('#filterToDate').val();
                    }
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'user_name', name: 'user_name' },
                    { 
                        data: 'action', 
                        name: 'action',
                        render: function(data) {
                            const colors = {
                                'create': 'bg-green-100 text-green-800',
                                'update': 'bg-blue-100 text-blue-800',
                                'delete': 'bg-red-100 text-red-800',
                                'login': 'bg-purple-100 text-purple-800',
                                'logout': 'bg-gray-100 text-gray-800'
                            };
                            const color = colors[data] || 'bg-gray-100 text-gray-800';
                            return `<span class="px-2 py-1 ${color} rounded-full text-xs font-semibold uppercase">${data}</span>`;
                        }
                    },
                    { data: 'model_type', name: 'model_type' },
                    { data: 'model_id', name: 'model_id' },
                    { data: 'ip_address', name: 'ip_address' },
                    { data: 'created_at', name: 'created_at' },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row) {
                            return `
                                <button onclick="viewDetails(${row.id})" 
                                    class="px-3 py-1 bg-purple-500 text-white rounded hover:bg-purple-600 text-sm">
                                    View Details
                                </button>
                            `;
                        }
                    }
                ]
            });

            // Apply filters
            $('#applyFiltersBtn').click(function() {
                table.ajax.reload();
            });

            // Reset filters
            $('#resetFiltersBtn').click(function() {
                $('#filterAction').val('');
                $('#filterModelType').val('');
                $('#filterFromDate').val('');
                $('#filterToDate').val('');
                table.ajax.reload();
            });

            // Close modal
            $('#closeModal').click(function() {
                $('#detailsModal').addClass('hidden');
            });
        });

        // View details function
        function viewDetails(id) {
            $.ajax({
                url: `/admin/activity-logs/${id}`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        const log = response.log;
                        let html = `
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">ID</label>
                                    <p class="text-gray-900 dark:text-gray-100">${log.id}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">User</label>
                                    <p class="text-gray-900 dark:text-gray-100">${log.user_name}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Action</label>
                                    <p class="text-gray-900 dark:text-gray-100 uppercase font-semibold">${log.action}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Model</label>
                                    <p class="text-gray-900 dark:text-gray-100">${log.model_type}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Model ID</label>
                                    <p class="text-gray-900 dark:text-gray-100">${log.model_id || 'N/A'}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">IP Address</label>
                                    <p class="text-gray-900 dark:text-gray-100">${log.ip_address}</p>
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Date & Time</label>
                                    <p class="text-gray-900 dark:text-gray-100">${log.created_at}</p>
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">User Agent</label>
                                    <p class="text-gray-900 dark:text-gray-100 text-xs">${log.user_agent || 'N/A'}</p>
                                </div>
                            </div>
                        `;

                        if (log.changes && Object.keys(log.changes).length > 0) {
                            html += `
                                <div class="mt-6">
                                    <h4 class="text-md font-semibold text-gray-800 dark:text-gray-100 mb-3">Changes</h4>
                                    <div class="space-y-2">
                            `;
                            for (const [field, change] of Object.entries(log.changes)) {
                                html += `
                                    <div class="bg-gray-50 dark:bg-gray-700 p-3 rounded">
                                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">${field}</label>
                                        <div class="flex items-center space-x-2">
                                            <div class="flex-1">
                                                <span class="text-xs text-gray-500">Old:</span>
                                                <p class="text-sm text-red-600 dark:text-red-400">${change.old || 'null'}</p>
                                            </div>
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                            </svg>
                                            <div class="flex-1">
                                                <span class="text-xs text-gray-500">New:</span>
                                                <p class="text-sm text-green-600 dark:text-green-400">${change.new || 'null'}</p>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            }
                            html += `
                                    </div>
                                </div>
                            `;
                        }

                        $('#modalContent').html(html);
                        $('#detailsModal').removeClass('hidden');
                    }
                },
                error: function() {
                    alert('Failed to load activity log details');
                }
            });
        }
    </script>
</x-app-layout>
