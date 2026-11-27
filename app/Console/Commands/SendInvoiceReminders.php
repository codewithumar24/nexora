<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Notifications\InvoiceOverdue;
use Illuminate\Console\Command;

class SendInvoiceReminders extends Command
{
    protected $signature = 'nexora:invoice-reminders';

    protected $description = 'Chase invoices that are past their due date';

    public function handle(): int
    {
        $sent = 0;

        Invoice::overdue()->with('user')->chunkById(100, function ($invoices) use (&$sent) {
            foreach ($invoices as $invoice) {
                $daysLate = (int) $invoice->due_on->diffInDays(now());

                // Chase on day 1, 7, 14 and 30 — then stop.
                if (! in_array($daysLate, [1, 7, 14, 30], true)) {
                    continue;
                }

                $invoice->user->notify(new InvoiceOverdue($invoice, $daysLate));
                $sent++;
            }
        });

        $this->info("Sent {$sent} overdue reminders.");

        return self::SUCCESS;
    }
}
