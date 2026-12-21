import { renderCourseFeatures } from './course-content-features';

if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>renderCourseFeatures(document));
else renderCourseFeatures(document);
