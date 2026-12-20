<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3: where the money is (accounts), money moved between them (transfers), and what kind of
 * money each entry is (categories).
 *
 * - accounts: Trust Bank, Mutual Trust Bank, Cash in Hand are created. Opening balance and date
 *   are left empty until they are typed in from a bank statement; an account's balance is only
 *   computed once it has an opening date.
 * - account_transfers: bank <-> bank / cash / FDR.
 * - account_id (nullable) on every money record. Existing bank entries whose name names the bank
 *   are linked to it; everything else stays unassigned. Records dated on or before an account's
 *   opening date are already inside its opening balance, so they don't need an account.
 * - expense.category: Operating | Member Payout (#15, #18, #19 are payouts to leavers).
 * - bankprofitexpense.category: Bank Interest | Investment Return | Fee Income | Other Income for
 *   Profit, Bank Charge | Tax / Excise Duty for Expense (the leave fees #54, #55 become Fee Income),
 *   plus project_id for investment returns.
 */
class Phase3AccountsAndCategories extends Migration
{
    public function up()
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->enum('type', ['Bank', 'Cash', 'FDR'])->default('Bank');
            $table->string('bank_name', 150)->nullable();
            $table->string('account_no', 100)->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->date('opening_date')->nullable();
            $table->text('note')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->unique('name');
        });

        Schema::create('account_transfers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('from_account_id');
            $table->unsignedBigInteger('to_account_id');
            $table->decimal('amount', 14, 2);
            $table->date('transfer_date');
            $table->text('note')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->foreign('from_account_id')->references('id')->on('accounts')->onDelete('restrict');
            $table->foreign('to_account_id')->references('id')->on('accounts')->onDelete('restrict');
            $table->index('transfer_date');
        });

        foreach (['deposite', 'expense', 'bankprofitexpense', 'investments', 'member_exits'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->unsignedBigInteger('account_id')->nullable()->after('id');
                $table->foreign('account_id')->references('id')->on('accounts')->onDelete('restrict');
            });
        }

        DB::statement("ALTER TABLE expense ADD category ENUM('Operating','Member Payout') NOT NULL DEFAULT 'Operating' AFTER name");
        DB::statement("ALTER TABLE bankprofitexpense ADD category ENUM('Bank Interest','Investment Return','Fee Income','Other Income','Bank Charge','Tax / Excise Duty') NULL AFTER type");
        Schema::table('bankprofitexpense', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->after('category');
            $table->foreign('project_id')->references('id')->on('projects')->onDelete('restrict');
        });

        $now = now();
        DB::table('accounts')->insert([
            ['name' => 'Trust Bank', 'type' => 'Bank', 'bank_name' => 'Trust Bank', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Mutual Trust Bank', 'type' => 'Bank', 'bank_name' => 'Mutual Trust Bank (MTB)', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Cash in Hand', 'type' => 'Cash', 'bank_name' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $trust = DB::table('accounts')->where('name', 'Trust Bank')->value('id');
        $mtb = DB::table('accounts')->where('name', 'Mutual Trust Bank')->value('id');

        // Categories of existing records
        DB::table('expense')->whereIn('id', [15, 18, 19])->where('name', 'like', '%profit%')
            ->update(['category' => 'Member Payout']);
        DB::table('bankprofitexpense')->where('type', 'Profit')->where('name', 'like', '%leave fee%')
            ->update(['category' => 'Fee Income']);
        DB::table('bankprofitexpense')->where('type', 'Profit')->whereNull('category')
            ->update(['category' => 'Bank Interest']);
        DB::table('bankprofitexpense')->where('type', 'Expense')->where('name', 'like', '%tax%')
            ->update(['category' => 'Tax / Excise Duty']);
        DB::table('bankprofitexpense')->where('type', 'Expense')->whereNull('category')
            ->update(['category' => 'Bank Charge']);

        // Bank entries that name their bank (check MTB first: "MUTUAL TRUST BANK" contains "TRUST BANK")
        DB::table('bankprofitexpense')->whereIn(DB::raw('UPPER(TRIM(name))'), ['MUTUAL TRUST BANK', 'MTB'])
            ->update(['account_id' => $mtb]);
        DB::table('bankprofitexpense')->whereNull('account_id')
            ->where(fn ($q) => $q->whereRaw("UPPER(TRIM(name)) = 'TRUST BANK'")->orWhere('name', 'like', '%(Trust Bank)%'))
            ->update(['account_id' => $trust]);
    }

    public function down()
    {
        Schema::table('bankprofitexpense', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
            $table->dropColumn(['project_id', 'category']);
        });
        Schema::table('expense', function (Blueprint $table) {
            $table->dropColumn('category');
        });
        foreach (['deposite', 'expense', 'bankprofitexpense', 'investments', 'member_exits'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropForeign(['account_id']);
                $table->dropColumn('account_id');
            });
        }
        Schema::dropIfExists('account_transfers');
        Schema::dropIfExists('accounts');
    }
}
