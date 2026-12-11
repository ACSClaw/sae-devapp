const menuBtn = document.getElementById('userMenuBtn');
const dropdown = document.getElementById('userDropdown');

if (menuBtn && dropdown) {
    const closeMenu = () => {
        dropdown.hidden = true;
        menuBtn.setAttribute('aria-expanded', 'false');
    };

    // Ouvrir / fermer au clic sur l'icône personnage
    menuBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = !dropdown.hidden;
        dropdown.hidden = isOpen;
        menuBtn.setAttribute('aria-expanded', String(!isOpen));
    });

    // Fermer si l'utilisateur clique ailleurs sur la page
    document.addEventListener('click', (e) => {
        if (!dropdown.contains(e.target) && !menuBtn.contains(e.target)) {
            closeMenu();
        }
    });

    // Fermer avec la touche Échap
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeMenu();
        }
    });
}