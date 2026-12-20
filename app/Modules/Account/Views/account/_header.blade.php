<section class="content-header">
    <h1>{{ $ModuleTitle }}</h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin-dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="{{ route('admin.account.index') }}">Accounts</a></li>
    </ol>
    <ol class="breadcrumb breadcrumbbutton">
        <a style="margin-left: 3px;font-weight: bold;" href="javascript:history.back()" class="btn btn-warning waves-effect pull-right">Back</a>
        <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.transfer.index') }}" class="btn btn-info waves-effect pull-right">Transfers</a>
        @if (Route::currentRouteName() != 'admin.account.index')
            <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.account.index') }}" class="btn btn-success waves-effect pull-right">Accounts</a>
        @endif
        @if (Route::currentRouteName() != 'admin.account.create' && Auth::user()->type == 'Admin')
            <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.account.create') }}" class="btn btn-primary waves-effect pull-right">Add Account</a>
        @endif
    </ol>
</section>
