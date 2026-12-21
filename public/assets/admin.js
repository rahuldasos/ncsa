document.addEventListener('DOMContentLoaded',()=>{
    document.querySelectorAll('[data-permission-matrix]').forEach(matrix=>{
        const all=matrix.querySelector('[data-permissions-all]');
        if(!all)return;
        const actions=Array.from(matrix.querySelectorAll('[data-permission-action]'));
        const rows=Array.from(matrix.querySelectorAll('[data-permission-row]'));
        const update=()=>{
            rows.forEach(row=>{
                const boxes=Array.from(row.querySelectorAll('[data-permission-action]'));
                const toggle=row.querySelector('[data-permission-row-all]');
                toggle.checked=boxes.every(box=>box.checked);
                toggle.indeterminate=!toggle.checked&&boxes.some(box=>box.checked);
            });
            all.checked=actions.every(box=>box.checked);
            all.indeterminate=!all.checked&&actions.some(box=>box.checked);
        };
        all.addEventListener('change',()=>{actions.forEach(box=>box.checked=all.checked);update();});
        rows.forEach(row=>{
            row.querySelector('[data-permission-row-all]').addEventListener('change',event=>{
                row.querySelectorAll('[data-permission-action]').forEach(box=>box.checked=event.target.checked);update();
            });
            row.querySelectorAll('[data-permission-action]').forEach(box=>box.addEventListener('change',()=>{
                const view=row.querySelector('[data-permission-action="view"]');
                if(box.dataset.permissionAction!=='view'&&box.checked)view.checked=true;
                if(box===view&&!view.checked)row.querySelectorAll('[data-permission-action]').forEach(action=>action.checked=false);
                update();
            }));
        });
        update();
    });
    document.querySelectorAll('[data-sidebar-toggle]').forEach(button=>button.addEventListener('click',()=>document.body.classList.toggle('sidebar-open')));
    document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!window.confirm(form.dataset.confirm))event.preventDefault();}));
    const slug=document.querySelector('[name="slug"]'),name=document.querySelector('[name="name"],[name="title"]');
    if(slug&&name&&!slug.value){name.addEventListener('blur',()=>{if(!slug.value)slug.value=name.value.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');});}
});
