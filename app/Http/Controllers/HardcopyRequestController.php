<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\HardcopyRequest;
use App\Services\Audit;
use App\Services\DocumentService;
use App\Support\CallingCodes;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HardcopyRequestController extends Controller
{
    public function __construct(private DocumentService $documents)
    {
    }

    public function show(Request $request, Enrollment $enrollment)
    {
        abort_unless((int) $enrollment->user_id === (int) $request->user()->id, 403);
        $hardcopy = HardcopyRequest::forEnrollment($enrollment);
        $available = $this->documents->studentDocuments($enrollment);
        abort_unless($hardcopy || $available->isNotEmpty(), 403, 'Original hardcopies are available once your fee is paid and your academic documents are ready.');

        $editable = (!$hardcopy || $hardcopy->addressEditable()) && $available->isNotEmpty();
        $student = $request->user();
        $profile = $student->profile ?? [];
        $address = $hardcopy?->delivery_address ?? [
            'recipient' => $student->name,
            'address' => $profile['address'] ?? '',
            'district' => $profile['district'] ?? '',
            'state' => $profile['state'] ?? '',
            'postal_code' => $profile['postal_code'] ?? '',
            'country' => $profile['country'] ?? $enrollment->country,
            'mobile' => $student->mobile,
        ];

        $countries = CallingCodes::all();
        $preferredCountry = $address['calling_country'] ?? ($hardcopy ? null : ($profile['calling_country'] ?? null));
        $preferredCountry = $preferredCountry ?? strtoupper((string) $address['country']);
        $mobile = (string) $address['mobile'];
        $localMobile = CallingCodes::nationalNumber($mobile, $countries[$preferredCountry]['code'] ?? null);
        $digits = preg_replace('/[^0-9]/', '', $mobile);
        $callingCode = substr($digits, 0, strlen($digits) - strlen($localMobile));
        $callingCountry = $preferredCountry;
        if ($callingCode !== '' && ($countries[$preferredCountry]['code'] ?? null) !== $callingCode) {
            $callingCountry = array_search($callingCode, array_map(fn ($country) => $country['code'], $countries), true) ?: $preferredCountry;
        }

        return response()->view('student.hardcopy', compact('enrollment', 'hardcopy', 'address', 'editable', 'countries', 'callingCountry', 'localMobile'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, Enrollment $enrollment)
    {
        $photoPath = null;
        try {
            $message = DB::transaction(function () use ($request, $enrollment, &$photoPath) {
                $enrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
                abort_unless((int) $enrollment->user_id === (int) $request->user()->id, 403);
                $hardcopy = HardcopyRequest::forEnrollment($enrollment);
                if ($hardcopy && $request->isMethod('post')) {
                    return 'Your original hardcopy request is already on file.';
                }
                if ($request->isMethod('patch')) {
                    abort_unless($hardcopy, 404);
                    abort_unless($hardcopy->addressEditable(), 403, 'Your delivery address is locked once the request is processed.');
                }

                $available = $this->documents->studentDocuments($enrollment);
                abort_if($available->isEmpty(), 403, 'Original hardcopies are available once your fee is paid and your academic documents are ready.');

                $countries = CallingCodes::all();
                $splitMobile = $request->has('calling_country');
                $address = $request->validate([
                    'recipient' => ['required', 'string', 'max:120'],
                    'address' => ['required', 'string', 'max:1500'],
                    'landmark' => ['nullable', 'string', 'max:150'],
                    'district' => ['required', 'string', 'max:120'],
                    'state' => ['nullable', 'string', 'max:120'],
                    'postal_code' => ['required', 'string', 'max:30'],
                    'country' => ['required', 'string', Rule::in(array_keys($countries))],
                    'calling_country' => ['sometimes', 'required', 'string', Rule::in(array_keys($countries))],
                    'mobile' => ['required', 'string', $splitMobile ? 'regex:/^[0-9]{5,15}$/' : 'regex:/^\+?[0-9]{5,20}$/'],
                    'photo' => $hardcopy?->photo_path
                        ? ['prohibited']
                        : ['required', 'image', 'mimes:jpg,jpeg,png', 'max:4096', 'dimensions:max_width=2400,max_height=2400'],
                ], ['photo.prohibited' => 'The uploaded photo cannot be changed.']);
                if ($splitMobile) {
                    $address['mobile'] = '+'.$countries[$address['calling_country']]['code'].$address['mobile'];
                }
                if (isset($address['photo'])) {
                    $photoPath = $address['photo']->store('hardcopy-photos', 'local');
                    abort_unless($photoPath, 500, 'The student photo could not be saved. Please try again.');
                }
                unset($address['photo']);

                if ($hardcopy) {
                    $hardcopy->update([
                        'delivery_address' => $address,
                        'document_types' => $available->keys()->all(),
                        'photo_path' => $photoPath ?? $hardcopy->photo_path,
                    ]);
                    Audit::record('hardcopy.address_updated', $hardcopy);
                    return 'Your hardcopy delivery details were updated.';
                }

                $hardcopy = HardcopyRequest::create([
                    'enrollment_id' => $enrollment->id,
                    'user_id' => $enrollment->user_id,
                    'course_id' => $enrollment->course_id,
                    'registration_number' => $enrollment->registration_number,
                    'student_name' => $request->user()->name,
                    'course_name' => $enrollment->course_snapshot['name'] ?? $enrollment->course->name,
                    'delivery_address' => $address,
                    'document_types' => $available->keys()->all(),
                    'photo_path' => $photoPath,
                    'status' => 'requested',
                ]);
                Audit::record('hardcopy.requested', $hardcopy);
                return 'Your original hardcopy request has been submitted.';
            });
        } catch (\Throwable $error) {
            if ($photoPath) {
                Storage::disk('local')->delete($photoPath);
            }
            throw $error;
        }

        return redirect()->route('student.hardcopy.show', $enrollment)->with('success', $message);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'student_name' => ['nullable', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:255'],
            'course_name' => ['nullable', 'string', 'max:255'],
        ]);

        $query = HardcopyRequest::query();
        foreach (['student_name', 'registration_number'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, 'like', '%'.$filters[$field].'%');
            }
        }
        if (filled($filters['course_name'] ?? null)) {
            $query->where('course_name', $filters['course_name']);
        }

        $requests = $query->latest('id')->paginate(20)->appends($filters);
        $courses = HardcopyRequest::orderBy('course_name')->distinct()->pluck('course_name');

        return response()->view('admin.hardcopy-index', compact('requests', 'filters', 'courses'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function review(HardcopyRequest $hardcopy)
    {
        $available = $this->requestDocuments($hardcopy, $hardcopy->enrollment);
        $canDispatch = $available->count() === count($hardcopy->document_types);

        return response()->view('admin.hardcopy-review', compact('hardcopy', 'available', 'canDispatch'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, HardcopyRequest $hardcopy)
    {
        DB::transaction(function () use ($request, $hardcopy) {
            $enrollment = Enrollment::whereKey($hardcopy->enrollment_id)->lockForUpdate()->firstOrFail();
            $hardcopy = HardcopyRequest::whereKey($hardcopy->id)->lockForUpdate()->firstOrFail();
            $statuses = array_filter([$hardcopy->status, $hardcopy->nextStatus()]);
            $data = $request->validate([
                'status' => ['required', Rule::in($statuses)],
                'courier' => ['nullable', 'string', 'max:120'],
                'tracking_number' => ['nullable', 'string', 'max:120'],
                'dispatch_notes' => ['nullable', 'string', 'max:2000'],
            ]);

            $previous = $hardcopy->status;
            if ($previous === 'processing' && $data['status'] === 'dispatched') {
                $available = $this->requestDocuments($hardcopy, $enrollment);
                if ($available->count() !== count($hardcopy->document_types)) {
                    throw ValidationException::withMessages(['status' => 'Every requested original must be available before dispatch.']);
                }
                $data['dispatched_document_ids'] = $available->pluck('id')->values()->all();
                $data['dispatched_at'] = now();
            }
            if ($previous === 'dispatched' && $data['status'] === 'delivered') {
                $data['delivered_at'] = now();
            }

            $hardcopy->update($data);
            Audit::record('hardcopy.dispatch_updated', $hardcopy, ['status' => $previous], ['status' => $hardcopy->status]);
        });

        return redirect()->route('admin.hardcopy.review', $hardcopy)->with('success', 'Hardcopy request updated.');
    }

    private function requestDocuments(HardcopyRequest $hardcopy, Enrollment $enrollment): Collection
    {
        if ($hardcopy->dispatched_at) {
            return $enrollment->documents()->whereIn('id', $hardcopy->dispatched_document_ids)->get()
                ->filter(fn ($document) => $this->documents->canRender($document))->keyBy('type');
        }

        return $hardcopy->matchesEnrollment($enrollment)
            ? $this->documents->studentDocuments($enrollment)->only($hardcopy->document_types)
            : collect();
    }
}
