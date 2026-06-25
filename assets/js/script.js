document.addEventListener('DOMContentLoaded', () => {
    // Mobile Menu Toggle (Simulation)
    console.log('Petrova Script Initialized');

    // Smooth Scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });

    // Simple interaction for pet cards
    const petCards = document.querySelectorAll('.pet-card');
    petCards.forEach(card => {
        card.addEventListener('mouseenter', () => {
            // Potential hover logic
        });
    });

    // Favorite buttons (persist in localStorage)
    const favKey = 'petrova_favorites';
    const getFavs = () => {
        try {
            const raw = localStorage.getItem(favKey);
            const arr = raw ? JSON.parse(raw) : [];
            return Array.isArray(arr) ? arr : [];
        } catch (e) {
            return [];
        }
    };
    const setFavs = (arr) => localStorage.setItem(favKey, JSON.stringify(arr));
    const favBtns = document.querySelectorAll('.fav-btn[data-fav-id]');
    const favorites = new Set(getFavs().map(String));
    const favoriteConfig = window.petrovaFavorites || {};

    favBtns.forEach((btn) => {
        const id = String(btn.dataset.favId || '');
        if (!id) return;
        const icon = btn.querySelector('i');

        const paint = () => {
            const isFav = favorites.has(id);
            btn.classList.toggle('active', isFav);
            if (icon) {
                icon.classList.toggle('fas', isFav);
                icon.classList.toggle('far', !isFav);
            }
            btn.setAttribute('aria-pressed', isFav ? 'true' : 'false');
        };

        paint();
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (favorites.has(id)) favorites.delete(id);
            else favorites.add(id);
            setFavs(Array.from(favorites));
            paint();
            if (favoriteConfig.loggedIn && favoriteConfig.endpoint) {
                const body = new URLSearchParams({
                    csrf_token: favoriteConfig.csrf || '',
                    listing_id: id,
                    favorite: favorites.has(id) ? '1' : '0'
                });
                fetch(favoriteConfig.endpoint, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body }).catch(() => {});
            }
        });
    });

    if (favoriteConfig.loggedIn && favoriteConfig.endpoint && favBtns.length > 0) {
        fetch(favoriteConfig.endpoint)
            .then((response) => response.ok ? response.json() : null)
            .then((payload) => {
                if (!payload || !Array.isArray(payload.ids)) return;
                favorites.clear();
                payload.ids.map(String).forEach((id) => favorites.add(id));
                setFavs(Array.from(favorites));
                favBtns.forEach((btn) => {
                    const icon = btn.querySelector('i');
                    const isFav = favorites.has(String(btn.dataset.favId || ''));
                    btn.classList.toggle('active', isFav);
                    if (icon) { icon.classList.toggle('fas', isFav); icon.classList.toggle('far', !isFav); }
                });
            })
            .catch(() => {});
    }

    const filterInputs = Array.from(document.querySelectorAll('.filter-input[data-filter]'));
    const feedCards = Array.from(document.querySelectorAll('.pet-card-link'));
    const applyFilters = () => {
        const active = {};
        filterInputs.filter((input) => input.checked).forEach((input) => {
            const key = input.dataset.filter;
            active[key] = active[key] || [];
            active[key].push(input.value);
        });
        feedCards.forEach((card) => {
            const visible = Object.keys(active).every((key) => active[key].includes(card.dataset[key] || ''));
            card.style.display = visible ? 'block' : 'none';
        });
    };
    filterInputs.forEach((input) => input.addEventListener('change', applyFilters));
});
