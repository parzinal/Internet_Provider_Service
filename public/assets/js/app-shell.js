(() => {
    const body = document.body;
    const toggleButton = document.querySelector('[data-sidebar-toggle]');
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const userMenu = document.querySelector('[data-user-menu]');
    const userMenuToggle = document.querySelector('[data-user-menu-toggle]');
    const userMenuDropdown = document.querySelector('[data-user-menu-dropdown]');
    const legacyHeaderUser = document.querySelector('.header-user');
    const legacyUserPill = legacyHeaderUser?.querySelector('.user-pill');
    const legacyLogoutForm = legacyHeaderUser?.querySelector('.logout-form');

    let legacyMenuToggle = null;
    let legacyMenuDropdown = null;

    if (!toggleButton || !overlay) {
        return;
    }

    const closeSidebar = () => {
        body.classList.remove('sidebar-open');
        toggleButton.setAttribute('aria-expanded', 'false');
    };

    const closeUserMenu = () => {
        if (!(userMenuToggle instanceof HTMLElement) || !(userMenuDropdown instanceof HTMLElement)) {
            return;
        }

        userMenuDropdown.hidden = true;
        userMenuToggle.setAttribute('aria-expanded', 'false');
    };

    const openUserMenu = () => {
        if (!(userMenuToggle instanceof HTMLElement) || !(userMenuDropdown instanceof HTMLElement)) {
            return;
        }

        userMenuDropdown.hidden = false;
        userMenuToggle.setAttribute('aria-expanded', 'true');
    };

    const openSidebar = () => {
        body.classList.add('sidebar-open');
        toggleButton.setAttribute('aria-expanded', 'true');
    };

    const closeLegacyUserMenu = () => {
        if (!(legacyMenuToggle instanceof HTMLElement) || !(legacyMenuDropdown instanceof HTMLElement)) {
            return;
        }

        legacyMenuDropdown.hidden = true;
        legacyMenuToggle.setAttribute('aria-expanded', 'false');
    };

    const openLegacyUserMenu = () => {
        if (!(legacyMenuToggle instanceof HTMLElement) || !(legacyMenuDropdown instanceof HTMLElement)) {
            return;
        }

        legacyMenuDropdown.hidden = false;
        legacyMenuToggle.setAttribute('aria-expanded', 'true');
    };

    const createLegacyUserMenu = () => {
        if (
            userMenu instanceof HTMLElement
            || !(legacyHeaderUser instanceof HTMLElement)
            || !(legacyUserPill instanceof HTMLElement)
            || !(legacyLogoutForm instanceof HTMLFormElement)
        ) {
            return;
        }

        const infoSpans = legacyUserPill.querySelectorAll('span');
        const userName = infoSpans[0]?.textContent?.trim() || 'User';
        const roleLabel = legacyUserPill.querySelector('.role-pill')?.textContent?.trim() || '';
        const roleLower = roleLabel.toLowerCase();
        const initials = userName
            .split(/\s+/)
            .filter((part) => part !== '')
            .slice(0, 2)
            .map((part) => part[0].toUpperCase())
            .join('') || 'U';

        legacyHeaderUser.classList.add('legacy-user-menu');
        legacyUserPill.innerHTML = `<span class="user-avatar-initials">${initials}</span>`;
        legacyUserPill.setAttribute('role', 'button');
        legacyUserPill.setAttribute('tabindex', '0');
        legacyUserPill.setAttribute('aria-haspopup', 'true');
        legacyUserPill.setAttribute('aria-expanded', 'false');

        const dropdown = document.createElement('div');
        dropdown.className = 'user-dropdown legacy-user-dropdown';
        dropdown.hidden = true;

        const head = document.createElement('div');
        head.className = 'user-dropdown-head';

        const nameNode = document.createElement('strong');
        nameNode.textContent = userName;
        head.appendChild(nameNode);

        const roleNode = document.createElement('span');
        roleNode.textContent = roleLabel;
        head.appendChild(roleNode);
        dropdown.appendChild(head);

        if (roleLower === 'admin') {
            const settingsLink = document.createElement('a');
            settingsLink.className = 'user-dropdown-link';
            settingsLink.href = '/settings';
            settingsLink.textContent = 'Settings';
            dropdown.appendChild(settingsLink);
        } else {
            const settingsDisabled = document.createElement('span');
            settingsDisabled.className = 'user-dropdown-link is-disabled';
            settingsDisabled.setAttribute('aria-disabled', 'true');
            settingsDisabled.textContent = 'Settings';
            dropdown.appendChild(settingsDisabled);
        }

        legacyLogoutForm.classList.add('user-dropdown-form');
        const logoutButton = legacyLogoutForm.querySelector('button');
        if (logoutButton instanceof HTMLButtonElement) {
            logoutButton.classList.remove('btn-ghost');
            logoutButton.classList.add('user-dropdown-link', 'user-dropdown-logout');
            logoutButton.type = 'submit';
            logoutButton.textContent = 'Logout';
        }

        dropdown.appendChild(legacyLogoutForm);
        legacyHeaderUser.appendChild(dropdown);

        legacyMenuToggle = legacyUserPill;
        legacyMenuDropdown = dropdown;

        legacyMenuToggle.addEventListener('click', () => {
            if (legacyMenuDropdown.hidden) {
                openLegacyUserMenu();
                return;
            }

            closeLegacyUserMenu();
        });

        legacyMenuToggle.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();

                if (legacyMenuDropdown.hidden) {
                    openLegacyUserMenu();
                    return;
                }

                closeLegacyUserMenu();
            }
        });
    };

    createLegacyUserMenu();

    toggleButton.addEventListener('click', () => {
        if (body.classList.contains('sidebar-open')) {
            closeSidebar();
            return;
        }

        openSidebar();
    });

    overlay.addEventListener('click', closeSidebar);

    if (
        userMenu instanceof HTMLElement
        && userMenuToggle instanceof HTMLElement
        && userMenuDropdown instanceof HTMLElement
    ) {
        userMenuToggle.addEventListener('click', () => {
            if (userMenuDropdown.hidden) {
                openUserMenu();
                return;
            }

            closeUserMenu();
        });
    }

    document.querySelectorAll('.sidebar-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 1024px)').matches) {
                closeSidebar();
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && body.classList.contains('sidebar-open')) {
            closeSidebar();
        }

        if (event.key === 'Escape') {
            closeUserMenu();
            closeLegacyUserMenu();
        }
    });

    document.addEventListener('click', (event) => {
        if (!(userMenu instanceof HTMLElement)) {
            if (legacyHeaderUser instanceof HTMLElement && legacyHeaderUser.contains(event.target)) {
                return;
            }

            closeLegacyUserMenu();
            return;
        }

        if (userMenu.contains(event.target)) {
            return;
        }

        closeUserMenu();

        if (legacyHeaderUser instanceof HTMLElement && legacyHeaderUser.contains(event.target)) {
            return;
        }

        closeLegacyUserMenu();
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1024) {
            closeSidebar();
        }

        if (window.innerWidth <= 760) {
            closeUserMenu();
            closeLegacyUserMenu();
        }
    });
})();
