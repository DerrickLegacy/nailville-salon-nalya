<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Employee;
use App\Models\Service;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;


class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $loggedInUser = Auth::user()->name;

        // Get active employees
        $employees = Employee::where('work_status', 'Active')->get()->map(fn($e) => [
            'id'   => $e->employee_id,
            'name' => $e->full_name,
            'salary' => $e->salary,
            'type' => 'employee', // Add type to differentiate
        ]);

        // Get active system users who can initiate transactions
        $systemUsers = User::where('activity', 'Active')
            ->where('can_initiate_transactions', true)
            ->get()->map(fn($u) => [
                'id'   => 'user_' . $u->id, // Prefix to avoid ID conflicts
                'user_id' => $u->id,
                'name' => $u->name . ' (Manager)',
                'salary' => 0,
                'type' => 'user',
            ]);

        // Merge employees and system users
        $allUsers = $employees->concat($systemUsers);


        // $transactionType = ;

        $services = Service::where([
            ['trans_type', strtolower($request->route('transaction_type')) ?? strtolower($request->get('transaction_type', 'Income'))],
            ['status', 'Active']
        ])->orderBy('name')->get();


        $latestExpenseId = Transaction::where('transaction_type', 'Expense')
            ->selectRaw('CAST(SUBSTRING(receipt_id, 5) AS UNSIGNED) as numeric_id')
            ->orderByDesc('numeric_id')
            ->value('numeric_id');

        $nextNumeric = $latestExpenseId ? (int)$latestExpenseId + 1 : 1;
        $formattedExpenseId = "EXP-" . str_pad($nextNumeric, 4, "0", STR_PAD_LEFT);

        // dd($formattedExpenseId);

        $transactionType = $request->route('transaction_type')
            ?? $request->get('transaction_type', 'Income');

        $view = $transactionType === 'Income'
            ? 'pages.transactions.transactions-income'
            : 'pages.transactions.transactions-expense';

        return response()->view($view, [
            'transactionType'       => $transactionType,
            'name'                  => $loggedInUser,
            'employees'             => $employees,
            'systemUsers'           => $systemUsers,
            'allUsers'              => $allUsers,
            'services'              => $services,
            'exp_transaction_id'    => $formattedExpenseId,
            'exp_transaction_raw'   => $nextNumeric,
        ]);
    }

    public function getRecords(Request $request)
    {
        if (!$request->ajax()) {
            return response()->json(['message' => 'Invalid request'], 400);
        }

        // join transaction with services (both old single service and new multiple services)
        $query = Transaction::with([
            'employee:employee_id,first_name,last_name',
            'recordedBy:id,name',
            'initiatedByUser:id,name', // Add eager loading for manager who initiated
            'service:id,name as service_name,price,category_id',
            'services:id,name,price' // Add eager loading for multiple services

        ])->orderBy('id', 'desc'); // Order by transaction ID descending (newest first)

        // 🔹 Ordering
        $columns = [
            0 => 'date', // Changed back to 'date' column
            1 => 'service_name', //issue:use sevice name from service table
            2 => 'receipt_id',
            3 => 'employee_id',
            4 => 'customer_name',
            5 => 'payment_method',
            6 => 'amount',
        ];

        $orderColIndex = $request->input('order.0.column');
        $orderDir      = $request->input('order.0.dir', 'desc'); // Changed default to desc

        if (isset($columns[$orderColIndex])) {
            $query->orderBy($columns[$orderColIndex], $orderDir);
        } else {
            $query->orderBy('id', 'desc'); // Changed to id desc
        }

        // 🔹 Search filter - Use DataTables native search
        if ($request->filled('search') && !empty($request->input('search.value'))) {
            $searchValue = $request->input('search.value');
            $query->where(function ($q) use ($searchValue) {
                $q->where('id', '=', $searchValue)
                    ->orWhere('transaction_id', 'like', "%{$searchValue}%")
                    ->orWhere('receipt_id', 'like', "%{$searchValue}%")
                    ->orWhere('transaction_type', 'like', "%{$searchValue}%")
                    ->orWhere('payment_method', 'like', "%{$searchValue}%")
                    ->orWhere('customer_name', 'like', "%{$searchValue}%")
                    ->orWhere('notes', 'like', "%{$searchValue}%")
                    ->orWhereRaw("CAST(amount AS CHAR) LIKE ?", ["%{$searchValue}%"])
                    ->orWhereHas('employee', function ($empQuery) use ($searchValue) {
                        $empQuery->where('first_name', 'like', "%{$searchValue}%")
                            ->orWhere('last_name', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('recordedBy', function ($userQuery) use ($searchValue) {
                        $userQuery->where('name', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('service', function ($serviceQuery) use ($searchValue) {
                        $serviceQuery->where('name', 'like', "%{$searchValue}%")
                            ->orWhere('service_code', 'like', "%{$searchValue}%");
                    })
                    ->orWhereHas('services', function ($serviceQuery) use ($searchValue) {
                        $serviceQuery->where('name', 'like', "%{$searchValue}%")
                            ->orWhere('service_code', 'like', "%{$searchValue}%");
                    });
            });
        }

        // 🔹 Filters
        if ($request->filled('cashTypeFilter')) {
            $query->where('payment_method', $request->cashTypeFilter);
        }

        if ($request->filled('expenseTypeFilter')) {
            $query->where('service_description', $request->expenseTypeFilter);
        }

        if ($request->filled('fromDate') || $request->filled('toDate')) {
            $from = $request->filled('fromDate') ? \Carbon\Carbon::parse($request->fromDate)->startOfDay() : null;
            $to   = $request->filled('toDate') ? \Carbon\Carbon::parse($request->toDate)->endOfDay() : null;

            if (!$from && $to) $from = $to->copy()->startOfDay();
            if (!$to && $from) $to = $from->copy()->endOfDay();

            // Use date column for filtering with proper date format
            $query->whereBetween('date', [
                $from->format('Y-m-d H:i:s'),
                $to->format('Y-m-d H:i:s')
            ]);
        }

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->transaction_type);
        }

        // 🔹 Total records
        $recordsTotal = Transaction::count();
        $recordsFiltered = $query->count();

        // 🔹 Sum of amount for filtered records (all pages)
        $totalAmountAllPages = $query->sum('amount');

        // 🔹 Pagination
        $start  = $request->get('start', 0);
        $length = $request->get('length', 10);

        $transactions = $query->skip($start)->take($length)->get();

        // 🔹 Format dates - Show date column with time
        $transactionsFormatted = $transactions->map(function ($txn) {
            // Convert to array including relationships
            $data = [
                'id' => $txn->id,
                'date' => $txn->date ? $txn->date->format('Y-m-d H:i') : null, // Show date with time
                'created_at' => $txn->created_at ? $txn->created_at->format('Y-m-d H:i') : null,
                'employee_id' => $txn->employee_id,
                'employee' => $txn->employee,
                'initiated_by_user_id' => $txn->initiated_by_user_id,
                'initiatedByUser' => $txn->initiatedByUser,
                'recorded_by' => $txn->recorded_by,
                'recordedBy' => $txn->recordedBy,
                'transaction_id' => $txn->transaction_id,
                'receipt_id' => $txn->receipt_id,
                'customer_name' => $txn->customer_name,
                'amount' => $txn->amount,
                'transaction_type' => $txn->transaction_type,
                'payment_method' => $txn->payment_method,
                'service_description' => $txn->service_description,
                'service' => $txn->service,
                'services' => $txn->services, // Multiple services
                'services_display' => $txn->services_display, // Comma-separated string
                'notes' => $txn->notes,
            ];
            
            return $data;
        });

        // Totals
        $totalIncome = Transaction::where('transaction_type', 'Income')->sum('amount');
        $totalExpense = Transaction::where('transaction_type', 'Expense')->sum('amount');

        return response()->json([
            'draw'               => intval($request->get('draw')),
            'recordsTotal'       => $recordsTotal,
            'recordsFiltered'    => $recordsFiltered,
            'data'               => $transactionsFormatted,
            'totalAmountAllPages' => $totalAmountAllPages,
            'totalIncome'        => $totalIncome,
            'totalExpense'       => $totalExpense,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'transaction_type'  => 'required|in:Income,Expense',
            'employee_id'       => 'nullable|string',
            'service_ids'       => 'required|array|min:1',
            'service_ids.*'     => 'required|exists:services,id',
            'service_prices'    => 'required|array|min:1',
            'service_prices.*'  => 'required|numeric|min:0',
            'receipt_id'        => 'nullable|string|max:100',
            'customer_name'     => 'nullable|string|max:150',
            'payment_method'    => 'required|in:Cash,MobileMoney,Card,Bank,Other',
            'notes'             => 'nullable|string',
            'date'              => 'nullable|date',
        ]);

        // Check if any selected service is miscellaneous/unknown/others and validate notes requirement
        if ($validated['transaction_type'] === 'Expense' && !empty($validated['service_ids'])) {
            $services = Service::whereIn('id', $validated['service_ids'])->get();
            $requiresNotes = $services->contains(function ($service) {
                $serviceName = strtolower($service->name);
                return str_contains($serviceName, 'miscellaneous') || 
                       str_contains($serviceName, 'unknown') || 
                       str_contains($serviceName, 'others') ||
                       str_contains($serviceName, 'other');
            });
            
            if ($requiresNotes && empty(trim($validated['notes'] ?? ''))) {
                return redirect()->back()
                    ->withErrors(['notes' => 'Description/Notes are required for Miscellaneous, Unknown, or Other expense types. Please provide clear details about this expense.'])
                    ->withInput();
            }
        }

        // Handle employee_id - could be employee ID or user_X format
        $employeeId = null;
        $initiatedByUserId = null;
        
        if (!empty($validated['employee_id'])) {
            if (strpos($validated['employee_id'], 'user_') === 0) {
                // Extract user ID from "user_123" format
                $initiatedByUserId = (int) str_replace('user_', '', $validated['employee_id']);
                $employeeId = null;
            } else {
                // It's an employee ID
                $employeeId = $validated['employee_id'];
                $initiatedByUserId = null;
            }
        }

        // Calculate total from service prices
        $totalAmount = array_sum($validated['service_prices']);

        // Generate a unique transaction_id
        $transactionId = strtoupper(Str::random(10));

        // Store first service ID for legacy service_description field
        $firstServiceId = !empty($validated['service_ids'][0]) ? $validated['service_ids'][0] : null;

        $transaction = Transaction::create([
            'employee_id'        => $employeeId,
            'initiated_by_user_id' => $initiatedByUserId,
            'recorded_by'        => Auth::id(),
            'transaction_id'     => $transactionId,
            'receipt_id'         => $validated['receipt_id'] ?? null,
            'customer_name'      => $validated['customer_name'] ?? null,
            'amount'             => $totalAmount,
            'transaction_type'   => $validated['transaction_type'],
            'payment_method'     => $validated['payment_method'],
            'service_description' => $firstServiceId, // Store first service ID for backward compatibility
            'notes'              => $validated['notes'] ?? null,
            'date'               => isset($validated['date']) 
                ? \Carbon\Carbon::parse($validated['date'])->setTime(now()->hour, now()->minute, now()->second)->format('Y-m-d H:i:s')
                : now(),
            'created_at'         => now(),
        ]);

        // Attach services to transaction with user-entered prices
        foreach ($validated['service_ids'] as $index => $serviceId) {
            $price = $validated['service_prices'][$index] ?? 0;
            if ($serviceId && $price > 0) {
                $transaction->services()->attach($serviceId, [
                    'quantity' => 1,
                    'price_at_time' => $price,
                ]);
            }
        }

        // Get service names for notification
        $serviceNames = Service::whereIn('id', $validated['service_ids'])->pluck('name')->toArray();
        
        // Create notification
        Notification::create([
            'type' => 'transaction',
            'action_type' => 'created',
            'resource_type' => 'transaction',
            'resource_id' => $transaction->id,
            'actor_id' => Auth::id(),
            'amount' => $totalAmount,
            'receipt_id' => $validated['receipt_id'] ?? null,
            'title' => "New {$transaction->transaction_type} Created",
            'message' => "A new {$transaction->transaction_type} transaction of UGX " . number_format($totalAmount, 0) . " has been recorded with " . count($validated['service_ids']) . " service(s).",
            'data' => [
                'transaction_id' => $transaction->id,
                'action' => 'create',
                'payment_method' => $validated['payment_method'],
                'customer_name' => $validated['customer_name'] ?? null,
            ],
            'details' => [
                'services' => $serviceNames,
                'payment_method' => $validated['payment_method'],
                'customer_name' => $validated['customer_name'] ?? 'Walk-in Customer',
                'employee' => $employeeId ? Employee::find($employeeId)->name : ($initiatedByUserId ? User::find($initiatedByUserId)->name : 'N/A'),
            ],
            'priority' => 'medium',
            'category' => $transaction->transaction_type === 'Income' ? 'income' : 'expense',
            'is_read' => false
        ]);

        return redirect()->back()->with('success', 'Transaction saved successfully!');
    }

    public function show($id)
    {
        $transaction = Transaction::with(['employee', 'recordedBy', 'initiatedByUser'])->find($id);
        return view('pages.transactions.details', compact('transaction'));
    }

    public function delete($id)
    {
        $transaction = Transaction::find($id);
        if ($transaction) {
            $transactionData = $transaction->toArray();
            $transaction->delete();

            // Create notification
            Notification::create([
                'type' => 'transaction',
                'action_type' => 'deleted',
                'resource_type' => 'transaction',
                'resource_id' => $transactionData['id'],
                'actor_id' => Auth::id(),
                'amount' => $transactionData['amount'],
                'receipt_id' => $transactionData['receipt_id'] ?? null,
                'title' => "Transaction Deleted",
                'message' => "A {$transactionData['transaction_type']} transaction of UGX " . number_format($transactionData['amount'], 0) . " has been deleted.",
                'data' => [
                    'transaction_id' => $transactionData['id'],
                    'action' => 'delete',
                    'payment_method' => $transactionData['payment_method'] ?? null,
                ],
                'details' => [
                    'transaction_type' => $transactionData['transaction_type'],
                    'payment_method' => $transactionData['payment_method'] ?? 'N/A',
                    'deleted_by' => Auth::user()->name,
                ],
                'priority' => 'high',
                'category' => $transactionData['transaction_type'] === 'Income' ? 'income' : 'expense',
                'is_read' => false
            ]);

            return redirect()->back()->with('success', 'Transaction deleted successfully!');
        }
        return redirect()->back()->with('error', 'Transaction not found.');
    }

    public function edit($id)
    {
        // dd($id);
        $employees = Employee::where('work_status', 'Active')->get();
        $systemUsers = User::where('activity', 'Active')
            ->where('can_initiate_transactions', true)
            ->get();
        $services = Service::where('status', 'Active')->orderBy('name')->get();

        // dd($services);

        $transaction = Transaction::with(['employee', 'recordedBy'])->find($id);
        return  response()->view(
            'pages.transactions.edit',
            [
                'transaction'     => $transaction,
                'employees'       => $employees,
                'systemUsers'     => $systemUsers,
                'services'        => $services,
            ]
        );
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'receipt_id'        => 'nullable|string|max:100',
            'employee_id'       => 'nullable|string',
            'customer_name'     => 'nullable|string|max:150',
            'transaction_type'  => 'required|in:Income,Expense',
            'payment_method'    => 'required|in:Cash,MobileMoney,Card,Bank,Other',
            'service_ids'       => 'nullable|array|min:1',
            'service_ids.*'     => 'exists:services,id',
            'service_prices'    => 'nullable|array|min:1',
            'service_prices.*'  => 'numeric|min:0',
            'service_offered'   => 'nullable|string|max:255',
            'expense_type'      => 'nullable|string|max:255',
            'notes'             => 'nullable|string',
            'date'              => 'nullable|date',
        ]);

        // Check if any selected service is miscellaneous/unknown/others and validate notes requirement
        if ($validated['transaction_type'] === 'Expense' && !empty($validated['service_ids'])) {
            $services = Service::whereIn('id', $validated['service_ids'])->get();
            $requiresNotes = $services->contains(function ($service) {
                $serviceName = strtolower($service->name);
                return str_contains($serviceName, 'miscellaneous') || 
                       str_contains($serviceName, 'unknown') || 
                       str_contains($serviceName, 'others') ||
                       str_contains($serviceName, 'other');
            });
            
            if ($requiresNotes && empty(trim($validated['notes'] ?? ''))) {
                return redirect()->back()
                    ->withErrors(['notes' => 'Description/Notes are required for Miscellaneous, Unknown, or Other expense types. Please provide clear details about this expense.'])
                    ->withInput();
            }
        }

        // Handle employee_id - could be employee ID or user_X format
        $employeeId = null;
        $initiatedByUserId = null;
        
        if (!empty($validated['employee_id'])) {
            if (strpos($validated['employee_id'], 'user_') === 0) {
                // Extract user ID from "user_123" format
                $initiatedByUserId = (int) str_replace('user_', '', $validated['employee_id']);
                $employeeId = null;
            } else {
                // It's an employee ID
                $employeeId = $validated['employee_id'];
                $initiatedByUserId = null;
            }
        }

        $transaction = Transaction::findOrFail($id);
        $oldAmount = $transaction->amount;
        
        // Calculate total from service prices if provided
        $totalAmount = $oldAmount;
        if (isset($validated['service_prices']) && is_array($validated['service_prices'])) {
            $totalAmount = array_sum($validated['service_prices']);
        }
        
        // Determine service_description: use first service_id if available, otherwise keep old logic
        $serviceDescription = null;
        if (isset($validated['service_ids']) && !empty($validated['service_ids'][0])) {
            $serviceDescription = $validated['service_ids'][0];
        } else {
            // Fallback to old single-service logic
            $serviceDescription = $validated['transaction_type'] === 'Income'
                ? ($validated['service_offered'] ?? null)
                : ($validated['expense_type'] ?? null);
        }
        
        $transaction->update([
            'employee_id'        => $employeeId,
            'initiated_by_user_id' => $initiatedByUserId,
            'recorded_by'        => Auth::id(),
            'receipt_id'         => $validated['receipt_id'] ?? null,
            'customer_name'      => $validated['customer_name'] ?? null,
            'amount'             => $totalAmount,
            'transaction_type'   => $validated['transaction_type'],
            'payment_method'     => $validated['payment_method'],
            'service_description' => $serviceDescription,
            'notes'              => $validated['notes'] ?? null,
            'date'               => \Carbon\Carbon::parse($validated['date'])->setTime(now()->hour, now()->minute, now()->second)->format('Y-m-d H:i:s') ?? now(),
        ]);

        // Update services if service_ids provided (multi-service feature)
        if (isset($validated['service_ids']) && is_array($validated['service_ids'])) {
            // Sync services with user-entered prices
            $syncData = [];
            foreach ($validated['service_ids'] as $index => $serviceId) {
                $price = $validated['service_prices'][$index] ?? 0;
                if ($serviceId && $price > 0) {
                    $syncData[$serviceId] = [
                        'quantity' => 1,
                        'price_at_time' => $price,
                        'created_at' => now(),
                    ];
                }
            }
            $transaction->services()->sync($syncData);
        }

        // Get service names for notification if services were updated
        $serviceNames = [];
        if (isset($validated['service_ids']) && is_array($validated['service_ids'])) {
            $serviceNames = Service::whereIn('id', $validated['service_ids'])->pluck('name')->toArray();
        }
        
        // Create notification
        Notification::create([
            'type' => 'transaction',
            'action_type' => 'updated',
            'resource_type' => 'transaction',
            'resource_id' => $transaction->id,
            'actor_id' => Auth::id(),
            'amount' => $transaction->amount,
            'receipt_id' => $validated['receipt_id'] ?? null,
            'title' => "Transaction Updated",
            'message' => "A {$transaction->transaction_type} transaction has been updated from UGX " . number_format($oldAmount, 0) . " to UGX " . number_format($transaction->amount, 0) . ".",
            'data' => [
                'transaction_id' => $transaction->id,
                'action' => 'update',
                'old_amount' => $oldAmount,
                'new_amount' => $transaction->amount,
            ],
            'details' => [
                'services' => $serviceNames,
                'payment_method' => $validated['payment_method'],
                'customer_name' => $validated['customer_name'] ?? 'Walk-in Customer',
                'old_amount' => $oldAmount,
                'new_amount' => $transaction->amount,
                'updated_by' => Auth::user()->name,
            ],
            'priority' => 'medium',
            'category' => $transaction->transaction_type === 'Income' ? 'income' : 'expense',
            'is_read' => false
        ]);

        // Redirect based on transaction type
        if ($validated['transaction_type'] === 'Income') {
            return redirect()->route('transactions.income')
                ->with('success', 'Transaction saved successfully!');
        } else {
            return redirect()->route('transactions.expense')
                ->with('success', 'Transaction saved successfully!');
        }
    }
}
