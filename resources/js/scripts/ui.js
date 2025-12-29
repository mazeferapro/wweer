import AOS from 'aos';
import NProgress from 'nprogress';
import './sweetalert2';

globalThis.bootstrap = require('bootstrap');

AOS.init();
globalThis.AOS = AOS;

NProgress.configure({
    showSpinner: false,
    speed: 600,
});

function updateBodyHeight () {
    let elements = document.getElementsByClassName('navbar-primary');
    if (elements.length < 1) return;
    let navHeight = elements[0].offsetHeight;

    document.body.style.marginTop = navHeight + 'px';
    document.body.style.minHeight =
        Math.max(
            document.documentElement.clientHeight,
            window.innerHeight || 0
        ) -
        navHeight +
        'px';
}

updateBodyHeight();
window.addEventListener('load', () => updateBodyHeight());
window.addEventListener('resize', () => updateBodyHeight());
