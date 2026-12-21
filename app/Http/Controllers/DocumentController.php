<?php
namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Services\AcademicService;
use App\Services\DocumentService;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function download(Request $request, Enrollment $enrollment, string $type, AcademicService $academic, DocumentService $documents)
    {
        abort_unless(in_array($type,['marksheet','certificate']),404);
        abort_unless((int) $enrollment->user_id === (int) $request->user()->id,403);
        abort_unless($enrollment->canAccessExams(), 403);
        $summary = $academic->summary($enrollment);
        abort_unless($summary['complete'] && ($type !== 'certificate' || $summary['passed']), 403);
        $document = $documents->studentDocuments($enrollment, $summary)->get($type);
        abort_unless($document, 404, 'The document is being prepared. Contact the office if it does not become available.');
        $pdf = $documents->provisionalPdf($document);
        return response()->streamDownload(static fn () => print $pdf, $document->serial.'-provisional.pdf', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/pdf',
        ]);
    }
}
