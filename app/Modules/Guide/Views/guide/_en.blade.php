{{-- English user guide. Keep in step with _bn.blade.php (same section ids). --}}
<p class="lead">How to use SAFE as an admin, menu by menu, and the routines that keep the books correct.</p>

{{-- ===================================================== --}}
<h2 id="start">Getting started</h2>
<p>Sign in with your <strong>mobile number</strong> and password. There is no public sign-up: an Admin creates every login by adding a member.</p>
<ul>
    <li><strong>Admin</strong>: can add, edit, make inactive, restore and delete records, and sees the Quick actions on the dashboard.</li>
    <li><strong>Member</strong>: can see the dashboard and the lists, edit only their own profile, and upload to the Gallery. Any attempt to change money records sends them back to the dashboard with "Only an Admin can do this."</li>
</ul>
<p>Every record has three stages. <strong>Inactive</strong> hides it from the totals but keeps it, <strong>Roll back</strong> makes it active again, and <strong>Delete</strong> (only from the inactive list) removes it for good. Buttons that change data ask you to confirm first.</p>

<h4>The menu at a glance</h4>
<table class="table table-bordered table-condensed">
    <thead><tr><th>Menu</th><th>What it is for</th><th>Admin-only items</th></tr></thead>
    <tbody>
    <tr><td>{!! $go('admin-dashboard', 'SAFE Dashboard') !!}</td><td>Balances, income and expenses for any period, charts, statement</td><td>Quick actions</td></tr>
    <tr><td>{!! $go('admin_profit_sharing_index', 'Profit Sharing') !!}</td><td>Yearly profit split among members; past years</td><td>Add Profit Sharing (one designated admin only)</td></tr>
    <tr><td>{!! $go('admin.member.index', 'Member') !!}</td><td>Members, inactive members, members who left</td><td>Add Member, settle a leaving member</td></tr>
    <tr><td>{!! $go('admin.deposit.index', 'Deposit') !!}</td><td>Monthly, yearly and registration payments</td><td>Add Deposit</td></tr>
    <tr><td>{!! $go('admin.expense.index', 'Expense') !!}</td><td>Operating costs and member payouts</td><td>Add Expense</td></tr>
    <tr><td>{!! $go('admin.investment.index', 'Investment') !!}</td><td>Money invested in projects, with returns per project</td><td>Add Investment</td></tr>
    <tr><td>{!! $go('admin.account.index', 'Accounts') !!}</td><td>Bank, cash and FDR balances, transfers, statements, reconciliation</td><td>Add Transfer, opening balances, reconcile</td></tr>
    <tr><td>{!! $go('admin.bank.index', 'Bank Profit / Ex') !!}</td><td>Bank interest, investment returns, fees, bank charges and tax</td><td>Add, Add Several</td></tr>
    <tr><td>{!! $go('admin.deposit.intotal', 'Calculate', [date('Y')]) !!}</td><td>Every member's deposits for one year, month by month</td><td>-</td></tr>
    <tr><td>{!! $go('admin.gallery.folders', 'Gallery') !!}</td><td>Photo folders</td><td>-</td></tr>
    <tr><td>User Guide</td><td>This page</td><td>Admins only</td></tr>
    <tr><td>{!! $go('admin.member.password.change.form', 'Change Password') !!}</td><td>Change your own password</td><td>-</td></tr>
    <tr><td>Logout</td><td>Sign out</td><td>-</td></tr>
    </tbody>
</table>

{{-- ===================================================== --}}
<h2 id="dashboard">SAFE Dashboard</h2>
<p>The {!! $go('admin-dashboard', 'dashboard') !!} shows the society's money for the period you choose. Every figure is built from the saved records, so it is always up to date (allow up to 5 minutes after a change).</p>
<p><strong>Choose a period</strong> with the buttons at the top: All time, a single year, Last 12 months or This month. Or type From and To dates and press Show. Every figure on the page follows the period.</p>
<p><strong>Balances</strong> (at the end of the period):</p>
<ul>
    <li><strong>Overall Balance</strong>: all money the records say the society holds, in every account.</li>
    <li><strong>Current Bank Balance</strong>, <strong>Cash in Hand</strong>, <strong>Total Available Cash</strong> (bank + cash): from the Accounts. They show "Not set" until every account has an opening balance.</li>
