<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Settlement record written when a member is permanently deleted (leaves the society).
 *
 * member_id has no foreign key on purpose: the member row is deleted, this record must stay.
 *
 * - profit_paid       : the part of the member's profit actually paid out (dashboard subtracts it)
 * - deduction_amount  : the forfeited part (profit sharing of the exit year adds it, so the
 *                       remaining members share it). It is already inside bank profit, so it
 *                       must NOT be added to bank profit again.
 * - registration_fee  : kept by the society; deleted with the deposits, so the dashboard adds it back
 */
class CreateMemberExitsTable extends Migration
{
    public function up()
    {
        Schema::create('member_exits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id')->nullable();
            $table->string('member_name')->nullable();
            $table->string('mobile', 50)->nullable();
            $table->decimal('total_deposit', 14, 2)->nullable();
            $table->decimal('total_profit', 14, 2)->default(0);
            $table->decimal('deduction_amount', 14, 2)->default(0);
            $table->decimal('profit_paid', 14, 2)->default(0);
            $table->decimal('registration_fee', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->nullable();
            $table->date('exit_date');
            $table->text('note')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('exit_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('member_exits');
    }
}
