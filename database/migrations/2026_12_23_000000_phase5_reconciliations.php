<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5: bank reconciliation. Each row is a balance read off a bank statement (or a cash count)
 * for one account on one date. The book balance is not stored: it is worked out from the ledger
 * when shown, so entering a missing record later updates the difference.
 */
class Phase5Reconciliations extends Migration
{
    public function up()
    {
        Schema::create('account_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('account_id');
            $table->date('statement_date');
            $table->decimal('statement_balance', 14, 2);
            $table->string('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('restrict');
            $table->unique(['account_id', 'statement_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('account_reconciliations');
    }
}