</ul>
<p><strong>In this period</strong>: Member Deposits, Total Income, Total Expenses and Net Surplus (income minus expenses). "View transactions" lists the records behind each one.</p>
<p><strong>Charts</strong>: income vs expenses by month (by year when the period is longer than two years), and the overall balance at the end of each month or year. Point at a bar or the line to see exact amounts.</p>
<p><strong>Statement for the period</strong> adds up from the opening balance to the closing balance:</p>
<ul>
    <li>Opening balance</li>
    <li>(+) Member deposits</li>
    <li>(+) Income: bank interest, investment returns, other income, registration fees, leave fees</li>
    <li>(&minus;) Expenses: bank charges, tax / excise duty, operating expenses</li>
    <li>(&minus;) Paid out: profit share of members who left, deposits refunded, money invested in projects</li>
    <li>= Closing balance</li>
</ul>
<p>Click any line to see its transactions. <strong>Leave fees</strong> are the registration fees kept from leaving members plus the 50% profit each leaving member gives up. That 50% also appears in "Profit share of members who left", so the two cancel and the balance is not inflated.</p>
<p><strong>Accounts</strong> lists each account's balance and the <strong>difference from the overall balance</strong>. It should be 0 once every record is entered and linked to an account; anything else means a record is missing or unlinked.</p>
<p>The <strong>summary table</strong> under the charts gives the same figures per month or year; click a month to open it as the period. Transfers between the society's own accounts never count as income or expense.</p>

{{-- ===================================================== --}}
<h2 id="member">Member</h2>
<p>Member holds everyone in the society: {!! $go('admin.member.index', 'Active Member') !!}, {!! $go('admin.member.inactive', 'Inactive Member') !!} and {!! $go('admin.member.exits', 'Left Members') !!}.</p>
<p><strong>Add a member</strong> ({!! $go('admin.member.create', 'Member → Add Member') !!}): fill in name, mobile, member ID, national ID, nominee details, addresses, member type (Admin or Member), status and a photo up to 5 MB. Adding a member also creates their login: the user name and the first password are both their <strong>mobile number</strong>. Ask them to change the password straight away.</p>
<p><strong>Edit</strong>: an Admin can edit anyone. A member can edit only their own profile, and cannot change their type, status or member ID.</p>
<p><strong>Inactive / Roll back</strong>: making a member inactive hides them from the active list but keeps all their deposits and profit. An inactive member still shares in profit sharing, marked "(inactive)". Roll back makes them active again.</p>

<h3 id="leave">When a member leaves the society</h3>
<div class="callout callout-warning">
    Use <strong>Permanent delete</strong> on the member. Never delete their deposits by hand and never add a "leave" Bank Profit entry.
</div>
<ol>
    <li>Open the member's Permanent delete. The confirm page shows their deposits by year, profit by year, the 50% profit deduction, and the <strong>Grand Total</strong> to pay them (deposits without the registration fee, plus half their profit).</li>
    <li>Choose the <strong>account the payout is paid from</strong> and confirm.</li>
    <li>SAFE then records everything at once:
        <ul>
            <li>a Left Members record with the payout, the 50% deduction and the registration fee kept;</li>
            <li>their deposits marked <strong>refunded</strong> (the 100 Tk registration fee stays with the society);</li>
            <li>the member marked <strong>left</strong> and their login removed.</li>
        </ul>
    </li>
    <li>Pay the Grand Total from that account.</li>
</ol>
<p>The 50% deduction is shared among the remaining members in that year's profit sharing, and shows on the dashboard as a leave fee. A member with no deposits and no profit history is simply deleted.</p>
<p>{!! $go('admin.member.exits', 'Left Members') !!} lists everyone who has left: date, deposits refunded, profit, deduction, amount paid and the account it was paid from.</p>

