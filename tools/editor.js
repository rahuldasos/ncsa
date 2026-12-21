import { Editor, Mark } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { TableKit } from '@tiptap/extension-table';
import Image from '@tiptap/extension-image';
import './editor.css';
import { createCourseEditor } from './course-editor';
import { courseToolbarIcons } from './course-toolbar-icons';

const toolbarIcons = {
 Bold: '<path d="M6 12h8a4 4 0 0 1 0 8H6V4h7a4 4 0 0 1 0 8"/>',
 Italic: '<path d="M19 4H9m6 0L9 20m6 0H5"/>',
 Heading: '<path d="M5 4v16M19 4v16M5 12h14"/>',
 Bullets: '<path d="M9 5h12M9 12h12M9 19h12"/><circle cx="4" cy="5" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="19" r="1"/>',
 Numbers: '<path d="M11 6h10m-10 6h10m-10 6h10M4 4h1v5m-1 0h2m-3 5a2 2 0 0 1 4 0c0 2-4 3-4 5h4"/>',
 Table: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M3 15h18M9 4v16m6-16v16"/>',
 'Add row': '<rect x="3" y="3" width="18" height="11" rx="2"/><path d="M3 8h18M9 3v11m6-11v11M7 19h10m-5-3v6"/>',
 'Add column': '<rect x="3" y="3" width="11" height="18" rx="2"/><path d="M8 3v18M3 9h11M3 15h11m5-8v10m-3-5h6"/>',
 'Delete row': '<rect x="3" y="3" width="18" height="11" rx="2"/><path d="M3 8h18M9 3v11m6-11v11M7 19h10"/>',
 'Delete column': '<rect x="3" y="3" width="11" height="18" rx="2"/><path d="M8 3v18M3 9h11M3 15h11m5-8v10"/>',
 Link: '<path d="M10 13a4 4 0 0 0 6 0l4-4a4 4 0 0 0-6-6l-2 2m2 6a4 4 0 0 0-6 0l-4 4a4 4 0 0 0 6 6l2-2"/>',
 'Upload image': '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8" cy="8" r="1.5"/><path d="m3 18 5-5 4 4 5-6 4 4"/>',
 Undo: '<path d="M9 5 4 10l5 5m-5-5h10a5 5 0 0 1 0 10h-2"/>',
 Redo: '<path d="m15 5 5 5-5 5m5-5H10a5 5 0 0 0 0 10h2"/>',
};

const Span = Mark.create({
 name: 'span',
 parseHTML: () => [{ tag: 'span' }],
 renderHTML: () => ['span', 0],
});

