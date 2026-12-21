<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Enrollment extends Model { protected $guarded=[]; protected $casts=array (
  'course_snapshot' => 'array',
  'started_at' => 'datetime',
  'completed_at' => 'datetime',
  'amount' => 'decimal:2',
);
public function user(){return $this->belongsTo(User::class);} public function course(){return $this->belongsTo(Course::class);} public function attempts(){return $this->hasMany(ExamAttempt::class);} public function payments(){return $this->hasMany(Payment::class);} public function documents(){return $this->hasMany(Document::class);}
    public static function generateRegistrationNumber(): string
    {
        do {
            $number = sprintf('N%05d%05d', random_int(0, 99999), random_int(0, 99999));
        } while (static::where('registration_number', $number)->exists());

        return $number;
    }

    public function paidAmount(bool $lockForUpdate = false): float
    {
        return (float) $this->payments()->where('status', 'captured')->where('currency', $this->currency)
            ->when($lockForUpdate, fn ($query) => $query->lockForUpdate())
            ->get(['status', 'amount', 'metadata'])->filter(fn (Payment $payment) => $payment->countsTowardBalance())->sum('amount');
    }
public function balanceDue(): float { return max(0,round((float)$this->amount-$this->paidAmount(),2)); }

    public function isFullyPaid(): bool
    {
        return $this->balanceDue() === 0.0;
    }

    public function paymentStatus(): string
    {
        $paidAmount = $this->paidAmount();

        return match (true) {
            round($paidAmount, 2) >= (float) $this->amount => 'paid',
            $paidAmount > 0 => 'partial',
            default => 'pending',
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->paymentStatus()) {
            'paid' => 'Paid in full',
            'partial' => 'Partial payment',
            default => 'Payment pending',
        };
    }

    public function canAccessLearning(): bool
    {
        return in_array($this->status, ['enrolled', 'completed'], true);
    }

    public function canAccessExams(): bool
    {
        return $this->canAccessLearning() && $this->isFullyPaid();
    }

    public function canMakePayment(): bool
    {
        return $this->status === 'pending' || $this->canAccessLearning();
    }

    public function canRestoreCompletion(): bool
    {
        return $this->completed_at !== null && $this->documents()->where('type', 'marksheet')->where('status', 'current')->exists();
    }
}