{{-- ===================================================== --}}
<h2 id="deposit">Deposit</h2>
<p>Deposit records every payment a member makes into the society.</p>
<p><strong>Add a deposit</strong> ({!! $go('admin.deposit.create', 'Deposit → Add Deposit') !!}):</p>
<table class="table table-bordered table-condensed">
    <thead><tr><th>Field</th><th>What to enter</th></tr></thead>
    <tbody>
    <tr><td>Member</td><td>An active member</td></tr>
    <tr><td>Type</td><td>Monthly, Monthly With Due, Yearly, Registration or Other</td></tr>
    <tr><td>Month and Year</td><td>The month and year the payment is <strong>for</strong></td></tr>
    <tr><td>Amount</td><td>Numbers only; commas are fine (2,000)</td></tr>
    <tr><td>Payment Date</td><td>The day the money was actually received; not in the future</td></tr>
    <tr><td>Paid into account</td><td>The bank or cash account that received it (required)</td></tr>
    <tr><td>Status</td><td>Active</td></tr>
    </tbody>
</table>
<p>SAFE refuses a second payment for the same thing: one Monthly or Monthly With Due per member per month, one Yearly per member per year, and one Registration per member. If a member really paid twice, correct the first entry instead.</p>
<p><strong>Statuses</strong>: an inactive deposit is left out of every total until rolled back. A <strong>refunded</strong> deposit belongs to a member who left: it was paid in and then paid back, so it can't be rolled back or deleted.</p>

{{-- ===================================================== --}}
<h2 id="expense">Expense and Investment</h2>
<p><strong>Add an expense</strong> ({!! $go('admin.expense.create', 'Expense → Add Expense') !!}): name, amount, date, the account it was paid from, and a <strong>category</strong>:</p>
<ul>
    <li><strong>Operating</strong>: running costs (meetings, printing, fees to outsiders). These reduce the profit that is shared.</li>
    <li><strong>Member Payout</strong>: money paid to a member, such as a leaving member's profit paid as an expense. These do not reduce profit sharing.</li>
</ul>
<p>New member payouts should go through Member &rarr; Permanent delete instead, which records them automatically.</p>
<p><strong>Add an investment</strong> ({!! $go('admin.investment.create', 'Investment → Add Investment') !!}): choose the project, name the instalment, enter amount, date and the <strong>account it was paid from</strong>. Add one entry per payment; the Investment page totals them per project, with first and last date.</p>
<p>Money a project pays back (rent, profit, sale) is not entered here: add it under Bank Profit / Ex with category <strong>Investment Return</strong> and the project. The Investment page then shows <strong>Returns Received</strong> next to the amount invested.</p>

{{-- ===================================================== --}}
<h2 id="bank">Bank Profit / Ex</h2>
<p>Bank Profit / Ex holds money the society earns or loses that is not a member deposit: bank interest, project returns, fees, bank charges and tax.</p>
<p><strong>Add one entry</strong> ({!! $go('admin.bank.create', 'Bank Profit / Ex → Add Bank Profit / Ex') !!}): name, type, category, amount, date (not in the future), account and status.</p>
<table class="table table-bordered table-condensed">
    <thead><tr><th>Type</th><th>Category</th><th>Use it for</th><th>Shared in profit sharing</th></tr></thead>
    <tbody>
    <tr><td>Profit</td><td>Bank Interest</td><td>Interest credited by the bank</td><td>Yes</td></tr>
    <tr><td>Profit</td><td>Investment Return</td><td>Money a project pays back; choose the project</td><td>Yes</td></tr>
    <tr><td>Profit</td><td>Other Income</td><td>Any other income</td><td>Yes</td></tr>
    <tr><td>Profit</td><td>Fee Income</td><td>Fees the society keeps</td><td>No</td></tr>
    <tr><td>Expense</td><td>Bank Charge</td><td>Account fees, SMS, transfer charges</td><td>Yes (reduces profit)</td></tr>
    <tr><td>Expense</td><td>Tax / Excise Duty</td><td>Source tax, excise duty</td><td>Yes (reduces profit)</td></tr>
    </tbody>
