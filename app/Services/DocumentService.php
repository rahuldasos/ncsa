<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Enrollment;
use App\Models\HardcopyRequest;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class DocumentService
{
    public function regenerate(Enrollment $enrollment): Collection
    {
        return DB::transaction(function () use ($enrollment) {
            $enrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            abort_unless($enrollment->isFullyPaid(), 422, 'The course fee must be paid in full before documents can be issued.');
            $summary = app(AcademicService::class)->summary($enrollment);
            abort_unless($summary['complete'], 422, 'All subject examinations must be submitted first.');
            $enrollment->load('user');
            $completion = ['completed_at' => $enrollment->completed_at ?? now()];
            if ($enrollment->status === 'suspended') $completion['blocked_from_status'] = 'completed';
            else $completion['status'] = 'completed';
            $enrollment->update($completion);
            $enrollment->documents()->where('status', 'current')->update(['status' => 'superseded']);
            if (!$summary['passed']) {
                $enrollment->documents()->where('type', 'certificate')->update(['status' => 'revoked']);
            }
            $created = collect();
            foreach ($summary['passed'] ? ['marksheet', 'certificate'] : ['marksheet'] as $type) {
                $revision = (int) $enrollment->documents()->where('type', $type)->max('revision') + 1;
                $document = Document::create(['enrollment_id' => $enrollment->id, 'type' => $type, 'serial' => 'NCSA-'.strtoupper(substr($type, 0, 1)).'-'.now()->format('Y').'-'.Str::upper(Str::random(10)), 'revision' => $revision, 'status' => 'current', 'issued_at' => now(), 'snapshot' => [
                    'student_name' => $enrollment->user->name,
                    'father_name' => $enrollment->user->profile['father_name'] ?? '',
                    'registration_number' => $enrollment->registration_number,
                    'course_name' => $enrollment->course_snapshot['name'] ?? '',
                    'course_code' => $enrollment->course_snapshot['code'] ?? '',
                    'duration' => $enrollment->course_snapshot['duration'] ?? '',
                    'company_name' => Settings::get('company_name', 'National Council of Skill Academy'),
                    'logo' => $this->imageData(Settings::get('logo', '')),
                    'certificate_title' => Settings::get('certificate_title', 'CERTIFICATE'),
                    'certificate_text' => strtr(Settings::get('certificate_text', 'has successfully completed the prescribed learning and passed all subject examinations in'), ['{student_name}' => $enrollment->user->name, '{course_name}' => $enrollment->course_snapshot['name'] ?? '', '{duration}' => $enrollment->course_snapshot['duration'] ?? '']),
                    'marksheet_footer' => Settings::get('marksheet_footer', 'This document is valid subject to the current verification record.'),
                    'address' => Settings::get('address', ''),
                    'signatory' => Settings::get('certificate_signatory', 'Authorized Signatory'),
                    'signature' => $this->imageData(Settings::get('certificate_signature', '')),
                    'seal' => $this->imageData(Settings::get('certificate_seal', '')),
                    'summary' => $summary,
                ]]);
                $created->push($document);
            }
            Audit::record('documents.regenerated', $enrollment, [], ['document_ids' => $created->pluck('id')->all()]);
            return $created;
        });
    }

    public function canRender(Document $document): bool
    {
        if (!$document->issued_at || !in_array($document->type, ['marksheet', 'certificate'], true)) {
            return false;
        }

        $snapshot = $document->snapshot;
        foreach (['company_name', 'student_name', 'course_name', 'registration_number'] as $field) {
            if (!is_string($snapshot[$field] ?? null) || trim($snapshot[$field]) === '') {
                return false;
            }
        }

        if ($document->type === 'certificate') {
            return true;
        }

        $summary = $snapshot['summary'] ?? [];
        $subjects = $summary['subjects'] ?? null;
        return is_array($subjects) && $subjects !== []
            && is_numeric($summary['total'] ?? null) && is_numeric($summary['obtained'] ?? null)
            && is_numeric($summary['percentage'] ?? null) && isset($summary['passed'])
            && collect($subjects)->every(fn ($subject) => is_string($subject['title'] ?? null)
                && is_numeric($subject['total'] ?? null) && is_numeric($subject['obtained'] ?? null)
                && isset($subject['passed']));
    }

    public function originalPdf(Document $document): string
    {
        $pdf = $this->pdf($document);
        if ($pdf->getCanvas()->get_page_count() > 1) {
            $pdf = $this->pdf($document, false, 120);
        }
        return $pdf->output();
    }

    public function studentDocuments(Enrollment $enrollment, ?array $summary = null): Collection
    {
        if (!$enrollment->canAccessExams()) {
            return collect();
        }

        $summary ??= app(AcademicService::class)->summary($enrollment);
        if (!$summary['complete']) {
            return collect();
        }

        return $enrollment->documents()->where('status', 'current')
            ->whereIn('type', $summary['passed'] ? ['marksheet', 'certificate'] : ['marksheet'])
            ->orderByDesc('revision')->get()->toBase()->unique('type')
            ->filter(fn (Document $document) => $this->canRender($document))
            ->keyBy('type');
    }

    public function provisionalPdf(Document $document): string
    {
        $pdf = $this->pdf($document, true);
        if ($pdf->getCanvas()->get_page_count() > 1) {
            $pdf = $this->pdf($document, true, 120);
        }

        $certificate = $document->type === 'certificate';
        $watermark = 'PROVISIONAL - THIS IS NOT AN ORIGINAL '.strtoupper($document->type);
        $pdf->getCanvas()->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($watermark, $certificate) {
            $pageWidth = $canvas->get_width();
            $pageHeight = $canvas->get_height();
            $canvas->set_opacity(1);
            $canvas->rectangle(18, 18, $pageWidth - 36, $pageHeight - 36, [0.04, 0.14, 0.28], $certificate ? 4 : 2);
            if ($certificate) {
                $canvas->rectangle(25, 25, $pageWidth - 50, $pageHeight - 50, [0.77, 0.60, 0.29], 1);
            }

            $font = $fontMetrics->getFont('DejaVu Sans', 'bold');
            $size = min(24, $pageWidth * 0.78 / $canvas->get_text_width($watermark, $font, 1));
            $width = $canvas->get_text_width($watermark, $font, $size);
            $centerX = $pageWidth / 2;
            $centerY = $pageHeight / 2;

            $canvas->save();
            $canvas->rotate(-27, $centerX, $centerY);
            $canvas->set_opacity(0.24);
            $canvas->text($centerX - $width / 2, $centerY - $size / 2, $watermark, $font, $size, [0.04, 0.14, 0.28]);
            $canvas->restore();
        });

        return $pdf->output();
    }

    private function pdf(Document $document, bool $provisional = false, int $dpi = 96): Dompdf
    {
        abort_unless(in_array($document->type, ['marksheet', 'certificate'], true), 422, 'Unknown academic document type.');
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->setDpi($dpi);
        $pdf = new Dompdf($options);
        if (!$provisional) {
            $background = resource_path('pdf/backgrounds/'.$document->type.'.jpg');
            $pdf->setCallbacks([[
                'event' => 'begin_page_render',
                'f' => static function ($frame, $canvas) use ($background) {
                    $canvas->image($background, 0, 0, $canvas->get_width(), $canvas->get_height());
                },
            ]]);
        }
        $verifyUrl = url('verify/'.$document->type).'?reference='.rawurlencode($document->snapshot['registration_number'] ?? '');
        $qr = (new QRCode(new QROptions(['outputType' => QRCode::OUTPUT_IMAGE_PNG, 'scale' => 3, 'imageBase64' => true])))->render($verifyUrl);
        $data = $document->snapshot + [
            'course_code' => '',
            'duration' => '',
            'signatory' => 'Authorized Signatory',
            'father_name' => '',
            'address' => '',
        ];
        if (!$provisional && empty($data['logo'])) {
            $data['logo'] = $this->imageData(Settings::get('logo', ''))
                ?? 'data:image/svg+xml;base64,'.base64_encode(file_get_contents(public_path('assets/images/logo.svg')));
        }
        if (!$provisional && $document->type === 'marksheet' && $document->status === 'current' && $document->enrollment) {
            $path = HardcopyRequest::forEnrollment($document->enrollment)?->photo_path;
            if ($path && ($photo = Storage::disk('local')->get($path))) {
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($photo);
                if (in_array($mime, ['image/jpeg', 'image/png'], true)) {
                    $data['student_photo'] = 'data:'.$mime.';base64,'.base64_encode($photo);
                }
            }
        }
        $view = $provisional ? 'pdf.' : 'pdf.original.';
        $pdf->loadHtml(view($view.$document->type, [
            'document' => $document,
            'data' => $data,
            'qr' => $qr,
            'provisional' => $provisional,
            'compact' => $dpi > 96,
        ])->render());
        $pdf->setPaper('A4', $document->type === 'certificate' ? 'landscape' : 'portrait');
        $pdf->render();
        return $pdf;
    }

    public function send(Enrollment $enrollment): bool
    {
        $documents = $this->studentDocuments($enrollment->refresh());
        if ($documents->isEmpty()) return false;
        MailOutbox::queue($enrollment->user->email, 'Your NCSA course documents are ready', 'documents', [
            'document_ids' => $documents->pluck('id')->all(),
            'enrollment_id' => $enrollment->id,
            'name' => $enrollment->user->name,
            'url' => url('student/results/'.$enrollment->id),
        ], $enrollment->user_id);
        return true;
    }

    private function imageData(?string $path): ?string
    {
        if (!$path) return null;
        $resolved = realpath(public_path(ltrim($path, '/')));
        $root = realpath(public_path());
        if (!$resolved || !$root || strpos(strtolower($resolved), strtolower($root).DIRECTORY_SEPARATOR) !== 0 || !is_file($resolved)) return null;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($resolved);
        if ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $image = imagecreatefromwebp($resolved);
            if (!$image) return null;
            ob_start(); imagepng($image); $png = ob_get_clean(); imagedestroy($image);
            return 'data:image/png;base64,'.base64_encode($png);
        }
        if (!in_array($mime, ['image/png', 'image/jpeg'])) return null;
        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($resolved));
    }
}
