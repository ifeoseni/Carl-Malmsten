(function () {
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('site-nav');
    var work = nav && nav.querySelector('.work');
    if (!toggle || !nav) return;

    function set(open) {
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        nav.classList.toggle('open', open);
        if (!open && work) work.open = false;
    }

    toggle.addEventListener('click', function () {
        set(toggle.getAttribute('aria-expanded') !== 'true');
    });
    nav.addEventListener('click', function (e) {
        if (e.target.closest('a')) set(false);
    });
    document.addEventListener('click', function (e) {
        if (work && work.open && !work.contains(e.target)) work.open = false;
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (work && work.open) {
            work.open = false;
            work.querySelector('summary').focus();
        } else if (nav.classList.contains('open')) {
            set(false);
            toggle.focus();
        }
    });
    document.querySelector('.site-header').addEventListener('focusout', function (e) {
        if (e.relatedTarget && !this.contains(e.relatedTarget)) set(false);
    });
})();

(function () {
    document.addEventListener('click', function (e) {
        var play = e.target.closest('[data-youtube]');
        if (play) {
            e.preventDefault();
            var frame = document.createElement('iframe');
            frame.src = 'https://www.youtube-nocookie.com/embed/' + play.getAttribute('data-youtube') + '?autoplay=1&rel=0';
            frame.title = play.getAttribute('data-title');
            frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            frame.allowFullscreen = true;
            frame.referrerPolicy = 'strict-origin-when-cross-origin';
            play.replaceWith(frame);
            frame.focus();
        }

        var copy = e.target.closest('[data-copy]');
        if (copy && navigator.clipboard) {
            navigator.clipboard.writeText(copy.getAttribute('data-copy')).then(function () {
                document.getElementById('share-status').textContent = 'Link copied.';
            });
        }
    });
})();

/* Booking: choosing a session, month or day swaps that part of the page in place. Without this
   script, or if the request fails, the same links load the page normally. */
(function () {
    var flow = document.getElementById('booking-flow');
    if (!flow || !window.fetch || !window.DOMParser) return;
    var latest = 0;

    flow.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-step]');
        if (!link || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
        e.preventDefault();

        var mine = ++latest;
        var label = link.getAttribute('aria-label') || link.textContent.trim();
        var typed = {};
        flow.querySelectorAll('input:not([type=hidden]), select, textarea').forEach(function (el) {
            if (el.name === 'start') return;
            if (el.type === 'radio' || el.type === 'checkbox') typed[el.name + '=' + el.value] = el.checked;
            else typed[el.name] = el.value;
        });
        flow.setAttribute('aria-busy', 'true');

        fetch(link.href, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) throw new Error(response.status);
                return response.text();
            })
            .then(function (html) {
                if (mine !== latest) return;
                var next = new DOMParser().parseFromString(html, 'text/html').getElementById('booking-flow');
                if (!next) throw new Error('missing');
                flow.innerHTML = next.innerHTML;
                flow.querySelectorAll('input:not([type=hidden]), select, textarea').forEach(function (el) {
                    var key = el.type === 'radio' || el.type === 'checkbox' ? el.name + '=' + el.value : el.name;
                    if (!(key in typed)) return;
                    if (el.type === 'radio' || el.type === 'checkbox') el.checked = typed[key];
                    else el.value = typed[key];
                });
                flow.removeAttribute('aria-busy');
                var again = Array.prototype.find.call(flow.querySelectorAll('a[data-step]'), function (a) {
                    return (a.getAttribute('aria-label') || a.textContent.trim()) === label;
                });
                if (again) again.focus({ preventScroll: true });
            })
            .catch(function () { window.location.href = link.href; });
    });
})();

/* Booking forms: one press is enough. A second would try to take the same time again. */
(function () {
    document.addEventListener('submit', function (e) {
        var form = e.target, button = e.submitter;
        if (!button || !form.closest('.booking')) return;
        if (form.getAttribute('data-sent')) { e.preventDefault(); return; }
        form.setAttribute('data-sent', '1');
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Please wait…';
    });
    // Coming back with the browser's Back button must not leave the button stuck.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted && document.querySelector('.booking [data-sent]')) window.location.reload();
    });
})();
