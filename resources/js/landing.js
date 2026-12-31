import gsap from 'gsap';
import { Draggable } from 'gsap/Draggable';
import { InertiaPlugin } from 'gsap/InertiaPlugin';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger, Draggable, InertiaPlugin);
ScrollTrigger.config({ ignoreMobileResize: true });

const root = document.documentElement;
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

intro();

const media = gsap.matchMedia();
media.add(
    {
        desktop: '(min-width: 1024px)',
        mobile: '(max-width: 1023px)',
        motion: '(prefers-reduced-motion: no-preference)',
        reduce: '(prefers-reduced-motion: reduce)',
    },
    ({ conditions: { desktop, motion } }) => {
        const undrag = carousel(motion);

        if (motion) {
            reveals(desktop);
            footerParallax(desktop);
        }

        return () => {
            undrag();
        };
    },
);

servicesCarousel();
filters();
dialog();
theme();
document.fonts.ready.then(() => ScrollTrigger.refresh());

function intro() {
    if (!root.classList.contains('intro-on')) {
        return;
    }

    const skip = document.getElementById('intro-skip');
    const timeline = gsap.timeline({ onComplete: finish });

    // La animación CSS de respaldo ya no hace falta.
    document.getElementById('intro').style.animation = 'none';

    timeline
        .from('.intro-word', { yPercent: 110, duration: 0.6, ease: 'power4.out', stagger: 0.12 })
        .to('#intro', { yPercent: -100, duration: 0.6, ease: 'expo.inOut' }, '+=0.4')
        .from('[data-hero]', { y: 32, opacity: 0, duration: 0.6, ease: 'power3.out', stagger: 0.08 }, '-=0.3');

    function finish() {
        root.classList.remove('intro-on');
        sessionStorage.setItem('tb-intro', '1');
        document.removeEventListener('keydown', onKey);
    }

    function skipIntro() {
        timeline.progress(1);
    }

    function onKey(event) {
        if (event.key === 'Escape') {
            skipIntro();
        }
    }

    skip.addEventListener('click', skipIntro);
    document.addEventListener('keydown', onKey);
    skip.focus({ preventScroll: true });
}

function reveals(desktop) {
    // Solo opacity (no visibility) para que el teclado pueda llegar a lo que aún no aparece.
    gsap.set('[data-reveal]', { opacity: 0, y: desktop ? 48 : 24 });

    ScrollTrigger.batch('[data-reveal]', {
        start: 'top 90%',
        once: true,
        onEnter: (batch) => gsap.to(batch, { opacity: 1, y: 0, duration: 0.6, ease: 'power3.out', stagger: 0.08, overwrite: true }),
    });
}

function footerParallax(desktop) {
    gsap.fromTo(
        '.footer-mark',
        { yPercent: desktop ? 80 : 48 },
        {
            yPercent: 0,
            ease: 'none',
            scrollTrigger: { trigger: '.footer', start: 'top bottom', end: 'bottom bottom', scrub: true },
        },
    );
}

function carousel(motion) {
    const view = document.querySelector('.carousel-view');
    const track = view.querySelector('.carousel-track');
    const buttons = document.querySelectorAll('[data-slide]');
    const minX = () => {
        const style = getComputedStyle(view);

        return Math.min(0, view.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight) - track.offsetWidth);
    };

    const [draggable] = Draggable.create(track, {
        type: 'x',
        inertia: motion,
        edgeResistance: 0.85,
        bounds: { minX: minX(), maxX: 0 },
    });

    function applyBounds() {
        draggable.applyBounds({ minX: minX(), maxX: 0 });
    }

    function slide(event) {
        const step = (track.children[1].offsetLeft - track.children[0].offsetLeft) * Number(event.currentTarget.dataset.slide);

        gsap.to(track, {
            x: gsap.utils.clamp(minX(), 0, gsap.getProperty(track, 'x') - step),
            duration: motion ? 0.5 : 0,
            ease: 'power3.out',
            overwrite: true,
            onUpdate: () => draggable.update(),
        });
    }

    buttons.forEach((button) => button.addEventListener('click', slide));
    window.addEventListener('resize', applyBounds);

    return () => {
        buttons.forEach((button) => button.removeEventListener('click', slide));
        window.removeEventListener('resize', applyBounds);
        draggable.kill();
        gsap.set(track, { clearProps: 'transform' });
    };
}

