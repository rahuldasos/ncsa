<form method="post" action="{{ $actionUrl }}" class="list-action-form" data-confirm="{{ $actionConfirm }}">
    @csrf @method($actionMethod)
    <button type="submit" class="list-action list-action-{{ $actionIcon }}" title="{{ $actionLabel }}" aria-label="{{ $actionLabel }}">@include('admin.partials.action-icon',['icon'=>$actionIcon])</button>
</form>
