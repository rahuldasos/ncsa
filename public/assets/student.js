document.addEventListener('DOMContentLoaded',()=>{
    const toggle=document.querySelector('#sidebar-toggle');
    if(toggle)toggle.addEventListener('click',()=>document.querySelector('#student-sidebar').classList.toggle('open'));
    document.querySelectorAll('[data-country-select]').forEach(select=>{
        const form=select.closest('form')||document;
        const stateField=form.querySelector('[data-registration-state]');
        const indiaState=stateField?.querySelector('[data-indian-state]');
        const otherState=stateField?.querySelector('[data-other-state]');
        const callingCountry=form.querySelector('[data-calling-country]');
        const updateDialCode=()=>{
            const code=form.querySelector('[data-country-code]');
            const selected=callingCountry?.options[callingCountry.selectedIndex];
            if(code&&selected?.dataset.dialCode)code.value=selected.dataset.dialCode;
        };
        if(callingCountry){callingCountry.addEventListener('change',updateDialCode);updateDialCode();}
        const change=(initial=false)=>{
            const option=select.options[select.selectedIndex];
            const code=form.querySelector('[data-country-code]');
            if(callingCountry){
                if(!initial&&Array.from(callingCountry.options).some(option=>option.value===select.value)){
                    if(callingCountry.tomselect)callingCountry.tomselect.setValue(select.value);
                    else callingCountry.value=select.value;
                }
                updateDialCode();
            }else if(code&&option?.dataset.code)code.value=option.dataset.code;
            form.querySelectorAll('[data-india-only]').forEach(el=>el.hidden=select.value!=='IN');
            if(indiaState&&otherState){
                const isIndia=select.value==='IN';
                stateField.querySelector('[data-indian-state-field]').hidden=!isIndia;
                stateField.querySelector('[data-other-state-field]').hidden=isIndia;
                indiaState.disabled=!isIndia;
                otherState.disabled=isIndia;
                if(indiaState.tomselect){
                    if(isIndia&&indiaState.tomselect.isDisabled)indiaState.tomselect.enable();
                    if(!isIndia&&!indiaState.tomselect.isDisabled)indiaState.tomselect.disable();
                    if(!isIndia)indiaState.tomselect.close();
                }
                stateField.querySelector('[data-state-label]').htmlFor=isIndia?(indiaState.tomselect?.focus_node.id||indiaState.id):otherState.id;
            }
        };
        select.addEventListener('change',()=>change());
        change(true);
        select.form?.addEventListener('reset',()=>setTimeout(()=>change(true),0));
    });
});
