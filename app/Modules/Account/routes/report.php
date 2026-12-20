<?php

// Read-only reports built on FinanceSummary (the same numbers as the dashboard).
Route::prefix('admin-report')->name('admin.report.')->group(function () {
    Route::get('transactions', 'ReportController@transactions')->name('transactions');
});