// Scroll nativo (se puede deslizar con el dedo); avanza solo mientras está a la vista.
function servicesCarousel() {
    const view = document.querySelector('.gallery-view');
    const panels = view.querySelectorAll('.panel');
    const toggle = document.getElementById('services-toggle');
    let playing = true;
    let visible = false;
    let held = false;
    let timer;

    function move(direction) {
        const max = view.scrollWidth - view.clientWidth;
        let left = view.scrollLeft + (panels[1].offsetLeft - panels[0].offsetLeft) * direction;

        if (direction > 0 && view.scrollLeft >= max - 8) {
            left = 0;
        } else if (direction < 0 && view.scrollLeft <= 8) {
            left = max;
        }

        // Con movimiento reducido cambia de panel sin deslizarse.
        view.scrollTo({ left, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    }

    function restart() {
        clearInterval(timer);
        timer = setInterval(() => {
            if (playing && visible && !held && !document.hidden) {
                move(1);
            }
        }, 4000);
    }

    document.querySelectorAll('[data-service]').forEach((button) =>
        button.addEventListener('click', () => {
            move(Number(button.dataset.service));
            restart();
        }),
    );

    toggle.addEventListener('click', () => {
        playing = !playing;
        toggle.textContent = playing ? 'Pausar' : 'Reproducir';
        restart();
    });

    // Se detiene mientras la persona lo arrastra o lo recorre con el teclado.
    view.addEventListener('pointerdown', () => (held = true));
    ['pointerup', 'pointercancel'].forEach((type) => window.addEventListener(type, () => (held = false)));
    view.addEventListener('focusin', () => (held = true));
    view.addEventListener('focusout', () => (held = false));

    new IntersectionObserver(([entry]) => (visible = entry.isIntersecting), { threshold: 0.4 }).observe(view);
    restart();
}

function filters() {
    const chips = document.querySelectorAll('[data-filter]');
    const items = gsap.utils.toArray('[data-cat]');

    chips.forEach((chip) =>
        chip.addEventListener('click', () => {
            const filter = chip.dataset.filter;

            chips.forEach((other) => other.setAttribute('aria-pressed', String(other === chip)));
            items.forEach((item) => {
                item.hidden = filter !== 'todos' && item.dataset.cat !== filter;
            });

            const visible = items.filter((item) => !item.hidden);

            gsap.killTweensOf(visible);
            gsap.fromTo(
                visible,
                { opacity: 0, y: 16 },
                { opacity: 1, y: 0, duration: reducedMotion.matches ? 0 : 0.35, stagger: reducedMotion.matches ? 0 : 0.04 },
            );
            ScrollTrigger.refresh();
        }),
    );
}

function dialog() {
    const modal = document.getElementById('work-dialog');

    document.querySelectorAll('.work').forEach((work) =>
        work.addEventListener('click', () => {
            modal.querySelector('.dialog-title').textContent = work.dataset.title;
            modal.querySelector('.dialog-category').textContent = work.dataset.category;
            modal.querySelector('.dialog-text').textContent = work.dataset.text;

            const photo = work.querySelector('.photo').cloneNode(true);
            gsap.set(photo, { clearProps: 'transform' });
            modal.querySelector('.dialog-media').replaceChildren(photo);
            modal.showModal();

            if (!reducedMotion.matches) {
                gsap.fromTo(modal, { opacity: 0, y: 24 }, { opacity: 1, y: 0, duration: 0.3, ease: 'power3.out' });
            }
        }),
    );

    // Un clic sobre el fondo llega con el propio <dialog> como destino.
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            modal.close();
        }
    });
}

// Misma clave que Flux, para que la landing y el panel compartan la preferencia.
function theme() {
    const button = document.getElementById('theme-toggle');
    const label = () => button.setAttribute('aria-label', root.classList.contains('light') ? 'Activar tema oscuro' : 'Activar tema claro');

    button.addEventListener('click', () => {
        const light = root.classList.toggle('light');
        label();

        try {
            localStorage.setItem('flux.appearance', light ? 'light' : 'dark');
        } catch {}
    });
    label();
}