</table>
<p><strong>{!! $go('admin.bank.bulk', 'Add Several') !!}</strong> (button on the bank list) enters a whole statement at once:</p>
<ol>
    <li>Choose the account.</li>
    <li>Type one line per statement entry: date, category, amount, and a description if you want (empty = category and account name).</li>
    <li>Use <strong>6 more rows</strong> if you need them; the totals of money in and out update as you type.</li>
    <li>Press <strong>Save all</strong>. Either every row is saved or none is, and SAFE refuses an entry that is already saved or typed twice. Tick <strong>Allow duplicates</strong> only if the same entry really happened twice.</li>
</ol>
<p>Do not add a Bank Profit entry when a member leaves; Member &rarr; Permanent delete handles it.</p>

{{-- ===================================================== --}}
<h2 id="accounts">Accounts</h2>
<p>Accounts are the places money is kept: bank accounts, Cash in Hand and fixed deposits (FDR). Each one's balance is its opening balance plus everything linked to it afterwards.</p>
<p><strong>{!! $go('admin.account.index', 'Accounts & Balances') !!}</strong> lists every account with its opening balance, money in, money out and balance; the account total; the overall balance from all records; and the difference between them. It also warns about records with no account.</p>
<p><strong>Set an opening balance</strong> (Edit on the account): type the balance shown on the bank statement (or counted cash) at the <strong>end of a date</strong>, and that date. Use one date for every account. Only records dated after it count towards the account.</p>
<p><strong>Add an account</strong> ({!! $go('admin.account.create', 'Add Account') !!}): name, type (Bank, Cash or FDR), bank name and account number, opening balance and date. Accounts are never deleted, only made inactive, because records point to them.</p>
<p><strong>Statement</strong> (list icon): every money-in and money-out line with a running balance. Use From and To to look at part of it; it starts from the balance brought forward.</p>
<p><strong>Transfers</strong> ({!! $go('admin.transfer.create', 'Accounts → Add Transfer') !!}): moving money between the society's own accounts, for example bank to cash or bank to FDR. Choose from, to, amount and date. A transfer changes both balances but is never income or expense.</p>

<h3 id="reconcile">Reconcile with a bank statement</h3>
<p>Open <strong>Reconcile</strong> (green tick button) on an account on the Accounts page.</p>
<ol>
    <li>Type the statement date and the balance printed on the statement, then press <strong>Check</strong>.</li>
    <li>SAFE shows the book balance on that date and the <strong>difference</strong>. "Matches" means the records agree with the bank.</li>
    <li>A positive difference (the bank has more) usually means money in that was not entered, or money out entered twice. A negative difference means the opposite.</li>
    <li><strong>Bank entries by month</strong> on the right marks months with no entries, which is where to look first. Enter what is missing (Add Several), then the difference updates by itself.</li>
</ol>
<p><strong>Records with no account</strong> (on the same page): records dated after the opening date that belong to no account. Tick the kinds (deposits, expenses, and so on), set the date range and press <strong>Link to</strong> this account. Records already linked to another account are never changed; if money went into different accounts, use narrower date ranges or edit records one by one.</p>

{{-- ===================================================== --}}
<h2 id="profit">Profit Sharing</h2>
<p>Profit sharing splits one year's net profit among the members in proportion to their deposits. Each year is saved once and can't be generated again.</p>
<p>Net profit for the year is worked out by SAFE, not typed in:</p>
<ul>
    <li>(+) Bank Interest, Investment Return and Other Income dated in that year</li>
    <li>(+) the 50% profit deduction of members who left that year</li>
    <li>(&minus;) bank charges and tax in that year</li>
    <li>(&minus;) Operating expenses in that year</li>
</ul>
<p>Fee Income and Member Payout expenses are not part of it.</p>
<p><strong>Who shares</strong>: every member who has not left, active or inactive, with deposits. Each member's share is their non-registration deposits from 2019 up to that year, divided by the total of everyone who shares. 100% of the profit is always given out.</p>
<p><strong>Generate a year</strong> (Profit Sharing &rarr; Add Profit Sharing, shown only to the designated profit-sharing admin):</p>
<ol>
    <li>Choose the year.</li>
    <li>Optionally tick members to <strong>skip</strong>. A skipped member gets nothing and their deposits are left out of the total, so their part goes to the others.</li>
    <li>Press <strong>Profit Generate</strong> and check the preview: bank profit, leaving members' 50% profit, expenses, net profit and each member's share.</li>
    <li>Press save. SAFE works the numbers out again when saving, so the saved figures always match the records.</li>
