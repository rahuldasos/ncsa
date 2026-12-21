import TomSelect from 'tom-select';

function fieldLabel(select) {
    if (select.getAttribute('aria-label')) return select.getAttribute('aria-label');
    const labelledBy = select.getAttribute('aria-labelledby');
    if (labelledBy) return labelledBy.split(/\s+/).map(id => document.getElementById(id)?.textContent || '').join(' ').trim();
    const label = select.labels?.[0] || select.closest('.form-group')?.querySelector('label');
    if (label) {
        const copy = label.cloneNode(true);
        copy.querySelectorAll('select,input,.ts-wrapper').forEach(node => node.remove());
        const text = copy.textContent.replace(/\s+/g, ' ').replace(/\*/g, '').trim();
        if (text) return text;
    }
    return (select.name || 'Option').replace(/[\[\]_]+/g, ' ').trim();
}

function enhance(select) {
    if (select.tomselect || select.closest('.course-html-toolbar')) return;
    const label = fieldLabel(select);
    select.setAttribute('aria-label', label);
    const render = { no_results: () => '<div class="no-results">No matching options</div>' };
    if (select.matches('[data-calling-country]')) {
        const flags = new Map(Array.from(select.options, option => [option.value, option.dataset.flag]));
        const countryOption = (data, escape) => '<div class="calling-code-option"><img class="calling-code-flag" src="' + escape(flags.get(data.value) || '') + '" alt="" width="24" height="18"><span>' + escape(data.text) + '</span></div>';
        render.option = countryOption;
        render.item = countryOption;
    }
    const control = new TomSelect(select, {
        create: false,
        allowEmptyOption: true,
        maxOptions: null,
        searchField: ['text'],
        plugins: select.multiple ? ['remove_button', 'change_listener'] : ['dropdown_input', 'change_listener'],
        dropdownParent: 'body',
        closeAfterSelect: !select.multiple,
        selectOnTab: false,
        render,
    });
    control.wrapper.classList.add('searchable-select');
    control.dropdown.classList.add('searchable-select-dropdown');
    select.setAttribute('aria-hidden', 'true');
    control.focus_node.setAttribute('aria-label', label);
    control.control_input.setAttribute('placeholder', 'Search ' + label.toLowerCase() + '…');
    control.control_input.setAttribute('aria-label', 'Search ' + label.toLowerCase());
    control.control_input.setAttribute('autocomplete', 'off');
    if (select.getAttribute('aria-describedby')) control.focus_node.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
    control.on('dropdown_open', () => control.positionDropdown());
    // Keep an open menu attached to its field when a form/overlay scrolls.
    const reposition = () => { if (control.isOpen) control.positionDropdown(); };
    document.addEventListener('scroll', reposition, true);
    control.on('destroy', () => document.removeEventListener('scroll', reposition, true));
}

function init(root = document) {
    if (root instanceof HTMLSelectElement) enhance(root);
    root.querySelectorAll?.('select').forEach(enhance);
}

function start() {
    init();
    new MutationObserver(records => {
        records.forEach(record => {
            record.addedNodes.forEach(node => {
                if (node instanceof Element && !node.closest('.ts-wrapper,.ts-dropdown')) init(node);
            });
            if (record.type === 'attributes' && record.target instanceof HTMLSelectElement) {
                const control = record.target.tomselect;
                if (control && record.target.disabled !== control.isDisabled) record.target.disabled ? control.disable() : control.enable();
            }
        });
    }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
    document.addEventListener('reset', event => {
        setTimeout(() => event.target.querySelectorAll('select').forEach(select => select.tomselect?.sync()), 0);
    }, true);
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
else start();
