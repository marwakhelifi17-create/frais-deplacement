/**
 * assets/js/landing.js : comportements de la Landing Page
 * (header, menu mobile, scrollspy, apparition au scroll, modale de connexion).
 * Le formulaire de connexion est un vrai formulaire POST vers auth/login.php.
 */
(function () {
    'use strict';

    var doc = document;
    var body = doc.body;
    var header = doc.getElementById('site-header');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Header : effet discret au scroll ---------- */
    function onScroll() {
        header.classList.toggle('is-scrolled', window.scrollY > 8);
    }
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    /* ---------- Menu mobile ---------- */
    var toggle = doc.getElementById('nav-toggle');
    function setMenu(open) {
        header.classList.toggle('nav-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    }
    toggle.addEventListener('click', function () {
        setMenu(!header.classList.contains('nav-open'));
    });
    doc.querySelectorAll('.main-nav a, .main-nav button').forEach(function (el) {
        el.addEventListener('click', function () { setMenu(false); });
    });
    window.addEventListener('resize', function () {
        if (window.innerWidth > 860) { setMenu(false); }
    });

    /* ---------- Scrollspy : lien actif selon la section visible ---------- */
    var links = Array.prototype.slice.call(doc.querySelectorAll('.nav-link[href^="#"]'));
    var sections = links.map(function (l) { return doc.querySelector(l.getAttribute('href')); }).filter(Boolean);
    if ('IntersectionObserver' in window && sections.length) {
        var spy = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) { return; }
                links.forEach(function (l) {
                    l.classList.toggle('is-active', l.getAttribute('href') === '#' + entry.target.id);
                });
            });
        }, { rootMargin: '-45% 0px -50% 0px' });
        sections.forEach(function (s) { spy.observe(s); });
    }

    /* ---------- Apparition progressive des éléments ---------- */
    var reveals = doc.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !reduceMotion) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        reveals.forEach(function (el) { io.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('is-visible'); });
    }

    /* ---------- Messages flash : fermeture ---------- */
    doc.querySelectorAll('.toast').forEach(function (toast) {
        function close() {
            toast.classList.add('is-leaving');
            setTimeout(function () { toast.remove(); }, 300);
        }
        toast.querySelector('button').addEventListener('click', close);
        setTimeout(close, 7000);
    });

    /* ---------- Modale de connexion ---------- */
    var modal = doc.getElementById('login-modal');
    var dialog = modal.querySelector('.modal-dialog');
    var form = doc.getElementById('login-form');
    var emailInput = doc.getElementById('login-email');
    var pwInput = doc.getElementById('login-password');
    var lastFocus = null;

    function focusables() {
        return dialog.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]), [tabindex]:not([tabindex="-1"])');
    }

    function openModal() {
        if (modal.classList.contains('is-open')) { return; }
        lastFocus = doc.activeElement;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        body.classList.add('no-scroll');
        setTimeout(function () {
            (emailInput.value ? pwInput : emailInput).focus();
        }, reduceMotion ? 0 : 120);
    }

    function closeModal() {
        if (!modal.classList.contains('is-open')) { return; }
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        body.classList.remove('no-scroll');
        if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
    }

    doc.querySelectorAll('[data-open-login]').forEach(function (el) {
        el.addEventListener('click', function (e) { e.preventDefault(); openModal(); });
    });
    doc.querySelectorAll('[data-close-login]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });
    // Clic à l'extérieur de la fenêtre (sur le fond assombri)
    modal.addEventListener('mousedown', function (e) {
        if (!dialog.contains(e.target)) { closeModal(); }
    });
    doc.addEventListener('keydown', function (e) {
        if (!modal.classList.contains('is-open')) { return; }
        if (e.key === 'Escape') { closeModal(); return; }
        if (e.key === 'Tab') {   // le focus reste dans la modale
            var f = focusables();
            if (!f.length) { return; }
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    // Affichage / masquage du mot de passe
    var pwToggle = doc.getElementById('toggle-pw');
    pwToggle.addEventListener('click', function () {
        var show = pwInput.type === 'password';
        pwInput.type = show ? 'text' : 'password';
        pwToggle.classList.toggle('is-shown', show);
        pwToggle.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        pwToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        pwInput.focus();
    });

    // Validation de confort côté navigateur (la vraie validation reste en PHP)
    function setInvalid(input, invalid) {
        input.closest('.field').classList.toggle('invalid', invalid);
        input.classList.toggle('has-error', invalid);
        input.setAttribute('aria-invalid', invalid ? 'true' : 'false');
    }
    [emailInput, pwInput].forEach(function (input) {
        input.addEventListener('input', function () { setInvalid(input, false); });
    });
    form.addEventListener('submit', function (e) {
        var ok = true;
        if (!emailInput.value.trim() || !emailInput.checkValidity()) { setInvalid(emailInput, true); ok = false; }
        if (!pwInput.value) { setInvalid(pwInput, true); ok = false; }
        if (!ok) {
            e.preventDefault();
            (emailInput.classList.contains('has-error') ? emailInput : pwInput).focus();
            return;
        }
        // Soumission normale (POST vers auth/login.php, sans rechargement manuel)
        var btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.querySelector('span').textContent = 'Connexion…';
    });

    // Ouverture automatique : erreur de connexion, ?connexion=1, ou lien #connexion
    if (modal.hasAttribute('data-autoopen') || /#connexion$/.test(location.hash)) {
        openModal();
    }
    if (/[?&]connexion=1/.test(location.search) && window.history.replaceState) {
        // Nettoie l'URL pour éviter une réouverture au rechargement
        window.history.replaceState(null, '', location.pathname + location.hash.replace('#connexion', ''));
    }
})();
