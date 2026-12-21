document.addEventListener('DOMContentLoaded',function(){
    var header=document.querySelector('.site-header'),toggle=document.querySelector('.mobile-toggle'),nav=document.querySelector('.main-nav');
    var menus=Array.from(document.querySelectorAll('.nav-dropdown'));
    var hoverOpened=new WeakSet();
    var desktop=window.matchMedia('(min-width: 1001px)');
    if(header)header.classList.add('nav-enhanced');
    function setMenu(menu,open){
        menu.classList.toggle('open',open);
        if(!open)hoverOpened.delete(menu);
        var button=menu.querySelector('[data-menu-toggle]');
        if(button)button.setAttribute('aria-expanded',String(open));
    }
    function closeMenus(except){menus.forEach(function(menu){if(menu!==except)setMenu(menu,false);});}
    function closeNavigation(){
        closeMenus();
        if(nav)nav.classList.remove('mobile-open');
        if(toggle){toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label','Open navigation');}
    }
    if(toggle&&nav)toggle.addEventListener('click',function(){
        var open=!nav.classList.contains('mobile-open');
        if(!open)closeMenus();
        nav.classList.toggle('mobile-open',open);
        toggle.setAttribute('aria-expanded',String(open));
        toggle.setAttribute('aria-label',open?'Close navigation':'Open navigation');
    });
    menus.forEach(function(menu){
        var button=menu.querySelector('[data-menu-toggle]');
        if(!button)return;
        button.addEventListener('click',function(event){var open=(event.detail>0&&hoverOpened.has(menu))||!menu.classList.contains('open');hoverOpened.delete(menu);closeMenus(menu);setMenu(menu,open);});
        button.addEventListener('keydown',function(event){
            if(event.key!=='ArrowDown'&&event.key!=='ArrowUp')return;
            event.preventDefault();closeMenus(menu);setMenu(menu,true);
            var links=menu.querySelectorAll('.dropdown-panel a');
            if(links.length)links[event.key==='ArrowUp'?links.length-1:0].focus();
        });
        menu.addEventListener('pointerenter',function(event){if(desktop.matches&&event.pointerType==='mouse'){var wasOpen=menu.classList.contains('open');closeMenus(menu);setMenu(menu,true);if(!wasOpen)hoverOpened.add(menu);}});
        menu.addEventListener('pointerleave',function(event){if(desktop.matches&&event.pointerType==='mouse'&&!menu.contains(document.activeElement))setMenu(menu,false);});
        menu.addEventListener('focusout',function(event){if(!menu.contains(event.relatedTarget))setMenu(menu,false);});
    });
    document.addEventListener('click',function(event){if(header&&!header.contains(event.target))closeNavigation();});
    document.addEventListener('keydown',function(event){
        if(event.key!=='Escape')return;
        var openMenu=menus.find(function(menu){return menu.classList.contains('open')&&menu.contains(document.activeElement);});
        if(openMenu){setMenu(openMenu,false);openMenu.querySelector('[data-menu-toggle]').focus();}
        else{var mobileOpen=nav&&nav.classList.contains('mobile-open');closeNavigation();if(mobileOpen&&toggle)toggle.focus();}
    });
    if(nav)nav.addEventListener('click',function(event){if(event.target.closest('a'))closeNavigation();});
    desktop.addEventListener('change',closeNavigation);
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    document.querySelectorAll('[data-home-carousel]').forEach(carousel => {
        const controls = carousel.querySelector('[data-hero-controls]');
        if (!controls) return;
        const track = carousel.querySelector('[data-hero-track]');
        const position = controls.querySelector('[data-hero-position]');
        const count = track.children.length;
        const currentSlide = () => Math.round(track.scrollLeft / track.clientWidth);

        function moveSlide(step) {
            const next = (currentSlide() + step + count) % count;
            track.scrollTo({left: next * track.clientWidth, behavior: reducedMotion.matches ? 'auto' : 'smooth'});
        }

        controls.querySelector('[data-hero-previous]').addEventListener('click', () => moveSlide(-1));
        controls.querySelector('[data-hero-next]').addEventListener('click', () => moveSlide(1));
        track.addEventListener('scroll', () => {
            const label = (currentSlide() + 1) + ' / ' + count;
            if (position.textContent !== label) position.textContent = label;
        }, {passive: true});
        track.setAttribute('data-enhanced', '');
        controls.hidden = false;

        if (track.id === 'home-hero-track') {
            window.setInterval(() => {
                if (reducedMotion.matches || document.hidden || carousel.matches(':hover, :focus-within, :active')) return;
                moveSlide(1);
            }, 4000);
        }
    });

    document.querySelectorAll('[data-home-strip]').forEach(strip => {
        const track = strip.querySelector('[data-strip-track]');
        const controls = strip.querySelector('[data-scroll-controls]');
        const cards = Array.from(track.children);
        let copies = [];

        function updateStrip() {
            const visibleCount = Number(window.getComputedStyle(track).getPropertyValue('--visible'));
            const copyCount = cards.length > visibleCount ? visibleCount : 0;
            if (controls) controls.hidden = !copyCount;
            if (copies.length === copyCount) return;

            copies.forEach(copy => copy.remove());
            // Repeat the first visible group so the last step can wrap without a backwards slide.
            copies = cards.slice(0, copyCount).map(card => {
                const copy = card.cloneNode(true);
                if (copy.hasAttribute('href')) copy.tabIndex = -1;
                copy.setAttribute('aria-hidden', 'true');
                track.append(copy);
                return copy;
            });
        }

        function moveStrip(step) {
            const loopStart = copies[0].offsetLeft;
            if (step > 0 && track.scrollLeft >= loopStart - 1) track.scrollLeft = 0;
            if (step < 0 && track.scrollLeft <= 1) track.scrollLeft = loopStart;
            const slides = step > 0 ? cards.concat(copies[0]) : cards.slice().reverse();
            const next = slides.find(card => (card.offsetLeft - track.scrollLeft) * step > 1);
            if (next) track.scrollTo({left: next.offsetLeft, behavior: reducedMotion.matches ? 'auto' : 'smooth'});
        }

        controls?.querySelectorAll('[data-scroll-step]').forEach(button => {
            button.addEventListener('click', () => moveStrip(Number(button.dataset.scrollStep)));
        });
        window.addEventListener('resize', updateStrip);
        updateStrip();

        window.setInterval(() => {
            if (!copies.length || reducedMotion.matches || document.hidden || strip.matches(':hover, :focus-within, :active')) return;
            moveStrip(1);
        }, 3000);
    });

    const notices = document.querySelector('[data-home-notices]');
    const noticeList = notices?.querySelector('[data-notice-list]');
    if (noticeList && noticeList.children.length > 1) {
        const controls = notices.querySelector('[data-scroll-controls]');
        const headlines = Array.from(noticeList.children);
        const updateNoticeControls = () => {
            controls.hidden = noticeList.scrollHeight <= noticeList.clientHeight;
        };

        function moveNotice(step) {
            const end = noticeList.scrollHeight - noticeList.clientHeight;
            if (step > 0 && noticeList.scrollTop >= end - 1) {
                noticeList.scrollTop = 0;
                return;
            }
            if (step < 0 && noticeList.scrollTop <= 1) {
                noticeList.scrollTop = end;
                return;
            }
            const items = step > 0 ? headlines : headlines.slice().reverse();
            const next = items.find(headline => (headline.offsetTop - noticeList.scrollTop) * step > 1);
            noticeList.scrollTo({top: next?.offsetTop ?? end, behavior: reducedMotion.matches ? 'auto' : 'smooth'});
        }

        controls.querySelectorAll('[data-scroll-step]').forEach(button => {
            button.addEventListener('click', () => moveNotice(Number(button.dataset.scrollStep)));
        });
        window.addEventListener('resize', updateNoticeControls);
        updateNoticeControls();

        window.setInterval(() => {
            if (controls.hidden || reducedMotion.matches || document.hidden || notices.matches(':hover, :focus-within, :active')) return;
            moveNotice(1);
        }, 3500);
    }
    document.querySelectorAll('.faq-item').forEach(function(details){details.addEventListener('toggle',function(){if(details.open){var parent=details.parentElement;parent.querySelectorAll('.faq-item').forEach(function(other){if(other!==details)other.open=false;});}});});
});
