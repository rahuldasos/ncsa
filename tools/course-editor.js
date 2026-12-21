import { renderCourseFeatures, equationMarkup } from './course-content-features';

export function createCourseEditor(textarea, icon, toolbarMenu) {
 const modeField=document.getElementById(textarea.dataset.courseModeField);
 const label=textarea.labels?.[0], name=label?.textContent.trim()||'Content';
 const wrapper=document.createElement('div');wrapper.className='rich-editor';
 const modes=document.createElement('div');modes.className='rich-modes';modes.setAttribute('role','group');modes.setAttribute('aria-label',name+' editing mode');
 const toolbar=document.createElement('div');toolbar.className='rich-toolbar course-html-toolbar';toolbar.setAttribute('role','toolbar');toolbar.setAttribute('aria-label',name+' formatting');toolbar.inert=true;
 const toolbarItems=document.createElement('div');toolbarItems.className='course-toolbar-row';toolbarItems.setAttribute('role','group');toolbarItems.setAttribute('aria-label','Formatting controls');toolbar.append(toolbarItems);
 const frame=document.createElement('iframe');frame.title=name+' visual editor';frame.className='course-visual-frame';frame.setAttribute('sandbox','allow-same-origin');frame.src=textarea.dataset.courseFrame;
 textarea.after(wrapper);wrapper.append(modes,toolbar,frame,textarea);
 textarea.classList.add('rich-source');textarea.hidden=true;textarea.spellcheck=false;textarea.setAttribute('aria-label',name+' HTML source');
 let mode='visual',ready=false,savedRange=null;
 const custom=()=>modeField.value==='html', sourceDocument=()=>frame.contentDocument;
 const escape=value=>String(value).replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
 function rememberSelection(){const selection=frame.contentWindow.getSelection();if(selection.rangeCount&&sourceDocument().body.contains(selection.anchorNode))savedRange=selection.getRangeAt(0).cloneRange();}
 function sync(){
  const doc=sourceDocument(),root=(custom()?doc.documentElement:doc.body).cloneNode(true);
  root.querySelectorAll('[data-course-editor-asset]').forEach(node=>node.remove());
  root.querySelectorAll('[data-course-equation]').forEach(node=>{node.textContent=node.dataset.courseEquation;node.removeAttribute('data-course-rendered');node.removeAttribute('contenteditable');});
  root.querySelectorAll('[data-course-check]').forEach(node=>node.removeAttribute('contenteditable'));
  if(custom()){root.querySelector('body')?.removeAttribute('contenteditable');textarea.value=(doc.doctype?'<!DOCTYPE '+doc.doctype.name+'>\n':'')+root.outerHTML;}
  else textarea.value=root.innerHTML;
 }
 function focus(){
  if(!ready)return;
  frame.contentWindow.focus();
  if(savedRange&&sourceDocument().body.contains(savedRange.startContainer)){const selection=frame.contentWindow.getSelection();selection.removeAllRanges();selection.addRange(savedRange);}
 }
 function command(commandName,value=null,after=null){if(!ready)return;focus();sourceDocument().execCommand(commandName,false,value);after?.();rememberSelection();renderCourseFeatures(sourceDocument(),true);sync();}
 function nodeAtCursor(selector){focus();const node=frame.contentWindow.getSelection().anchorNode;return (node?.nodeType===1?node:node?.parentElement)?.closest(selector);}
 function replaceNode(node,html,after){const range=sourceDocument().createRange();range.selectNode(node);savedRange=range;command('insertHTML',html,after);}
 function decorateChecklists(){sourceDocument().querySelectorAll('ul[data-course-checklist]>li').forEach(item=>{if(!item.querySelector(':scope > [data-course-check]')){const mark=sourceDocument().createElement('span');mark.dataset.courseCheck='false';mark.textContent='☐';item.prepend(mark);}});}
 function render(){
  if(!ready)return;savedRange=null;
  const doc=sourceDocument();doc.open();doc.write(textarea.value||'<!doctype html><html><head></head><body><p><br></p></body></html>');doc.close();
  const base=doc.createElement('base');base.href=textarea.dataset.courseBase;base.dataset.courseEditorAsset='';if(!doc.querySelector('base'))doc.head.prepend(base);
  if(!custom()){
   for(const url of JSON.parse(textarea.dataset.courseStyles)){const link=doc.createElement('link');link.rel='stylesheet';link.href=url;link.dataset.courseEditorAsset='';doc.head.append(link);}
   doc.body.className='public-site rich-content';
   const style=doc.createElement('style');style.dataset.courseEditorAsset='';style.textContent='body{margin:0;padding:18px;min-height:270px;background:#fff}body:focus{outline:none}';doc.head.append(style);
  }
  doc.body.contentEditable='true';doc.body.setAttribute('aria-label',name+' visual editor');renderCourseFeatures(doc,true);
  doc.body.addEventListener('input',()=>{decorateChecklists();renderCourseFeatures(doc,true);sync();});
  doc.addEventListener('selectionchange',rememberSelection);
  doc.addEventListener('click',event=>{
   const check=event.target.closest('[data-course-check]');
   if(check){event.preventDefault();const clone=check.cloneNode(true);clone.dataset.courseCheck=String(check.dataset.courseCheck!=='true');clone.textContent=clone.dataset.courseCheck==='true'?'☑':'☐';replaceNode(check,clone.outerHTML);return;}
   if(event.target.closest('a'))event.preventDefault();
  });
  doc.addEventListener('dblclick',event=>{const equation=event.target.closest('[data-course-equation]');if(equation)insertEquation(equation);});
  doc.addEventListener('keydown',event=>{if(event.key==='Tab'&&nodeAtCursor('li')){event.preventDefault();command(event.shiftKey?'outdent':'indent');}});
 }
 function showMode(next){if(mode===next)return;mode=next;textarea.hidden=mode!=='html';frame.hidden=mode==='html';toolbar.hidden=mode==='html';visual.setAttribute('aria-pressed',String(mode==='visual'));html.setAttribute('aria-pressed',String(mode==='html'));if(mode==='visual')render();else textarea.focus();}
 function modeButton(text,value){const button=document.createElement('button');button.type='button';button.textContent=text;button.setAttribute('aria-pressed',String(mode===value));button.addEventListener('click',()=>showMode(value));modes.append(button);return button;}
 const visual=modeButton('Visual','visual'),html=modeButton('HTML','html');
 textarea.addEventListener('input',()=>{modeField.value='html';});
 frame.addEventListener('load',()=>{if(ready)return;ready=true;toolbar.inert=false;render();});
 label?.addEventListener('click',event=>{event.preventDefault();if(mode==='html')textarea.focus();else focus();});
 function button(row,title,action){const item=document.createElement('button');item.type='button';item.innerHTML=icon(title);item.title=title;item.setAttribute('aria-label',title);item.addEventListener('mousedown',event=>event.preventDefault());item.addEventListener('click',action);row.append(item);return item;}
 function select(row,title,choices,apply){const field=document.createElement('label');field.className='course-toolbar-select';field.title=title;const text=document.createElement('span');text.className='sr-only';text.textContent=title;const input=document.createElement('select');input.setAttribute('aria-label',title);choices.forEach(([value,text])=>{const option=document.createElement('option');option.value=value;option.textContent=text;input.append(option);});input.addEventListener('change',()=>{if(input.value){apply(input.value);input.value='';}});field.append(text,input);row.append(field);return input;}
 function color(row,title,commandName,initial){const field=document.createElement('label');field.className='course-toolbar-color';field.title=title;field.innerHTML=icon(title);const input=document.createElement('input');input.type='color';input.value=initial;input.setAttribute('aria-label',title);input.addEventListener('input',()=>command(commandName,input.value));field.append(input);row.append(field);}
 // Text and typography.
 button(toolbarItems,'Bold',()=>command('bold'));button(toolbarItems,'Italic',()=>command('italic'));button(toolbarItems,'Underline',()=>command('underline'));button(toolbarItems,'Strikethrough',()=>command('strikeThrough'));
 select(toolbarItems,'Font Family',[['','Font Family'],...['Arial','Georgia','Times New Roman','Verdana','Tahoma','Trebuchet MS','Courier New'].map(value=>[value,value])],value=>{command('styleWithCSS',true);command('fontName',value);});
 select(toolbarItems,'Font Size',[['','Font Size'],...[8,10,12,14,16,18,20,24,28,32,36,48,60,72].map(value=>[String(value),value+' px'])],value=>{
  focus();const selection=frame.contentWindow.getSelection();
  if(selection.isCollapsed){
   command('insertHTML','<span data-course-font-size="true" style="font-size:'+value+'px">&#8203;</span>',()=>{const span=sourceDocument().querySelector('[data-course-font-size]');if(!span)return;span.removeAttribute('data-course-font-size');const range=sourceDocument().createRange();range.selectNodeContents(span);range.collapse(false);selection.removeAllRanges();selection.addRange(range);});return;
  }
  command('styleWithCSS',false);command('fontSize','7',()=>{const range=frame.contentWindow.getSelection().getRangeAt(0);sourceDocument().querySelectorAll('font[size="7"]').forEach(font=>{if(range.intersectsNode(font)){font.removeAttribute('size');font.style.fontSize=value+'px';}});});
 });
 const {menu:format,options:formatOptions}=toolbarMenu('Heading','Heading');
 for(const [value,text] of [['p','Paragraph'],...Array.from({length:6},(_,i)=>['h'+(i+1),'Heading '+(i+1)])]){const option=document.createElement('button');option.type='button';option.textContent=text;option.addEventListener('mousedown',event=>event.preventDefault());option.addEventListener('click',()=>{format.open=false;command('formatBlock',value);});formatOptions.append(option);}toolbarItems.append(format);
 color(toolbarItems,'Text Color','foreColor','#173755');color(toolbarItems,'Highlight','hiliteColor','#fff176');
 // Alignment, lists and links.
 for(const [title,cmd] of [['Left','justifyLeft'],['Center','justifyCenter'],['Right','justifyRight'],['Justify','justifyFull'],['Bullet List','insertUnorderedList'],['Numbered List','insertOrderedList']])button(toolbarItems,title,()=>command(cmd));
 button(toolbarItems,'Link',()=>{const current=nodeAtCursor('a');const url=prompt('Link URL (https://...). Leave blank to remove a link.',current?.getAttribute('href')||'');if(url===null)return;if(!url.trim()){command('unlink');return;}if(!/^https?:\/\//i.test(url)){alert('Enter an http:// or https:// link.');return;}focus();if(frame.contentWindow.getSelection().isCollapsed)command('insertHTML','<a href="'+escape(url)+'">'+escape(url)+'</a>');else command('createLink',url);});
 async function upload(kind,accept,insert){
  const picker=document.createElement('input');picker.type='file';picker.accept=accept;
  picker.addEventListener('change',async()=>{if(!picker.files[0])return;try{
   const data=new FormData();data.append('kind',kind);data.append('file',picker.files[0]);
   const response=await fetch(textarea.dataset.courseUpload,{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},body:data});
   const result=await response.json();if(!response.ok||!result.url)throw new Error(Object.values(result.errors||{}).flat()[0]||result.message||'Upload failed.');
   if(mode==='html')showMode('visual');insert(result);
  }catch(error){alert(error.message||'Upload failed.');}});picker.click();
 }
 function mediaMenu(title,kind,accept,insert,urlInsert){
  const {menu,options}=toolbarMenu(title,title);
  for(const [text,action] of [['Upload '+kind,()=>upload(kind,accept,insert)],['Insert from URL',()=>{const url=prompt(title+' URL (http:// or https://...)');if(url)urlInsert(url);}]]){const item=document.createElement('button');item.type='button';item.textContent=text;item.addEventListener('mousedown',event=>event.preventDefault());item.addEventListener('click',()=>{menu.open=false;action();});options.append(item);}toolbarItems.append(menu);
 }
 const httpUrl=value=>{try{const url=new URL(value,textarea.dataset.courseBase);return /^https?:$/.test(url.protocol)?url:null;}catch{return null;}};
 const insertImage=result=>command('insertHTML','<img src="'+escape(result.url)+'" alt="'+escape(result.name||'')+'">');
 mediaMenu('Image','image','image/jpeg,image/png,image/webp,image/gif',insertImage,value=>{const url=httpUrl(value);if(url)insertImage({url:url.href,name:''});else alert('Enter a valid image URL.');});
 function insertVideo(value){
  const url=httpUrl(value);if(!url){alert('Enter a valid video URL.');return;}
  let embed=null;
  if(['youtube.com','www.youtube.com','m.youtube.com','youtu.be','www.youtube-nocookie.com'].includes(url.hostname)){
   const id=url.hostname==='youtu.be'?url.pathname.slice(1):url.searchParams.get('v')||url.pathname.split('/').filter(Boolean).pop();
   if(!/^[A-Za-z0-9_-]{6,64}$/.test(id||'')){alert('Enter a valid YouTube video link.');return;}embed='https://www.youtube-nocookie.com/embed/'+id;
  }else if(['vimeo.com','www.vimeo.com','player.vimeo.com'].includes(url.hostname)){
   const id=url.pathname.split('/').filter(Boolean).pop();if(!/^\d+$/.test(id||'')){alert('Enter a valid Vimeo video link.');return;}embed='https://player.vimeo.com/video/'+id;
  }
  command('insertHTML',embed?'<iframe data-course-video="true" src="'+escape(embed)+'" title="Course video" width="640" height="360" frameborder="0" allowfullscreen></iframe><p><br></p>':'<video data-course-video="true" controls preload="metadata" src="'+escape(url.href)+'"></video><p><br></p>');
 }
 mediaMenu('Video','video','video/mp4,video/webm,video/ogg',result=>insertVideo(result.url),insertVideo);
 button(toolbarItems,'Attachment',()=>upload('attachment','.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip',result=>command('insertHTML','<a href="'+escape(result.url)+'" download="'+escape(result.name)+'">'+escape(result.name)+'</a>')));
 // Table insertion and the existing row/column tools share one menu.
 const {menu:tableMenu,toggle:tableToggle,options:tableOptions}=toolbarMenu('Table','Table');
 const dimensions=document.createElement('div');dimensions.className='rich-table-dimensions';
 function dimension(label){const field=document.createElement('label'),input=document.createElement('input');input.type='number';input.value='3';input.min='1';input.max=label==='Rows'?'50':'20';field.append(label,input);dimensions.append(field);return input;}
 const rowInput=dimension('Rows'),colInput=dimension('Columns'),tableError=document.createElement('small');tableError.className='rich-table-error';tableError.setAttribute('role','status');
 const insertTable=document.createElement('button');insertTable.type='button';insertTable.textContent='Insert table';
 function createTable(){const rowCount=Number(rowInput.value),columnCount=Number(colInput.value);if(!Number.isInteger(rowCount)||rowCount<1||rowCount>50||!Number.isInteger(columnCount)||columnCount<1||columnCount>20){tableError.textContent='Enter 1–50 rows and 1–20 columns.';return;}tableMenu.open=false;command('insertHTML','<table><tbody>'+Array.from({length:rowCount},()=>'<tr>'+Array.from({length:columnCount},()=>'<td><br></td>').join('')+'</tr>').join('')+'</tbody></table><p><br></p>');}
 insertTable.addEventListener('click',createTable);dimensions.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();createTable();}});dimensions.append(insertTable,tableError);tableOptions.append(dimensions);
 function mutateTable(change){
  const selected=nodeAtCursor('td,th');if(!selected)return;const original=selected.closest('table'),copy=original.cloneNode(true),row=selected.parentElement.rowIndex,column=selected.cellIndex;
  change(copy,row,column);const token='table-'+Date.now();copy.dataset.courseTableToken=token;
  replaceNode(original,copy.rows.length&&copy.toolbarItems.cells.length?copy.outerHTML:'<p><br></p>',()=>{const table=sourceDocument().querySelector('[data-course-table-token="'+token+'"]');if(!table)return;table.removeAttribute('data-course-table-token');const target=table.rows[Math.min(row,table.rows.length-1)]?.cells[Math.min(column,table.toolbarItems.cells.length-1)];if(target){const range=sourceDocument().createRange();range.selectNodeContents(target);range.collapse(false);const selection=frame.contentWindow.getSelection();selection.removeAllRanges();selection.addRange(range);}});
 }
 for(const [title,change] of [
  ['Add row',(table,row)=>{const added=table.rows[row].cloneNode(true);Array.from(added.cells).forEach(cell=>cell.innerHTML='<br>');table.rows[row].after(added);}],
  ['Add column',(table,row,column)=>Array.from(table.rows).forEach(item=>{const cell=sourceDocument().createElement('td');cell.innerHTML='<br>';item.insertBefore(cell,item.cells[column+1]||null);})],
  ['Delete row',(table,row)=>table.rows[row].remove()],
  ['Delete column',(table,row,column)=>Array.from(table.rows).forEach(item=>item.cells[column]?.remove())],
 ]){const item=document.createElement('button');item.type='button';item.textContent=title;item.dataset.tableAction='';item.addEventListener('mousedown',event=>event.preventDefault());item.addEventListener('click',()=>{tableMenu.open=false;mutateTable(change);});tableOptions.append(item);}
 tableToggle.addEventListener('click',()=>{const inTable=Boolean(nodeAtCursor('td,th'));tableOptions.querySelectorAll('[data-table-action]').forEach(item=>item.disabled=!inTable);tableError.textContent='';});toolbarItems.append(tableMenu);
 button(toolbarItems,'Code Block',()=>{const block=nodeAtCursor('pre');if(block){command('formatBlock','p');return;}focus();const text=frame.contentWindow.getSelection().toString();command('insertHTML','<pre><code>'+escape(text||'Code goes here')+'</code></pre><p><br></p>');});
 function insertEquation(existing=null){const latex=prompt('Equation in LaTeX, for example \\frac{a}{b} or E=mc^2',existing?.dataset.courseEquation||'E=mc^2');if(latex===null||!latex.trim())return;try{equationMarkup(latex);}catch(error){alert('Check the equation: '+error.message);return;}const html='<span contenteditable="false" style="display:inline-block" data-course-equation="'+escape(latex)+'">'+escape(latex)+'</span> ';if(existing)replaceNode(existing,html);else command('insertHTML',html);}
 button(toolbarItems,'Equation',()=>insertEquation());button(toolbarItems,'Quote',()=>command('formatBlock',nodeAtCursor('blockquote')?'p':'blockquote'));
 button(toolbarItems,'Clear Formatting',()=>{command('removeFormat');command('unlink');});button(toolbarItems,'Undo',()=>command('undo'));button(toolbarItems,'Redo',()=>command('redo'));
}
