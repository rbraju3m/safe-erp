<?php

namespace App\Console\Commands;

use App\Modules\Bank\Models\Bank;
use App\Modules\Deposit\Models\Deposit;
use App\Modules\Expense\Models\Expense;
use App\Modules\Expense\Models\Investment;
use App\Modules\User\Models\MemberExit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * One-off clean-up: before member_exits existed, a leaving member's "50% profit deduction" was
 * added by hand as a Bank Profit entry. That money was already inside bank profit, and the 50%
 * actually paid to the member was never recorded, so the dashboard balance was too high by the
 * member's full profit.
 *
 * For each such entry this creates a member_exits row (deduction = profit paid = entry amount,
 * exit_date = entry date, so profit sharing of that year is unchanged) and moves the bank entry
 * to the inactive list (it can be rolled back from there).
 *
 * Some leavers' 50% payout was already booked as an Expense at the time. For those the exit row
 * gets profit_paid = 0 (the Expense already lowers the balance); see PAID_AS_EXPENSE.
 *
 * Dry run by default; pass --apply to write.
 */
class BackfillMemberExits extends Command
{
    protected $signature = 'members:backfill-exits
                            {--ids=67,69,76,77,78,79,80 : bankprofitexpense ids of the manual "leave / profit deduction" entries}
                            {--apply : Write the changes (default is a dry run)}';

    protected $description = 'Move manual "member leave profit deduction" Bank Profit entries into member_exits';

    /**
     * Bank entry id => the Expense that already records the payout to that member, and the
     * member's real total profit. Checked against the expense table before anything is written.
     *  - #67 Mostafiz: deduction 2,565.58, payout 2,565.58 booked as Expense #19.
     *  - #69 Raihan: total profit 388.85, payout 194.43 booked as Expense #18; the whole 388.85
     *    was added to the 2023 pool (already distributed), so deduction stays 388.85.
     */
    private const PAID_AS_EXPENSE = [
        67 => ['expense_id' => 19, 'expense_amount' => 2565.58, 'total_profit' => 5131.16],
        69 => ['expense_id' => 18, 'expense_amount' => 194.43, 'total_profit' => 388.85],
    ];

    public function handle()
    {
        $ids = array_filter(array_map('intval', explode(',', $this->option('ids'))));
        $apply = (bool) $this->option('apply');

        $rows = [];
        $total = 0;

        foreach ($ids as $id) {
            $bank = Bank::find($id);
            $marker = "Backfilled from bank entry #{$id}";

            if (!$bank) {
                $this->warn("#{$id}: not found, skipped");
                continue;
            }
            if (strtolower($bank->type) !== 'profit' || $bank->status !== 'active') {
                $this->warn("#{$id}: not an active Profit entry ({$bank->type}/{$bank->status}), skipped");
                continue;
            }
            if (MemberExit::where('note', 'like', $marker . '%')->exists()) {
                $this->warn("#{$id}: already backfilled, skipped");
                continue;
            }

            $amount = round((float) $bank->amount, 2);
            $exit = [
                'total_profit' => $amount * 2,
                'deduction'    => $amount,
                'profit_paid'  => $amount,
                'extra_note'   => '',
            ];

            if (isset(self::PAID_AS_EXPENSE[$id])) {
                $known = self::PAID_AS_EXPENSE[$id];
                $expense = Expense::find($known['expense_id']);
                if (!$expense || $expense->status !== 'active'
                    || abs((float) $expense->amount - $known['expense_amount']) > 0.005) {
                    $this->error("#{$id}: expected active Expense #{$known['expense_id']} of "
                        . number_format($known['expense_amount'], 2) . ' holding the payout; not found. Skipped, check by hand.');
                    continue;
                }
                $exit = [
                    'total_profit' => $known['total_profit'],
                    // What the society kept is the profit minus what was paid. For #69 the bank
                    // entry held the member's whole profit (388.85), not the half kept (194.42).
                    'deduction'    => round($known['total_profit'] - $known['expense_amount'], 2),
                    'profit_paid'  => 0,
                    'extra_note'   => " | Payout {$expense->amount} already recorded as Expense #{$expense->id}, so profit_paid = 0",
                ];
            }

            $rows[] = [$bank, $amount, $marker, $exit];
            $total += $amount;
        }

        $this->table(
            ['Bank id', 'Name', 'Date', 'Deduction', 'Profit paid (new)', 'Note'],
            array_map(fn ($r) => [
                $r[0]->id, $r[0]->name, $r[0]->ex_date, number_format($r[3]['deduction'], 2),
                number_format($r[3]['profit_paid'], 2), trim($r[3]['extra_note'], ' |'),
            ], $rows)
        );

        $before = $this->balance();
        // Removing the entry lowers bank profit by its amount; the new exit row subtracts what was
        // paid out and not already booked as an Expense.
        $after = $before - $total - array_sum(array_map(fn ($r) => $r[3]['profit_paid'], $rows));

        $this->line('Entries to move : ' . count($rows) . ', total ' . number_format($total, 2));
        $this->line('Dashboard Net Cash before : ' . number_format($before, 2));
        $this->line('Dashboard Net Cash after  : ' . number_format($after, 2) . ' (' . number_format($after - $before, 2) . ')');

        if (!$apply) {
            $this->info('Dry run: nothing written. Re-run with --apply to save.');
            return 0;
        }

        if (!$rows) {
            $this->info('Nothing to do.');
            return 0;
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as [$bank, $amount, $marker, $exit]) {
                MemberExit::create([
                    'member_id'        => null,
                    'member_name'      => $bank->name,
                    'total_deposit'    => null,
                    'total_profit'     => $exit['total_profit'],
                    'deduction_amount' => $exit['deduction'],
                    'profit_paid'      => $exit['profit_paid'],
                    'registration_fee' => 0,
                    'paid_amount'      => null,
                    'exit_date'        => date('Y-m-d', strtotime($bank->ex_date)),
                    'note'             => $marker . ($bank->note ? ': ' . $bank->note : '') . $exit['extra_note'],
                    'status'           => 'active',
                ]);

                $bank->status = 'inactive';
                $bank->save();
            }
        });

        Cache::forget('dashboard_totals');

        $this->info('Done. Dashboard Net Cash now: ' . number_format($this->balance(), 2));
        return 0;
    }

    /** Same formula as the dashboard "Net Cash". */
    private function balance()
    {
        return Deposit::where('status', 'active')->sum('amount')
            - Expense::where('status', 'active')->sum('amount')
            + Bank::where(['status' => 'active', 'type' => 'profit'])->sum('amount')
            - Bank::where(['status' => 'active', 'type' => 'expense'])->sum('amount')
            - Investment::where('status', 'active')->sum('amount')
            - MemberExit::where('status', 'active')->sum('profit_paid')
            + MemberExit::where('status', 'active')->where('deposits_retained', false)->sum('registration_fee');
    }
}
