(() => {
    const messageType = 'ncsa-course-height';
    if (document.currentScript.hasAttribute('data-course-frame')) {
        let queued = false, lastHeight = 0, width = innerWidth;
        const report = () => {
            queued = false;
            if (!document.body) return;
            const height = Math.max(document.body.scrollHeight, document.body.offsetHeight, document.documentElement.offsetHeight, 1);
            if (height === lastHeight) return;
            lastHeight = height;
            parent.postMessage({type: messageType, height}, '*');
        };
        const schedule = () => { if (!queued) { queued = true; requestAnimationFrame(report); } };
        new MutationObserver(schedule).observe(document.documentElement, {subtree:true,childList:true,characterData:true,attributes:true});
        document.addEventListener('load',schedule,true);
        document.addEventListener('toggle',schedule,true);
        addEventListener('load',schedule);
        addEventListener('resize',()=>{if(innerWidth!==width){width=innerWidth;schedule();}});
        addEventListener('message',event=>{if(event.source===parent&&event.data?.type===messageType)schedule();});
        document.fonts?.ready.then(schedule);
        schedule();
        return;
    }
    const frames=Array.from(document.querySelectorAll('[data-course-html-frame]'));
    addEventListener('message',event=>{
        const frame=frames.find(item=>item.contentWindow===event.source);
        if(!frame||event.data?.type!==messageType||!Number.isFinite(event.data.height)||event.data.height<1||event.data.height>100000)return;
        frame.style.height=Math.ceil(event.data.height)+'px';
    });
    frames.forEach(frame=>{
        const measure=()=>frame.contentWindow?.postMessage({type:messageType},'*');
        frame.addEventListener('load',measure);measure();
    });
})();