const icon = title => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${toolbarIcons[title]||courseToolbarIcons[title]||''}</svg>`;

function toolbarMenu(iconName, label) {
 const menu=document.createElement('details');
 menu.className='rich-format-menu';
 const toggle=document.createElement('summary');
 toggle.innerHTML=icon(iconName);
 toggle.title=label;
 toggle.setAttribute('aria-label',label);
 const options=document.createElement('div');
 options.className='rich-format-options';
 menu.append(toggle,options);
 menu.addEventListener('focusout',event=>{
  if(!menu.contains(event.relatedTarget))menu.open=false;
 });
 menu.addEventListener('keydown',event=>{
  if(event.key==='Escape'&&menu.open){
   toggle.focus();
   menu.open=false;
  }
 });
 return {menu,toggle,options};
}

document.querySelectorAll('textarea[data-rich-editor]').forEach(textarea=>{
 if(textarea.hasAttribute('data-course-mode-field')){createCourseEditor(textarea,icon,toolbarMenu);return;}
 const label=textarea.labels?.[0];
 const name=label?.textContent.trim()||'Content';
 const wrapper=document.createElement('div');wrapper.className='rich-editor';
 const modes=document.createElement('div');modes.className='rich-modes';modes.setAttribute('role','group');modes.setAttribute('aria-label',name+' editing mode');
 const toolbar=document.createElement('div');toolbar.className='rich-toolbar';toolbar.setAttribute('role','group');toolbar.setAttribute('aria-label','Text formatting');
 const area=document.createElement('div');area.className='rich-visual';area.id=textarea.id+'-visual';
 textarea.after(wrapper);wrapper.append(modes,toolbar,area,textarea);
 textarea.classList.add('rich-source');textarea.hidden=true;textarea.spellcheck=false;
 textarea.setAttribute('aria-label',name+' HTML source');
 let mode='visual';
 let lastSource=textarea.value;
 const editor=new Editor({
  element:area,extensions:[StarterKit,TableKit,Image,Span],content:textarea.value,
  editorProps:{attributes:{'aria-label':name+' visual editor','role':'textbox','aria-multiline':'true'}},
  onUpdate:({editor})=>{textarea.value=editor.getHTML();lastSource=textarea.value;}
 });
 const showMode=next=>{
  if(next===mode)return;
  if(next==='visual'&&textarea.value!==lastSource){
   editor.commands.setContent(textarea.value,{emitUpdate:false});
   lastSource=textarea.value;
  }
  mode=next;
  textarea.hidden=mode!=='html';area.hidden=mode==='html';toolbar.hidden=mode==='html';
  visualButton.setAttribute('aria-pressed',String(mode==='visual'));
  htmlButton.setAttribute('aria-pressed',String(mode==='html'));
  if(mode==='html')textarea.focus();else editor.commands.focus();
 };
 const modeButton=(text,value,controls)=>{
  const button=document.createElement('button');button.type='button';button.textContent=text;
  button.setAttribute('aria-pressed',String(mode===value));button.setAttribute('aria-controls',controls);
  button.addEventListener('click',()=>showMode(value));modes.append(button);return button;
 };
 const visualButton=modeButton('Visual','visual',area.id);
 const htmlButton=modeButton('HTML','html',textarea.id);
 label?.addEventListener('click',event=>{event.preventDefault();if(mode==='html')textarea.focus();else editor.commands.focus();});
 const add=(title,action)=>{
  const button=document.createElement('button');button.type='button';button.title=title;button.setAttribute('aria-label',title);
  button.innerHTML=icon(title);
  button.addEventListener('click',action);toolbar.append(button);
 };
 add('Bold',()=>editor.chain().focus().toggleBold().run());
 add('Italic',()=>editor.chain().focus().toggleItalic().run());
 const {menu:formatMenu,options:formatOptions}=toolbarMenu('Heading','Text format');
 const addFormat=(label,apply)=>{
  const option=document.createElement('button');
  option.type='button';
  option.textContent=label;
  option.addEventListener('click',()=>{
   formatMenu.open=false;
   apply(editor.chain().focus()).run();
  });
  formatOptions.append(option);
 };
 for(const level of [1,2,3,4,5,6]){
  addFormat('H'+level,chain=>chain.setHeading({level}));
 }
 addFormat('Paragraph (p)',chain=>chain.setParagraph());
 addFormat('Span (inline)',chain=>chain.toggleMark('span'));
 toolbar.append(formatMenu);
 add('Bullets',()=>editor.chain().focus().toggleBulletList().run());
 add('Numbers',()=>editor.chain().focus().toggleOrderedList().run());
 const {menu:tableMenu,toggle:tableToggle,options:tableOptions}=toolbarMenu('Table','Table');
 const dimensions=document.createElement('div');
 dimensions.className='rich-table-dimensions';
 const dimensionInput=label=>{
  const field=document.createElement('label');
  const input=document.createElement('input');
  input.type='text';
  input.inputMode='numeric';
  input.value='3';
  field.append(label,input);
  dimensions.append(field);
  return input;
 };
 const rowInput=dimensionInput('Rows');
 const columnInput=dimensionInput('Columns');
 const dimensionError=document.createElement('small');
 dimensionError.setAttribute('role','status');
 dimensionError.className='rich-table-error';
 const insert=document.createElement('button');
 insert.type='button';
 insert.textContent='Insert table';
 const insertTable=()=>{
  const rows=Number(rowInput.value);
  const cols=Number(columnInput.value);
  if(!Number.isInteger(rows)||rows<1||rows>50||!Number.isInteger(cols)||cols<1||cols>20){
   dimensionError.textContent='Enter 1–50 rows and 1–20 columns.';
   return;
  }
  tableMenu.open=false;
  editor.chain().focus().insertTable({rows,cols,withHeaderRow:true}).run();
 };
 insert.addEventListener('click',insertTable);
 dimensions.addEventListener('keydown',event=>{
  if(event.key==='Enter'&&event.target instanceof HTMLInputElement){
   event.preventDefault();
   insertTable();
  }
 });
 dimensions.append(insert,dimensionError);
 const tableActions=document.createElement('div');
 const actions=[
  ['Add row below','addRowAfter'],
  ['Add column to the right','addColumnAfter'],
  ['Delete row','deleteRow'],
  ['Delete column','deleteColumn'],
 ].map(([label,command])=>{
  const button=document.createElement('button');
  button.type='button';
  button.textContent=label;
  button.addEventListener('click',()=>{
   tableMenu.open=false;
   editor.chain().focus()[command]().run();
  });
  tableActions.append(button);
  return {button,command};
 });
 tableToggle.addEventListener('click',()=>{
  const inTable=editor.isActive('table');
  dimensions.hidden=inTable;
  tableActions.hidden=!inTable;
  dimensionError.textContent='';
  for(const {button,command} of actions)button.disabled=!editor.can()[command]();
 });
 tableOptions.append(dimensions,tableActions);
 toolbar.append(tableMenu);
 add('Link',()=>{const href=prompt('Link URL (https://...)');if(href&&/^https?:\/\//i.test(href))editor.chain().focus().setLink({href}).run();});
 add('Upload image',()=>{
  const picker=document.createElement('input');picker.type='file';picker.accept='image/jpeg,image/png,image/webp';
  picker.onchange=async()=>{
   if(!picker.files[0])return;
   try{
    const data=new FormData();data.append('file',picker.files[0]);
    const response=await fetch(document.querySelector('meta[name="app-url"]').content+'/admin/media',{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},body:data});
    const result=await response.json();
    if(!response.ok||!result.url)throw new Error('Upload failed');
    showMode('visual');editor.chain().focus().setImage({src:result.url}).run();
   }catch{alert('Upload failed. Choose a supported image.');}
  };
  picker.click();
 });
 add('Undo',()=>editor.chain().focus().undo().run());
 add('Redo',()=>editor.chain().focus().redo().run());
 // The original textarea is always the submitted value, including unswitched HTML edits.
});
