<?php

namespace App\Http\Controllers;

use App\Models\ContentEntry;
use App\Models\Course;
use App\Models\LeadCall;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    private const FORM_STATUSES = ['new' => 'New lead', 'action_taken' => 'Action taken'];

    public function dailyOperations(Request $request)
    {
        $statuses = LeadCall::STATUSES;
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys($statuses))],
            'follow_up_date' => 'nullable|date_format:Y-m-d',
            'called_by' => 'nullable|string|max:255',
            'created_from' => 'nullable|date_format:Y-m-d',
            'created_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('created_from'), 'after_or_equal:created_from'),
            ],
            'export' => 'nullable|in:csv',
        ]);

        $query = LeadCall::with('course')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->withStatus($status))
            ->when($filters['follow_up_date'] ?? null, fn ($query, $date) => $query->where('follow_up_date', $date))
            ->when(isset($filters['called_by']), fn ($query) => $query->where('called_by', $filters['called_by']))
            ->when($filters['created_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['created_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('id');

        if (($filters['export'] ?? null) === 'csv') {
            return $this->exportCalls($query);
        }

        $calls = $query->paginate(25)->appends($filters);
        $callers = LeadCall::query()->distinct()->orderBy('called_by')->pluck('called_by');
        return view('admin.leads.daily-operations', compact('calls', 'callers', 'filters', 'statuses'));
    }

    private function exportCalls(Builder $query)
    {
        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['ID', 'Mobile number', 'Name', 'Course interest', 'Remarks', 'Status', 'Follow-up date', 'Called by', 'Created date'], ',', '"', '');

            foreach ($query->lazyByIdDesc() as $call) {
                $row = [
                    $call->id,
                    $call->mobile,
                    $call->name,
                    $call->course?->name,
                    $call->remarks,
                    LeadCall::STATUSES[$call->status],
                    $call->follow_up_date,
                    $call->called_by,
                    $call->created_at?->toDateString(),
                ];

                // Keep exported text from being interpreted as a spreadsheet formula.
                $row = array_map(static function ($value) {
                    if (is_string($value) && preg_match('/^[\x00-\x20]*[=+\-@]|^[\t\r\n]/', $value)) {
                        return "'".$value;
                    }
                    return $value;
                }, $row);
                fputcsv($output, $row, ',', '"', '');
            }

            fclose($output);
        }, 'daily-operations.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function createCall()
    {
        return $this->callForm(new LeadCall);
    }

    public function showCall(LeadCall $call)
    {
        return $this->callForm($call, true);
    }

    public function editCall(LeadCall $call)
    {
        return $this->callForm($call);
    }

    private function callForm(LeadCall $call, bool $readOnly = false)
    {
        $courses = Course::orderBy('name')->get(['id', 'name']);
        $statuses = LeadCall::STATUSES;
        return view('admin.leads.call-form', compact('call', 'courses', 'statuses', 'readOnly'));
    }

    public function saveCall(Request $request, LeadCall $call)
    {
        $data = $request->validate([
            'mobile' => 'required|string|max:25',
            'name' => 'nullable|string|max:120',
            'course_id' => 'nullable|integer|exists:courses,id',
            'remarks' => 'nullable|string|max:3000',
            'status' => ['required', Rule::in(array_keys(LeadCall::STATUSES))],
            'follow_up_date' => 'exclude_unless:status,callback_requested|required|date_format:Y-m-d',
        ]);

        $call->fill($data + [
            'follow_up_date' => null,
            'called_by' => $request->user()->name,
        ])->save();

        return redirect()->route('admin.leads.daily.index')->with('success', 'Call saved.');
    }

    public function formLeads()
    {
        $leads = ContentEntry::where('type', 'enquiry')->orderByDesc('id')->paginate(25);
        $statuses = self::FORM_STATUSES;
        return view('admin.leads.form-leads', compact('leads', 'statuses'));
    }

    public function updateFormLead(Request $request, int $lead)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(self::FORM_STATUSES))]]);

        DB::transaction(function () use ($request, $lead, $data) {
            $entry = ContentEntry::where('type', 'enquiry')->lockForUpdate()->findOrFail($lead);
            $currentStatus = $entry->status === 'draft' ? 'new' : $entry->status;
            if ($currentStatus !== $data['status']) {
                $entry->update([
                    'status' => $data['status'],
                    'data' => array_replace($entry->data ?? [], ['action_taken_by' => $request->user()->name]),
                ]);
            }
        });

        return back()->with('success', 'Lead status saved.');
    }
}