</ol>
<p>{!! $go('admin_profit_sharing_index', 'Profit Sharing Index') !!} lists every saved year and its member shares.</p>
<div class="callout callout-info">
    Generate a year only after all of that year's bank interest, charges and expenses are entered and the account is reconciled. A saved year is not recalculated later.
</div>

{{-- ===================================================== --}}
<h2 id="other">Other menus</h2>
<ul>
    <li><strong>{!! $go('admin.deposit.intotal', 'Calculate', [date('Y')]) !!}</strong>: one row per member for a year, with registration, each month, yearly/other and the member's total; Previous and Next move between years. Members who later left or became inactive are listed too, so the rows add up to the All Total.</li>
    <li><strong>{!! $go('admin.gallery.folders', 'Gallery') !!}</strong>: photo folders. Any user can add photos. Only the person who added a photo, or an Admin, can edit it, make it inactive or restore it; only an Admin can delete it permanently.</li>
    <li><strong>{!! $go('admin.member.password.change.form', 'Change Password') !!}</strong>: change your own password. Do this after your first login.</li>
    <li><strong>Logout</strong>: sign out, especially on a shared computer.</li>
</ul>

{{-- ===================================================== --}}
<h2 id="routines">Routines</h2>
<h4>Every month</h4>
<ol>
    <li>Enter every member's deposit with the real payment date and the account it went into.</li>
    <li>Enter expenses with their category and account.</li>
    <li>When the bank statement arrives, enter its interest, charges and tax with Add Several.</li>
    <li>Reconcile each bank account on the statement's last date; count the cash and reconcile Cash in Hand.</li>
    <li>Check the dashboard: "Difference from overall balance" should be 0.00.</li>
</ol>
<h4>When a member leaves</h4>
<p>Member &rarr; Permanent delete, choose the payout account, pay the Grand Total. Nothing else to enter.</p>
<h4>At year end</h4>
<ol>
    <li>Reconcile every bank account to the 31 December statement.</li>
    <li>Dashboard, period = that year: check income, expenses and the closing balance.</li>
    <li>Generate and save that year's profit sharing.</li>
    <li>Calculate: check each member's yearly total.</li>
</ol>

{{-- ===================================================== --}}
<h2 id="mistakes">Common mistakes and fixes</h2>
<table class="table table-bordered table-condensed">
    <thead><tr><th>Problem</th><th>Cause</th><th>Fix</th></tr></thead>
    <tbody>
    <tr><td>"Only an Admin can do this."</td><td>Signed in as a Member</td><td>Sign in with an Admin login</td></tr>
    <tr><td>Deposit refused as a duplicate</td><td>That member already has this month, year or registration</td><td>Find and correct the first entry</td></tr>
    <tr><td>"Choose the account..."</td><td>New records need an account</td><td>Pick the bank or cash account the money went through</td></tr>
    <tr><td>Date refused</td><td>Dates can't be in the future</td><td>Use the date on the receipt or statement</td></tr>
    <tr><td>Account tiles show "Not set"</td><td>An account has no opening balance</td><td>Accounts &rarr; Edit, set balance and date</td></tr>
    <tr><td>Difference from overall balance is not 0</td><td>A record is missing, wrong, or not linked to an account</td><td>Reconcile each account; link records with no account</td></tr>
    <tr><td>Leave entry added as Bank Profit</td><td>Old way of recording a leave</td><td>Make that entry inactive; use Member &rarr; Permanent delete</td></tr>
    <tr><td>Dashboard not changed after an edit</td><td>Figures are cached for up to 5 minutes</td><td>Wait and reload</td></tr>
    <tr><td>Profit sharing year can't be saved</td><td>That year is already saved</td><td>Open it in Profit Sharing Index</td></tr>
    </tbody>
</table>
<p>Never delete a record to "fix" a total. Make it inactive, check the dashboard, and delete it from the inactive list only when you are sure it was entered by mistake.</p>
