<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A year's profit sharing can be saved only once. */
class AddUniqueProfitYearToProfitDistribute extends Migration
{
    public function up()
    {
        Schema::table('profit_distribute', function (Blueprint $table) {
            $table->unique('profit_year');
        });
    }

    public function down()
    {
        Schema::table('profit_distribute', function (Blueprint $table) {
            $table->dropUnique(['profit_year']);
        });
    }
}
