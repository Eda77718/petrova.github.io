<footer style="background: var(--dark); color: white; padding: 4rem 5%; margin-top: 4rem;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 3rem;">
            <div>
                <a href="<?php echo htmlspecialchars(petrova_url('index.php'), ENT_QUOTES, 'UTF-8'); ?>">
                    <img src="<?php echo htmlspecialchars(petrova_asset('img/logo.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="Petrova Logo" style="height: 60px; width: auto; margin-bottom: 1.5rem; background: transparent;">
                </a>
                <p style="opacity: 0.7; line-height: 1.8;"><?php echo htmlspecialchars(petrova_setting('footer_description'), ENT_QUOTES, 'UTF-8'); ?></p>
                <div style="margin-top: 1.5rem; display: flex; gap: 1rem;">
                    <?php if (petrova_setting('facebook_url') !== ''): ?><a href="<?php echo htmlspecialchars(petrova_setting('facebook_url'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; font-size: 1.2rem;"><i class="fab fa-facebook"></i></a><?php endif; ?>
                    <?php if (petrova_setting('instagram_url') !== ''): ?><a href="<?php echo htmlspecialchars(petrova_setting('instagram_url'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; font-size: 1.2rem;"><i class="fab fa-instagram"></i></a><?php endif; ?>
                    <?php if (petrova_setting('twitter_url') !== ''): ?><a href="<?php echo htmlspecialchars(petrova_setting('twitter_url'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; font-size: 1.2rem;"><i class="fab fa-twitter"></i></a><?php endif; ?>
                </div>
            </div>
            <div>
                <h4 style="margin-bottom: 1.5rem; font-weight: 700;">Hızlı Menü</h4>
                <ul style="list-style: none; opacity: 0.7; display: flex; flex-direction: column; gap: 0.8rem;">
                    <li><a href="<?php echo htmlspecialchars(petrova_url('index.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">Anasayfa</a></li>
                    <li><a href="<?php echo htmlspecialchars(petrova_url('pages/add-listing.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">İlan Ver</a></li>
                    <li><a href="<?php echo htmlspecialchars(petrova_url('pages/veterinarians.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">Veterinerler</a></li>
                    <li><a href="<?php echo htmlspecialchars(petrova_url('breeds.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">Irk Ansiklopedisi</a></li>
                </ul>
            </div>
            <div>
                <h4 style="margin-bottom: 1.5rem; font-weight: 700;">Bilgilendirme</h4>
                <ul style="list-style: none; opacity: 0.7; display: flex; flex-direction: column; gap: 0.8rem;">
                    <li><a href="<?php echo htmlspecialchars(petrova_url('pages/about.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">Hakkımızda</a></li>
                    <li><a href="<?php echo htmlspecialchars(petrova_url('pages/contact.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">İletişim</a></li>
                    <li><a href="<?php echo htmlspecialchars(petrova_url('pages/faq.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">Sık Sorulan Sorular</a></li>
                    <li><a href="<?php echo htmlspecialchars(petrova_url('pages/adoption-guide.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">Güvenli Sahiplendirme</a></li>
                </ul>
            </div>
            <div>
                <h4 style="margin-bottom: 1.5rem; font-weight: 700;">Yasal</h4>
                <ul style="list-style: none; opacity: 0.7; display: flex; flex-direction: column; gap: 0.8rem;">
                    <li><a href="<?php echo htmlspecialchars(petrova_url('pages/privacy.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">KVKK ve Gizlilik</a></li>
                    <li><a href="<?php echo htmlspecialchars(petrova_url('pages/terms.php'), ENT_QUOTES, 'UTF-8'); ?>" style="color: white; text-decoration: none;">Kullanım Şartları</a></li>
                    <?php if (petrova_setting('contact_email') !== ''): ?><li><?php echo htmlspecialchars(petrova_setting('contact_email'), ENT_QUOTES, 'UTF-8'); ?></li><?php endif; ?>
                    <?php if (petrova_setting('phone') !== ''): ?><li><?php echo htmlspecialchars(petrova_setting('phone'), ENT_QUOTES, 'UTF-8'); ?></li><?php endif; ?>
                    <?php if (petrova_setting('address') !== ''): ?><li><?php echo htmlspecialchars(petrova_setting('address'), ENT_QUOTES, 'UTF-8'); ?></li><?php endif; ?>
                </ul>
            </div>
        </div>
        <div style="text-align: center; margin-top: 4rem; padding-top: 2rem; border-top: 1px solid rgba(255,255,255,0.1); opacity: 0.5;">
            &copy; <?php echo date('Y'); ?> <?php echo $site_name; ?>. Tüm hakları saklıdır.
        </div>
    </footer>
    <script src="<?php echo htmlspecialchars(petrova_asset('js/script.js'), ENT_QUOTES, 'UTF-8'); ?>"></script>
    <script>
        function toggleMenu() {
            document.querySelector('nav').classList.toggle('active');
        }

        // Filtering Logic
        const filterInputs = document.querySelectorAll('.filter-input');
        const petCards = document.querySelectorAll('.pet-card-link');
        const citySearchInput = document.getElementById('citySearchInput');
        const cityItems = document.querySelectorAll('.city-item');
        const heroSearchInput = document.querySelector('.search-bar input[type="text"]');
        const heroCategorySelect = document.querySelector('.search-bar select');
        const heroSearchButton = document.querySelector('.search-bar button');
        const searchFeedback = document.getElementById('search-feedback');
        const popularTagLinks = document.querySelectorAll('.popular-tags a');
        const sortSelect = document.getElementById('sortSelect');

        const categoryMap = {
            "Köpek": "dog",
            "Kedi": "cat",
            "Kuş": "bird",
            "Kemirgen": "rodent",
            "Sürüngen": "reptile",
            "Kümes Hayvanları": "poultry"
        };

        // City Search
        if(citySearchInput) {
            citySearchInput.addEventListener('input', (e) => {
                const term = e.target.value.toLocaleLowerCase('tr');
                cityItems.forEach(item => {
                    const cityName = item.textContent.trim().toLocaleLowerCase('tr');
                    item.style.display = cityName.includes(term) ? 'flex' : 'none';
                });
            });
        }

        function filterPets() {
            const activeFilters = {
                type: [],
                tag: [],
                location: [],
                gender: [],
                age: ""
            };

            const searchTerm = heroSearchInput ? heroSearchInput.value.trim().toLocaleLowerCase('tr') : "";
            const selectedCategoryLabel = heroCategorySelect ? heroCategorySelect.value : "Tüm Kategoriler";
            const selectedCategory = categoryMap[selectedCategoryLabel] || "";

            // Checkboxes
            document.querySelectorAll('.filter-input:checked').forEach(input => {
                activeFilters[input.dataset.filter].push(input.value);
            });

            // Age Radios
            const selectedAge = document.querySelector('input[name="age"]:checked');
            if(selectedAge) {
                // Extract text like "Yavru", "Genç", "Yetişkin"
                activeFilters.age = selectedAge.parentElement.textContent.split('(')[0].trim();
            }

            let visibleCount = 0;
            petCards.forEach(card => {
                const cardType = card.dataset.type;
                const cardTag = card.dataset.tag;
                const cardLoc = card.dataset.location;
                const cardAge = card.dataset.age;
                const cardGender = card.dataset.gender;
                const cardText = (card.textContent || "").toLocaleLowerCase('tr');

                const matchType = activeFilters.type.length === 0 || activeFilters.type.includes(cardType);
                const matchTag = activeFilters.tag.length === 0 || activeFilters.tag.includes(cardTag);
                const matchLoc = activeFilters.location.length === 0 || activeFilters.location.includes(cardLoc);
                const matchGender = activeFilters.gender.length === 0 || activeFilters.gender.includes(cardGender);
                const matchAge = activeFilters.age === "" || cardAge === activeFilters.age;
                const matchSearch = searchTerm === "" || cardText.includes(searchTerm);
                const matchCategory = selectedCategory === "" || cardType === selectedCategory;

                if (matchType && matchTag && matchLoc && matchGender && matchAge && matchSearch && matchCategory) {
                    card.style.display = 'block';
                    visibleCount += 1;
                } else {
                    card.style.display = 'none';
                }
            });

            if (searchFeedback) {
                const parts = [];
                if (searchTerm !== "") parts.push('Arama: "' + searchTerm + '"');
                if (selectedCategory !== "") parts.push('Kategori: ' + selectedCategoryLabel);
                const hasHeroFilter = parts.length > 0;

                if (hasHeroFilter) {
                    searchFeedback.style.display = 'block';
                    searchFeedback.innerHTML = '<i class="fas fa-filter" style="color:#2ecc71; margin-right: 6px;"></i>' + parts.join(' | ') + ' - <strong>' + visibleCount + '</strong> sonuc bulundu.';
                } else {
                    searchFeedback.style.display = 'none';
                    searchFeedback.innerHTML = '';
                }
            }

            applySort();
        }

        function applySort() {
            if (!sortSelect) return;
            const feed = document.getElementById('pet-feed');
            if (!feed) return;
            const cards = Array.from(feed.querySelectorAll('.pet-card-link'));
            cards.forEach((c, i) => {
                if (!c.dataset.order) c.dataset.order = String(i);
            });
            const mode = sortSelect.value;
            if (mode === 'location') {
                cards.sort((a, b) => {
                    const la = (a.dataset.location || '').toLocaleLowerCase('tr');
                    const lb = (b.dataset.location || '').toLocaleLowerCase('tr');
                    return la.localeCompare(lb, 'tr');
                });
            } else {
                cards.sort((a, b) => (parseInt(a.dataset.order || '0', 10) - parseInt(b.dataset.order || '0', 10)));
            }
            cards.forEach(c => feed.appendChild(c));
        }

        // Event listeners for all inputs
        document.querySelectorAll('.filter-input, input[name="age"]').forEach(input => {
            input.addEventListener('change', filterPets);
        });

        if (heroSearchButton) {
            heroSearchButton.addEventListener('click', (e) => {
                e.preventDefault();
                filterPets();
                const feedEl = document.querySelector('.feed');
                if (feedEl) {
                    feedEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        }

        if (heroSearchInput) {
            heroSearchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    filterPets();
                    const feedEl = document.querySelector('.feed');
                    if (feedEl) {
                        feedEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            });
        }

        if (heroCategorySelect) {
            heroCategorySelect.addEventListener('change', filterPets);
        }
        if (sortSelect) {
            sortSelect.addEventListener('change', applySort);
        }

        if (popularTagLinks.length > 0) {
            popularTagLinks.forEach((tagLink) => {
                tagLink.addEventListener('click', (e) => {
                    e.preventDefault();
                    const term = (tagLink.textContent || '').trim();
                    if (heroSearchInput) {
                        heroSearchInput.value = term;
                    }

                    // Simple category hinting from popular tag text.
                    if (heroCategorySelect) {
                        const lower = term.toLocaleLowerCase('tr');
                        if (lower.includes('kedi') || lower.includes('british')) {
                            heroCategorySelect.value = 'Kedi';
                        } else if (lower.includes('kuş')) {
                            heroCategorySelect.value = 'Kuş';
                        } else if (lower.includes('golden') || lower.includes('köpek') || lower.includes('yavru')) {
                            heroCategorySelect.value = 'Köpek';
                        } else {
                            heroCategorySelect.value = 'Tüm Kategoriler';
                        }
                    }

                    filterPets();
                    const feedEl = document.querySelector('.feed');
                    if (feedEl) {
                        feedEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });
        }

        applySort();
    </script>
</body>
</html>
