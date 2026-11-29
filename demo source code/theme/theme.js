(function () {
    const header = document.querySelector('.theme-nexus-header');

    if (!header) {
        return;
    }

    const toggle = header.querySelector('.theme-nexus-mobile-toggle');
    const nav = header.querySelector('.theme-nexus-nav');

    if (toggle && nav) {
        const setSubmenuState = function (item, expanded) {
            const button = item.querySelector('.theme-nexus-submenu-toggle');
            const link = item.querySelector(':scope > a');

            item.classList.toggle('theme-nexus-menu__item--open', expanded);

            if (button) {
                button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }

            if (link) {
                link.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            }
        };

        const closeSubmenus = function () {
            nav.querySelectorAll('.theme-nexus-menu__item--open').forEach(function (item) {
                setSubmenuState(item, false);
            });
        };

        const closeMobileMenu = function () {
            toggle.setAttribute('aria-expanded', 'false');
            nav.classList.remove('theme-nexus-nav--open');
            document.body.classList.remove('theme-nexus-mobile-menu-open');
            closeSubmenus();
        };

        toggle.addEventListener('click', function () {
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            nav.classList.toggle('theme-nexus-nav--open', !expanded);
            document.body.classList.toggle('theme-nexus-mobile-menu-open', !expanded);
        });

        nav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function (event) {
                const href = link.getAttribute('href') || '';
                const isLogoutLink = link.dataset.themeNexusLogout === 'true' ||
                    href.indexOf('action=logout') !== -1 ||
                    href.indexOf('app_nexus_by_sohan_logout') !== -1 ||
                    link.textContent.trim().toLowerCase() === 'logout';
                const item = link.closest('.theme-nexus-menu__item--has-children, .menu-item-has-children');
                const isTopLevelParent = item && link.parentElement === item;

                if (isLogoutLink && !window.confirm('Are you sure you want to log out?')) {
                    event.preventDefault();
                    return;
                }

                if (!isLogoutLink && isTopLevelParent && window.matchMedia('(max-width: 880px)').matches) {
                    event.preventDefault();
                    const expanded = item.classList.contains('theme-nexus-menu__item--open');
                    setSubmenuState(item, !expanded);

                    if (expanded) {
                        link.blur();
                    }

                    return;
                }

                closeMobileMenu();
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMobileMenu();
            }
        });

        window.addEventListener('resize', function () {
            if (window.matchMedia('(min-width: 881px)').matches) {
                closeMobileMenu();
            }
        });
    }

    header.querySelectorAll('.theme-nexus-submenu-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            const expanded = button.getAttribute('aria-expanded') === 'true';
            const item = button.closest('.theme-nexus-menu__item--has-children, .menu-item-has-children');

            if (item) {
                item.classList.toggle('theme-nexus-menu__item--open', !expanded);
                const link = item.querySelector(':scope > a');

                if (link) {
                    link.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                }
            }

            button.setAttribute('aria-expanded', expanded ? 'false' : 'true');

            if (expanded) {
                button.blur();
            }
        });
    });
})();
