<?php

namespace App\Modules\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Account\Models\Account;
use App\Modules\Account\Services\FinanceSummary;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** Every movement behind a dashboard figure: ?from=&to=&category=&group= */
    public function transactions(Request $request)
    {
        $date = function ($v) {
            if (!is_string($v) || $v === '') {
                return null;
            }
            $d = \DateTime::createFromFormat('!Y-m-d', $v);
            return $d && $d->format('Y-m-d') === $v ? $v : null;
        };
        $from = $date($request->query('from'));
        $to = $date($request->query('to'));
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $category = array_key_exists((string) $request->query('category'), FinanceSummary::CATEGORIES) ? $request->query('category') : null;
        $group = array_key_exists((string) $request->query('group'), FinanceSummary::GROUPS) ? $request->query('group') : null;

        $rows = FinanceSummary::between($from, $to)
            ->when($category, fn ($c) => $c->where('category', $category))
            ->when($group, fn ($c) => $c->where('group', $group))
            ->values();

        $pageTitle = ($category ?? ($group ? FinanceSummary::GROUPS[$group] : 'All transactions'))
            . ' - ' . ($from || $to
                ? ($from ? date('d M Y', strtotime($from)) : 'start') . ' to ' . ($to ? date('d M Y', strtotime($to)) : 'today')
                : 'all time');
        $ModuleTitle = 'Transactions';
        $accountNames = Account::pluck('name', 'id');
        $categories = FinanceSummary::CATEGORIES;
        $groups = FinanceSummary::GROUPS;

        return view('Account::report.transactions', compact(
            'pageTitle', 'ModuleTitle', 'rows', 'from', 'to', 'category', 'group', 'accountNames', 'categories', 'groups'
        ));
    }
}
