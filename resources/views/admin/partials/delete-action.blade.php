@if(auth()->user()->canAccess($deleteModule.'.delete'))
@include('admin.partials.action-form',[
    'actionUrl'=>$deleteUrl,
    'actionMethod'=>'DELETE',
    'actionIcon'=>'delete',
    'actionLabel'=>'Delete record',
    'actionConfirm'=>$deleteConfirm??'Permanently delete this record? This cannot be undone.',
])
@endif
