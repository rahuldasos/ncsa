@php
    $readOnly = $readOnly ?? false;
    $selectedPermissions = (array) ($selectedPermissions ?? []);
@endphp
<div class="permissions-editor" data-permission-matrix>
    <div class="permissions-help">
        <p>Select permissions for each menu. All selects every available action in that row. A dash means the action is unavailable.</p>
        @unless($readOnly)<label class="checkbox-label"><input type="checkbox" data-permissions-all> Select all permissions</label>@endunless
    </div>
    <div class="table-scroll">
        <table class="permissions-table">
            <thead><tr><th scope="col">Module / menu</th><th scope="col">All</th><th scope="col">View</th><th scope="col">Add</th><th scope="col">Edit</th><th scope="col">Delete</th></tr></thead>
            <tbody>
            @foreach(\App\Support\Permissions::modules() as $heading=>$modules)
                <tr class="permissions-group"><th colspan="6" scope="colgroup">{{ $heading }}</th></tr>
                @foreach($modules as $module=>[$moduleLabel,$actions])
                    <tr data-permission-row>
                        <th scope="row">{{ $moduleLabel }}</th>
                        <td>@if($readOnly)<span class="muted">—</span>@else<label><input type="checkbox" data-permission-row-all aria-label="All permissions for {{ $moduleLabel }}"></label>@endif</td>
                        @foreach(['view'=>'View','add'=>'Add','edit'=>'Edit','delete'=>'Delete'] as $action=>$actionLabel)
                            <td>
                                @if(in_array($action,$actions,true))
                                    @if($readOnly)<span aria-label="{{ $actionLabel }} available">✓</span>@else
                                    <label><input type="checkbox" name="permissions[]" value="{{ $module.'.'.$action }}" data-permission-action="{{ $action }}" aria-label="{{ $actionLabel }} {{ $moduleLabel }}" @checked(\App\Support\Permissions::allows($selectedPermissions,$module.'.'.$action))></label>
                                    @endif
                                @else<span class="muted" aria-label="Unavailable">—</span>@endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
    </div>
    @unless($readOnly)<small>View opens the menu. Selecting Add, Edit or Delete also selects View. Payment changes additionally require access to edit enrollments.</small>@endunless
</div>
