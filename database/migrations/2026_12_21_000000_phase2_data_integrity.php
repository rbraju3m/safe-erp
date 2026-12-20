<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Phase 2: money and dates stored as real types, and history that can't be wiped by a delete.
 *
 * - deposite / expense / bankprofitexpense .amount: varchar -> DECIMAL(14,2)
 * - expense / bankprofitexpense .ex_date: varchar -> DATE (the five 2023-02-29 bank entries,
 *   a date that doesn't exist, become 2023-02-28 so they stay in 2023)
 * - deposite.payment_date: 'dd-mm-yyyy' text -> DATE; deposite.year -> SMALLINT
 * - deposite.status gains 'refunded' (deposits paid back to a member who left)
 * - member.status gains 'left' (member settled and gone; row kept for history)
 * - deposits and profit history no longer disappear when a member row is deleted
 *   (ON DELETE CASCADE -> RESTRICT)
 * - member_exits.deposits_retained: 1 when the leaver's deposits were kept (marked refunded)
 *   instead of deleted, as every exit from now on is
 *
 * Every column is checked for values that wouldn't convert before anything is altered.
 */
class Phase2DataIntegrity extends Migration
{
    public function up()
    {
        $this->assertConvertible();

        DB::table('bankprofitexpense')->where('ex_date', '2023-02-29')->update(['ex_date' => '2023-02-28']);
        DB::table('expense')->where('ex_date', '2023-02-29')->update(['ex_date' => '2023-02-28']);

        DB::statement("UPDATE deposite SET payment_date = DATE_FORMAT(STR_TO_DATE(payment_date, '%d-%m-%Y'), '%Y-%m-%d')
                       WHERE payment_date REGEXP '^[0-9]{2}-[0-9]{2}-[0-9]{4}$'");

        DB::statement("ALTER TABLE deposite
            MODIFY amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            MODIFY year SMALLINT UNSIGNED NULL,
            MODIFY payment_date DATE NULL,
            MODIFY status ENUM('active','inactive','refunded') NULL");

        DB::statement("ALTER TABLE expense
            MODIFY amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            MODIFY ex_date DATE NULL");

        DB::statement("ALTER TABLE bankprofitexpense
            MODIFY amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            MODIFY ex_date DATE NULL,
            MODIFY type ENUM('Profit','Expense') NULL");

        DB::statement("ALTER TABLE member MODIFY status ENUM('active','inactive','left') NULL");

        DB::statement('ALTER TABLE deposite DROP FOREIGN KEY deposite_member_id_foreign');
        DB::statement('ALTER TABLE deposite ADD CONSTRAINT deposite_member_id_foreign
            FOREIGN KEY (member_id) REFERENCES member(id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE profit_distribute_member DROP FOREIGN KEY profit_distribute_member_member_id_foreign');
        DB::statement('ALTER TABLE profit_distribute_member ADD CONSTRAINT profit_distribute_member_member_id_foreign
            FOREIGN KEY (member_id) REFERENCES member(id) ON DELETE RESTRICT');

        DB::statement('ALTER TABLE deposite ADD INDEX deposite_member_year_month_index (member_id, year, month)');

        DB::statement("ALTER TABLE member_exits
            ADD deposits_retained TINYINT(1) NOT NULL DEFAULT 0 AFTER registration_fee");
    }

    public function down()
    {
        DB::statement('ALTER TABLE member_exits DROP COLUMN deposits_retained');
        DB::statement('ALTER TABLE deposite DROP INDEX deposite_member_year_month_index');

        DB::statement('ALTER TABLE deposite DROP FOREIGN KEY deposite_member_id_foreign');
        DB::statement('ALTER TABLE deposite ADD CONSTRAINT deposite_member_id_foreign
            FOREIGN KEY (member_id) REFERENCES member(id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE profit_distribute_member DROP FOREIGN KEY profit_distribute_member_member_id_foreign');
        DB::statement('ALTER TABLE profit_distribute_member ADD CONSTRAINT profit_distribute_member_member_id_foreign
            FOREIGN KEY (member_id) REFERENCES member(id) ON DELETE CASCADE');

        // 'left' members / 'refunded' deposits must be resolved before going back.
        DB::statement("ALTER TABLE member MODIFY status ENUM('active','inactive') NULL");
        DB::statement("ALTER TABLE bankprofitexpense MODIFY amount VARCHAR(255) NULL, MODIFY ex_date VARCHAR(255) NULL, MODIFY type VARCHAR(255) NULL");
        DB::statement("ALTER TABLE expense MODIFY amount VARCHAR(255) NULL, MODIFY ex_date VARCHAR(255) NULL");
        DB::statement("ALTER TABLE deposite MODIFY amount VARCHAR(50) NULL, MODIFY year VARCHAR(50) NULL,
            MODIFY payment_date VARCHAR(50) NULL, MODIFY status ENUM('active','inactive') NULL");
        DB::statement("UPDATE deposite SET payment_date = DATE_FORMAT(payment_date, '%d-%m-%Y') WHERE payment_date IS NOT NULL");
    }

    private function assertConvertible()
    {
        $checks = [
            'deposit amount'       => "SELECT COUNT(*) c FROM deposite WHERE amount IS NOT NULL AND amount NOT REGEXP '^[0-9]+(\\\\.[0-9]+)?$'",
            'deposit year'         => "SELECT COUNT(*) c FROM deposite WHERE year IS NOT NULL AND year NOT REGEXP '^[0-9]{4}$'",
            'deposit payment_date' => "SELECT COUNT(*) c FROM deposite WHERE payment_date IS NOT NULL AND STR_TO_DATE(payment_date, '%d-%m-%Y') IS NULL",
            'expense amount'       => "SELECT COUNT(*) c FROM expense WHERE amount IS NOT NULL AND amount NOT REGEXP '^[0-9]+(\\\\.[0-9]+)?$'",
            'expense ex_date'      => "SELECT COUNT(*) c FROM expense WHERE ex_date IS NOT NULL AND ex_date <> '2023-02-29' AND STR_TO_DATE(ex_date, '%Y-%m-%d') IS NULL",
            'bank amount'          => "SELECT COUNT(*) c FROM bankprofitexpense WHERE amount IS NOT NULL AND amount NOT REGEXP '^[0-9]+(\\\\.[0-9]+)?$'",
            'bank ex_date'         => "SELECT COUNT(*) c FROM bankprofitexpense WHERE ex_date IS NOT NULL AND ex_date <> '2023-02-29' AND STR_TO_DATE(ex_date, '%Y-%m-%d') IS NULL",
            'bank type'            => "SELECT COUNT(*) c FROM bankprofitexpense WHERE type IS NOT NULL AND LOWER(type) NOT IN ('profit','expense')",
        ];
        foreach ($checks as $what => $sql) {
            $bad = DB::selectOne($sql)->c;
            if ($bad > 0) {
                throw new RuntimeException("Phase 2 migration stopped: {$bad} row(s) with a {$what} that can't be converted. Fix them first; nothing was changed.");
            }
        }
    }
}
