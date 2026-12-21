<?php

namespace App\Services;

use App\Models\{Category, Course, Document, Enrollment, ExamAttempt, HardcopyRequest, MarkAdjustment, Payment, Role, Subject, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminRecordDeletion
{
    public function delete(string $module, Model $record): void
    {
        try {
            DB::transaction(function () use ($module, $record) {
                // Use the same enrollment lock as payment, exam and hardcopy updates.
                $enrollmentId = $record instanceof Enrollment ? $record->id : ($record->enrollment_id ?? null);
                $enrollment = $enrollmentId ? Enrollment::whereKey($enrollmentId)->lockForUpdate()->firstOrFail() : null;
                $record = $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
                if ($record instanceof User) {
                    $this->require($record->id !== auth()->id(), 'You cannot delete your own account.');
                    $this->require(!$record->roles()->where('slug', 'super-admin')->exists(), 'Super administrator accounts cannot be deleted.');
                    $this->require(!$record->enrollments()->exists(), 'This account has enrollment history. Archive it instead.');
                }
                if ($record instanceof Role) {
                    $this->require($record->slug !== 'super-admin' && !$record->users()->exists(), 'Protected or assigned roles cannot be deleted.');
                }
                if ($record instanceof Category) $this->require(!Course::where('category_id', $record->id)->exists(), 'This category has courses. Move or remove those courses first.');
                if ($record instanceof Course) $this->require(!Enrollment::where('course_id', $record->id)->exists(), 'This course has enrollment history. Archive it instead.');
                if ($record instanceof Subject) {
                    $this->require(!ExamAttempt::where('subject_id', $record->id)->exists() && !Enrollment::where('course_id', $record->course_id)->exists(), 'This subject belongs to an enrolled course. Archive it instead.');
                }
                if ($module === 'results' || $record instanceof ExamAttempt) {
                    $this->require(!HardcopyRequest::where('enrollment_id', $enrollment->id)->where('status', '!=', 'requested')->exists(), 'This result is linked to a processed hardcopy request. It cannot be deleted.');
                    $attempts = $enrollment->attempts()->when($record instanceof ExamAttempt, fn($query) => $query->whereKey($record->id));
                    MarkAdjustment::whereIn('exam_attempt_id', (clone $attempts)->select('id'))->delete();
                    $attempts->delete();
                    $enrollment->documents()->where('status', 'current')->update(['status'=>'revoked']);
                    $changes = ['completed_at'=>null];
                    if ($enrollment->status === 'completed') $changes['status'] = 'enrolled';
                    if ($enrollment->blocked_from_status === 'completed') $changes['blocked_from_status'] = 'enrolled';
                    $enrollment->update($changes);
                } else {
                    if ($record instanceof Document) {
                        $this->require(!HardcopyRequest::where('enrollment_id', $record->enrollment_id)->get()->contains(fn($request) => in_array($record->id, $request->dispatched_document_ids ?? [])), 'This document is linked to a dispatched hardcopy and cannot be deleted.');
                    }
                    $record->delete();
                    if ($record instanceof Payment) {
                        $status = $enrollment->paymentStatus();
                        $access = $status === 'pending' ? 'pending' : 'enrolled';
                        if ($status !== 'paid') {
                            if ($enrollment->status === 'suspended') $enrollment->update(['blocked_from_status'=>$access]);
                            else $enrollment->update(['status'=>$access]);
                        }
                    }
                }
                Audit::record($module.'.deleted', $record, ['id'=>$record->getKey()], []);
            });
        } catch (QueryException $exception) {
            if (str_starts_with((string) $exception->getCode(), '23')) {
                throw ValidationException::withMessages(['delete'=>'This record is used by other records. Remove those links first, or archive it.']);
            }
            throw $exception;
        }
    }

    private function require(bool $condition, string $message): void
    {
        if (!$condition) throw ValidationException::withMessages(['delete'=>$message]);
    }
}
