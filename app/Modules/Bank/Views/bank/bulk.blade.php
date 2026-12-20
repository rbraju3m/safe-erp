@extends('backend.layout.master')

@php
    $categories = \App\Modules\Bank\Requests\BankRequest::CATEGORIES;
    $projects = \App\Modules\Expense\Models\Project::orderBy('name')->pluck('name', 'id');
    $accounts = \App\Modules\Account\Models\Account::options();
    $oldRows = old('rows', []);
    $rowCount = max(12, count($oldRows) ? max(array_keys($oldRows)) + 1 : 0);
@endphp

@section('body')
    <div class="content-wrapper">
        <section class="content-header">
            <h1 style="text-transform: uppercase;font-weight: bold;font-size: 18px;">{{ $ModuleTitle }}</h1>
            <ol class="breadcrumb">
                <li><a href="{{ route('admin-dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
                <li><a href="{{ route('admin.bank.index') }}">Bank profit / expense</a></li>
                <li class="active">{{ $pageTitle }}</li>
            </ol>
        </section>

        <section class="content">
            @include('backend.layout.msg')
            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Nothing was saved.</strong> Fix these and save again:<br>
                    @foreach (array_unique($errors->all()) as $e) {{ $e }}<br> @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.bank.bulk.store') }}">
                @csrf
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">{{ $pageTitle }}</h3>
                    </div>
                    <div class="box-body">
                        <p class="text-muted">Type in the interest, charges and tax lines from one account's statement. Empty rows are
                            ignored. Leave the description empty to use the category and account name. All rows are saved together, or none.</p>
                        <div class="form-inline" style="margin-bottom: 12px;">
                            <label for="bulk-account">Account <span style="color:red">*</span></label>
                            <select id="bulk-account" name="account_id" class="form-control" required>
                                <option value="">Choose account</option>
                                @foreach ($accounts as $id => $name)
                                    <option value="{{ $id }}" @if ((string) $accountId === (string) $id) selected @endif>{{ $name }}</option>
                                @endforeach
                            </select>
                            <label class="checkbox-inline" style="margin-left: 20px;">
                                <input type="checkbox" name="allow_duplicates" value="1" @if (old('allow_duplicates')) checked @endif>
                                Allow duplicates (the same date, category and amount really happened twice)
                            </label>
                        </div>

                        <table class="table table-condensed table-bordered" id="bulk-table">
                            <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th style="width: 170px;">Date</th>
                                <th style="width: 200px;">Category</th>
                                <th style="width: 150px;">Amount</th>
                                <th>Description (optional)</th>
                                <th style="width: 200px;">Project (investment return only)</th>
                            </tr>
                            </thead>
                            <tbody>
                            @for ($i = 0; $i < $rowCount; $i++)
                                @php $r = $oldRows[$i] ?? []; $n = $i + 1; @endphp
                                <tr class="{{ $errors->has("rows.$n.*") ? 'danger' : '' }}">
                                    <td class="text-muted bulk-n">{{ $n }}</td>
                                    <td><input type="date" name="rows[{{ $i }}][ex_date]" value="{{ $r['ex_date'] ?? '' }}" max="{{ date('Y-m-d') }}" class="form-control input-sm"></td>
                                    <td>
                                        <select name="rows[{{ $i }}][category]" class="form-control input-sm bulk-cat">
                                            @foreach ($categories as $type => $cats)
                                                <optgroup label="{{ $type === 'Profit' ? 'Money in' : 'Money out' }}">
                                                    @foreach ($cats as $cat)
                                                        <option value="{{ $cat }}" @if (($r['category'] ?? 'Bank Interest') === $cat) selected @endif>{{ $cat }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="text" name="rows[{{ $i }}][amount]" value="{{ $r['amount'] ?? '' }}" class="form-control input-sm text-right" placeholder="0.00"></td>
                                    <td><input type="text" name="rows[{{ $i }}][name]" value="{{ $r['name'] ?? '' }}" maxlength="255" class="form-control input-sm"></td>
                                    <td>
                                        <select name="rows[{{ $i }}][project_id]" class="form-control input-sm bulk-proj">
                                            <option value="">-</option>
                                            @foreach ($projects as $pid => $pname)
                                                <option value="{{ $pid }}" @if ((string) ($r['project_id'] ?? '') === (string) $pid) selected @endif>{{ $pname }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endfor
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-sm btn-default" id="bulk-more"><i class="fa fa-plus"></i> 6 more rows</button>
                        <span class="pull-right" style="font-size: 15px;">Money in: <strong id="bulk-in">0.00</strong> &nbsp; Money out: <strong id="bulk-out">0.00</strong></span>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-primary">Save all</button>
                        <a href="{{ url()->previous() }}" class="btn btn-default">Cancel</a>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection

@push('per_page_js')
    <script>
        (function () {
            var table = document.getElementById('bulk-table'), tbody = table.tBodies[0];
            var moneyOut = @json($categories['Expense']);
            var fmt = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            function sync() {
                var tin = 0, tout = 0;
                Array.prototype.forEach.call(tbody.rows, function (tr) {
                    var cat = tr.querySelector('.bulk-cat').value, proj = tr.querySelector('.bulk-proj');
                    proj.disabled = cat !== 'Investment Return';
                    var amt = parseFloat((tr.querySelector('input[name$="[amount]"]').value || '').replace(/[,\s]/g, '')) || 0;
                    if (moneyOut.indexOf(cat) >= 0) { tout += amt; } else { tin += amt; }
                });
                document.getElementById('bulk-in').textContent = fmt.format(tin);
                document.getElementById('bulk-out').textContent = fmt.format(tout);
            }

            document.getElementById('bulk-more').addEventListener('click', function () {
                var last = tbody.rows[tbody.rows.length - 1];
                for (var k = 0; k < 6; k++) {
                    var i = tbody.rows.length, tr = last.cloneNode(true);
                    tr.className = '';
                    tr.querySelector('.bulk-n').textContent = i + 1;
                    tr.querySelectorAll('input, select').forEach(function (el) {
                        el.name = el.name.replace(/rows\[\d+\]/, 'rows[' + i + ']');
                        if (el.tagName === 'INPUT') { el.value = ''; }
                    });
                    tr.querySelector('.bulk-cat').value = last.querySelector('.bulk-cat').value;
                    tr.querySelector('.bulk-proj').value = '';
                    tbody.appendChild(tr);
                }
                sync();
            });
            table.addEventListener('change', sync);
            table.addEventListener('input', sync);
            sync();
        })();
    </script>
@endpush
