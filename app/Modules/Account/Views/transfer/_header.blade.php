<section class="content-header">
    <h1>{{ $ModuleTitle }}</h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin-dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
        <li><a href="{{ route('admin.transfer.index') }}">Transfers</a></li>
    </ol>
    <ol class="breadcrumb breadcrumbbutton">
        <a style="margin-left: 3px;font-weight: bold;" href="javascript:history.back()" class="btn btn-warning waves-effect pull-right">Back</a>
        <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.account.index') }}" class="btn btn-info waves-effect pull-right">Accounts</a>
        @if (Route::currentRouteName() != 'admin.transfer.inactive')
            <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.transfer.inactive') }}" class="btn btn-danger waves-effect pull-right">Inactive Transfers</a>
        @endif
        @if (Route::currentRouteName() != 'admin.transfer.index')
            <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.transfer.index') }}" class="btn btn-success waves-effect pull-right">Active Transfers</a>
        @endif
        @if (Route::currentRouteName() != 'admin.transfer.create' && Auth::user()->type == 'Admin')
            <a style="margin-left: 3px;font-weight: bold;" href="{{ route('admin.transfer.create') }}" class="btn btn-primary waves-effect pull-right">Add Transfer</a>
        @endif
    </ol>
</section>
