import katex from 'katex';

export const courseFeatureStyles = `
[data-course-video]{display:block;max-width:100%;width:100%;margin:16px 0}
iframe[data-course-video]{aspect-ratio:16/9;height:auto;border:0}
[data-course-checklist]{list-style:none!important;padding-left:0!important}
[data-course-checklist]>li{display:block;list-style:none!important;margin:8px 0}
[data-course-check]{display:inline-block;margin-right:.5em;cursor:pointer;user-select:none}
[data-course-equation]{display:inline-block;max-width:100%;overflow-x:auto;vertical-align:middle;padding:.1em .2em}
[data-course-equation] math{font-size:1.1em}
`;

export function equationMarkup(latex) {
    return katex.renderToString(latex, {output:'mathml', throwOnError:true, trust:false, maxExpand:1000, maxSize:20});
}

export function renderCourseFeatures(doc, editable = false) {
    if (!doc.querySelector('[data-course-video],[data-course-checklist],[data-course-equation]')) return;
    if (!doc.querySelector('[data-course-feature-styles]')) {
        const style=doc.createElement('style');
        style.dataset.courseFeatureStyles='';
        if(editable) style.dataset.courseEditorAsset='';
        style.textContent=courseFeatureStyles;
        doc.head.append(style);
    }
    doc.querySelectorAll('[data-course-equation]').forEach(element=>{
        const latex=element.dataset.courseEquation;
        if(element.dataset.courseRendered===latex)return;
        try { element.innerHTML=equationMarkup(latex); }
        catch { element.textContent=latex; }
        element.dataset.courseRendered=latex;
        if(editable)element.contentEditable='false';
    });
    doc.querySelectorAll('[data-course-check]').forEach(element=>{
        const checked=element.dataset.courseCheck==='true';
        element.textContent=checked?'☑':'☐';
        element.setAttribute('role','checkbox');
        element.setAttribute('aria-checked',String(checked));
        if(editable)element.contentEditable='false';
    });
}
