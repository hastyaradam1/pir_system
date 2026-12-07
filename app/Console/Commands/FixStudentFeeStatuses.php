<?php

namespace App\Console\Commands;

use App\Models\StudentFee;
use App\Models\StudentFeePayment;
use Illuminate\Console\Command;

class FixStudentFeeStatuses extends Command
{
    protected $signature = 'fees:fix-status';
    protected $description = 'Recalculate and fix status for all student fees based on actual paid_amount vs amount';

    public function handle()
    {
        $fees = StudentFee::withTrashed()->get();
        $fixed = 0;

        foreach ($fees as $fee) {
            // Recalculate paid_amount from actual payments
            $actualPaid = (float) StudentFeePayment::where('student_fee_id', $fee->id)->sum('amount');
            $amount = (float) $fee->amount;

            if ($actualPaid <= 0) {
                $correctStatus = 'unpaid';
            } elseif ($actualPaid >= $amount) {
                $correctStatus = 'paid';
            } else {
                $correctStatus = 'partial';
            }

            // Check if paid_amount or status is wrong
            if ((float) $fee->paid_amount !== $actualPaid || $fee->status !== $correctStatus) {
                $oldStatus = $fee->status;
                $oldPaid = $fee->paid_amount;

                $fee->paid_amount = $actualPaid;
                $fee->status = $correctStatus;
                $fee->save();

                $this->line("Fee #{$fee->id}: paid_amount {$oldPaid} → {$actualPaid}, status '{$oldStatus}' → '{$correctStatus}'");
                $fixed++;
            }
        }

        if ($fixed === 0) {
            $this->info('✅ All fees have correct status. No changes needed.');
        } else {
            $this->info("✅ Fixed {$fixed} fee(s) out of {$fees->count()} total.");
        }

        return Command::SUCCESS;
    }
}
