{{--
    A button that sends a POST (with the CSRF token) instead of a GET link, for actions that
    change data: make inactive, roll back, delete.
    @include('backend.layout.post_button', [
        'action'  => route('admin.bank.destroy', $id),
        'confirm' => 'Are you sure?',          // optional
        'title'   => 'Inactive',
        'class'   => 'btn btn-sm btn-warning', // optional
        'style'   => '',                       // optional
        'icon'    => 'fa-ban',
        'label'   => '',                       // optional text after the icon
    ])
--}}
<form method="POST" action="{{ $action }}" style="display:inline;margin:0;"
      @isset($confirm) onsubmit="return confirm({{ json_encode($confirm) }});" @endisset>
    @csrf
    <button type="submit" title="{{ $title }}" class="{{ $class ?? '' }}" style="{{ $style ?? '' }}"><i class="fa {{ $icon }}"></i>{{ isset($label) && $label !== '' ? ' '.$label : '' }}</button>
</form>
