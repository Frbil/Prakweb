(function () {
    const config = window.FLIPPLAY_CONFIG || {};
    const apiBaseUrl = typeof config.API_BASE_URL === 'string'
        ? config.API_BASE_URL.replace(/\/+$/, '')
        : '';
    const page = document.body.dataset.page;

    function showStatus(element, message, tone) {
        if (!element) return;
        element.textContent = message || '';
        element.classList.toggle('is-error', tone === 'error');
        element.classList.toggle('is-success', tone === 'success');
    }

    function clearFieldErrors(form) {
        form.querySelectorAll('[data-error-for]').forEach((element) => {
            element.textContent = '';
        });
        Array.from(form.elements).forEach((element) => {
            if (element.name) element.removeAttribute('aria-invalid');
        });
    }

    function showFieldErrors(form, errors) {
        Object.entries(errors || {}).forEach(([field, messages]) => {
            const input = Array.from(form.elements).find((element) => element.name === field);
            const errorElement = form.querySelector(`[data-error-for="${field}"]`);
            if (input) input.setAttribute('aria-invalid', 'true');
            if (errorElement) errorElement.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        });
    }

    function handleExpiredSession() {
        localStorage.removeItem('token');
        localStorage.removeItem('userRole');
        localStorage.removeItem('userName');
        window.location.assign('./login.html?reason=session-expired');
    }

    async function apiFetch(endpoint, options) {
        if (!apiBaseUrl) throw new Error('URL API belum dikonfigurasi di frontend/config.js.');

        const requestOptions = options || {};
        const { noAuth, allowUnauthorized, ...fetchOptions } = requestOptions;
        const headers = new Headers(requestOptions.headers || {});
        headers.set('Accept', 'application/json');

        if (requestOptions.body && !(requestOptions.body instanceof FormData)) {
            headers.set('Content-Type', 'application/json');
        }

        const token = noAuth ? null : localStorage.getItem('token');
        if (token) headers.set('Authorization', `Bearer ${token}`);

        let body = requestOptions.body;
        if (body && !(body instanceof FormData) && typeof body !== 'string') {
            body = JSON.stringify(body);
        }

        let response;
        try {
            response = await fetch(`${apiBaseUrl}${endpoint}`, {
                ...fetchOptions,
                headers,
                body,
            });
        } catch (error) {
            if (error instanceof TypeError) {
                throw new Error('Tidak dapat menghubungi API. Pastikan backend berjalan dan CORS mengizinkan alamat frontend ini.');
            }
            throw error;
        }

        let result = null;
        if (response.status !== 204) {
            const responseText = await response.text();
            if (responseText) {
                try {
                    result = JSON.parse(responseText);
                } catch (_error) {
                    result = { message: responseText };
                }
            }
        }

        if (!response.ok) {
            const error = new Error(result && result.message ? result.message : `Permintaan gagal (HTTP ${response.status}).`);
            error.status = response.status;
            error.body = result;

            if (response.status === 401 && token && !allowUnauthorized) {
                handleExpiredSession();
            }
            throw error;
        }

        return result;
    }

    function safeHttpUrl(value) {
        if (!value) return null;
        try {
            const url = new URL(value, window.location.href);
            return url.protocol === 'http:' || url.protocol === 'https:' ? url.href : null;
        } catch (_error) {
            return null;
        }
    }

    function setSession(result) {
        if (!result || !result.access_token || !result.user || !result.user.role) {
            throw new Error('Respons autentikasi API tidak berisi access_token dan user yang valid.');
        }
        localStorage.setItem('token', result.access_token);
        localStorage.setItem('userRole', result.user.role);
        localStorage.setItem('userName', result.user.name || result.user.email || 'Pengguna');
    }

    function updateNavigation() {
        const token = localStorage.getItem('token');
        const role = localStorage.getItem('userRole');
        const guestLinks = document.getElementById('guest-links');
        const signedIn = document.getElementById('signed-in');
        const creatorLink = document.getElementById('creator-link');
        const userChip = document.getElementById('user-chip');
        const logoutButton = document.getElementById('logout-button');

        if (guestLinks) guestLinks.classList.toggle('hidden', Boolean(token));
        if (signedIn) signedIn.classList.toggle('hidden', !token);
        if (creatorLink) creatorLink.classList.toggle('hidden', role !== 'creator');
        if (userChip) userChip.textContent = localStorage.getItem('userName') || role || '';

        if (logoutButton) {
            logoutButton.addEventListener('click', async () => {
                logoutButton.disabled = true;
                logoutButton.textContent = 'Keluar...';
                let logoutMessage = 'logged-out';
                try {
                    await apiFetch('/auth/logout', { method: 'POST', allowUnauthorized: true });
                } catch (_error) {
                    logoutMessage = 'logout-incomplete';
                } finally {
                    localStorage.removeItem('token');
                    localStorage.removeItem('userRole');
                    localStorage.removeItem('userName');
                    window.location.assign(`./login.html?reason=${logoutMessage}`);
                }
            });
        }
    }

    function mediaCard(media) {
        const article = document.createElement('article');
        article.className = 'media-card';
        const thumbnailUrl = safeHttpUrl(media.thumbnail_url);

        if (thumbnailUrl) {
            const image = document.createElement('img');
            image.className = 'media-cover';
            image.src = thumbnailUrl;
            image.alt = `Sampul ${media.title || 'konten FlipPlay'}`;
            image.loading = 'lazy';
            image.addEventListener('error', () => {
                const placeholder = document.createElement('div');
                placeholder.className = 'cover-placeholder';
                placeholder.textContent = 'F';
                image.replaceWith(placeholder);
            }, { once: true });
            article.appendChild(image);
        } else {
            const placeholder = document.createElement('div');
            placeholder.className = 'cover-placeholder';
            placeholder.textContent = 'F';
            article.appendChild(placeholder);
        }

        const copy = document.createElement('div');
        copy.className = 'media-copy';
        const title = document.createElement('h3');
        title.textContent = media.title || 'Tanpa judul';
        const description = document.createElement('p');
        description.textContent = media.description || 'Temukan cerita ini di FlipPlay.';
        const meta = document.createElement('div');
        meta.className = 'media-meta';
        const creator = document.createElement('span');
        creator.className = 'media-creator';
        creator.textContent = media.creator && media.creator.name ? media.creator.name : 'Kreator FlipPlay';
        const date = document.createElement('span');
        date.textContent = media.created_at ? new Date(media.created_at).toLocaleDateString('id-ID') : '';
        meta.append(creator, date);
        const info = document.createElement('p');
        info.textContent = [media.type, media.genre, media.year, media.is_available ? 'Tersedia' : 'Tidak tersedia']
            .filter(Boolean).join(' · ');
        copy.append(title, info, description, meta);

        if (localStorage.getItem('token') && media.is_available) {
            const save = document.createElement('button');
            save.className = 'button button-quiet button-small';
            save.type = 'button';
            save.textContent = 'Simpan ke koleksi';
            save.addEventListener('click', () => changeCollection(media.id, 'POST'));
            copy.appendChild(save);
        }
        article.appendChild(copy);
        return article;
    }

    async function collectionPath() {
        const result = await apiFetch('/auth/me');
        const user = result.user || result.data || result;
        return `/users/${user.id}/collection`;
    }

    async function loadCollection() {
        const section = document.getElementById('collection-section');
        if (!section || !localStorage.getItem('token')) return;
        section.classList.remove('hidden');
        const list = document.getElementById('collection-list');
        try {
            const result = await apiFetch(await collectionPath());
            list.replaceChildren(...result.data.map((media) => {
                const item = document.createElement('li');
                const remove = document.createElement('button');
                remove.className = 'delete-button';
                remove.type = 'button';
                remove.textContent = 'Hapus';
                remove.addEventListener('click', () => changeCollection(media.id, 'DELETE'));
                item.append(`${media.title} `, remove);
                return item;
            }));
        } catch (error) {
            showStatus(document.getElementById('collection-status'), error.message, 'error');
        }
    }

    async function changeCollection(mediaId, method) {
        const status = document.getElementById('collection-status');
        try {
            await apiFetch(`${await collectionPath()}/${mediaId}`, { method });
            showStatus(status, 'Koleksi diperbarui.', 'success');
            await loadCollection();
        } catch (error) {
            showStatus(status, error.message, 'error');
        }
    }

    function setupFilters() {
        const form = document.getElementById('filter-form');
        if (!form) return;
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            loadMedia(1);
        });
    }

    async function loadMedia(pageNumber) {
        const list = document.getElementById('media-list');
        const status = document.getElementById('media-status');
        const pagination = document.getElementById('pagination');
        if (!list || !status) return;

        showStatus(status, 'Memuat konten FlipPlay...');
        list.replaceChildren();
        if (pagination) {
            pagination.replaceChildren();
            pagination.classList.add('hidden');
        }

        try {
            const filters = document.getElementById('filter-form');
            const query = new URLSearchParams(filters ? new FormData(filters) : undefined);
            query.set('page', pageNumber);
            const result = await apiFetch(`/media?${query}`);
            const items = result && Array.isArray(result.data) ? result.data : [];
            if (items.length) {
                list.append(...items.map(mediaCard));
                showStatus(status, '');
            } else {
                showStatus(status, 'Belum ada konten. Kunjungi lagi nanti untuk menemukan cerita baru.');
            }
            renderPagination(result && result.meta, pagination);
        } catch (error) {
            showStatus(status, error.message || 'Konten gagal dimuat.', 'error');
        }
    }

    function renderPagination(meta, container) {
        if (!meta || !container || meta.last_page <= 1) return;
        container.classList.remove('hidden');

        if (meta.current_page > 1) {
            const previous = document.createElement('button');
            previous.className = 'button button-quiet';
            previous.type = 'button';
            previous.textContent = '← Sebelumnya';
            previous.addEventListener('click', () => loadMedia(meta.current_page - 1));
            container.appendChild(previous);
        }

        const current = document.createElement('span');
        current.className = 'user-chip';
        current.textContent = `Halaman ${meta.current_page} dari ${meta.last_page}`;
        container.appendChild(current);

        if (meta.current_page < meta.last_page) {
            const next = document.createElement('button');
            next.className = 'button button-quiet';
            next.type = 'button';
            next.textContent = 'Berikutnya →';
            next.addEventListener('click', () => loadMedia(meta.current_page + 1));
            container.appendChild(next);
        }
    }

    function showAuthNotice() {
        const notice = document.getElementById('auth-notice');
        if (!notice) return;
        const reason = new URLSearchParams(window.location.search).get('reason');
        const messages = {
            'session-expired': 'Sesi berakhir atau token tidak valid. Silakan masuk kembali.',
            'login-required': 'Silakan masuk terlebih dahulu untuk melanjutkan.',
            'access-denied': 'Creator Studio hanya tersedia untuk akun creator. Masuk dengan akun creator.',
            'logged-out': 'Kamu telah keluar dari FlipPlay.',
            'logout-incomplete': 'Token lokal sudah dihapus, tetapi server tidak dapat dikonfirmasi. Silakan masuk kembali.',
        };
        if (messages[reason]) showStatus(notice, messages[reason], reason === 'logout-incomplete' ? 'error' : '');
    }

    function setupAuthForm() {
        const form = document.getElementById('auth-form');
        if (!form) return;
        form.addEventListener('input', () => clearFieldErrors(form));
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const notice = document.getElementById('auth-notice');
            const isRegister = page === 'register';
            const payload = {
                email: form.elements.email.value.trim(),
                password: form.elements.password.value,
            };
            if (isRegister) {
                payload.name = form.elements.name.value.trim();
                payload.password_confirmation = form.elements.password_confirmation.value;
            }

            clearFieldErrors(form);
            showStatus(notice, isRegister ? 'Membuat akun...' : 'Memeriksa akun...');
            button.disabled = true;
            button.textContent = isRegister ? 'Membuat akun...' : 'Memproses...';

            try {
                const result = await apiFetch(`/auth/${isRegister ? 'register' : 'login'}`, {
                    method: 'POST',
                    body: payload,
                    noAuth: true,
                    allowUnauthorized: true,
                });
                setSession(result);
                window.location.assign('./index.html');
            } catch (error) {
                if (error.status === 422 && error.body && error.body.errors) {
                    showFieldErrors(form, error.body.errors);
                    showStatus(notice, 'Periksa kembali data yang ditandai pada formulir.', 'error');
                } else if (error.status === 401) {
                    showStatus(notice, 'Email atau kata sandi tidak sesuai.', 'error');
                } else if (error.status === 403) {
                    showStatus(notice, 'Akses ditolak oleh server.', 'error');
                } else {
                    showStatus(notice, error.message || 'Autentikasi gagal. Coba lagi.', 'error');
                }
            } finally {
                button.disabled = false;
                button.textContent = isRegister ? 'Buat akun →' : 'Masuk →';
            }
        });
    }

    function requireCreatorAccess() {
        if (page !== 'creator') return true;
        if (!localStorage.getItem('token')) {
            window.location.replace('./login.html?reason=login-required');
            return false;
        }
        if (localStorage.getItem('userRole') !== 'creator') {
            window.location.replace('./login.html?reason=access-denied');
            return false;
        }
        return true;
    }

    function creatorCard(media) {
        const article = document.createElement('article');
        article.className = 'creator-card';
        const thumbnailUrl = safeHttpUrl(media.thumbnail_url);
        if (thumbnailUrl) {
            const image = document.createElement('img');
            image.className = 'creator-cover';
            image.src = thumbnailUrl;
            image.alt = `Sampul ${media.title || 'konten FlipPlay'}`;
            image.loading = 'lazy';
            article.appendChild(image);
        } else {
            const placeholder = document.createElement('div');
            placeholder.className = 'creator-cover-placeholder';
            placeholder.textContent = 'F';
            article.appendChild(placeholder);
        }

        const copy = document.createElement('div');
        copy.className = 'creator-card-copy';
        const title = document.createElement('h3');
        title.textContent = media.title || 'Tanpa judul';
        const description = document.createElement('p');
        description.textContent = media.description || 'Belum ada deskripsi.';
        copy.append(title, description);
        if (thumbnailUrl) {
            const imageLink = document.createElement('a');
            imageLink.href = thumbnailUrl;
            imageLink.target = '_blank';
            imageLink.rel = 'noopener noreferrer';
            imageLink.textContent = 'Lihat file dari API ↗';
            copy.appendChild(imageLink);
        }

        const remove = document.createElement('button');
        remove.className = 'delete-button';
        remove.type = 'button';
        remove.textContent = 'Hapus';
        remove.addEventListener('click', async () => {
            if (!window.confirm(`Hapus konten "${media.title}"? Tindakan ini tidak dapat dibatalkan.`)) return;
            remove.disabled = true;
            remove.textContent = 'Menghapus...';
            showStatus(document.getElementById('creator-status'), 'Menghapus konten...');
            try {
                await apiFetch(`/creator/media/${media.id}`, { method: 'DELETE' });
                await loadCreatorMedia();
            } catch (error) {
                showStatus(document.getElementById('creator-status'), error.message || 'Konten gagal dihapus.', 'error');
            } finally {
                remove.disabled = false;
                remove.textContent = 'Hapus';
            }
        });

        article.append(copy, remove);
        return article;
    }

    async function loadCreatorMedia() {
        const status = document.getElementById('creator-status');
        const list = document.getElementById('creator-list');
        showStatus(status, 'Memuat konten milikmu...');
        list.replaceChildren();

        try {
            const result = await apiFetch('/creator/media');
            const items = result && Array.isArray(result.data) ? result.data : [];
            if (items.length) {
                list.append(...items.map(creatorCard));
                showStatus(status, '');
            } else {
                showStatus(status, 'Belum ada konten. Unggah karya pertamamu di formulir sebelah.');
            }
        } catch (error) {
            const message = error.status === 403
                ? 'Akun ini tidak memiliki akses Creator Studio.'
                : error.message || 'Konten gagal dimuat.';
            showStatus(status, message, 'error');
        }
    }

    function setupCreatorForm() {
        const form = document.getElementById('media-form');
        if (!form) return;
        form.addEventListener('input', () => clearFieldErrors(form));
        form.addEventListener('change', () => clearFieldErrors(form));
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const status = document.getElementById('create-status');
            const formData = new FormData(form);

            clearFieldErrors(form);
            showStatus(status, 'Mengunggah konten...');
            button.disabled = true;
            button.textContent = 'Mengunggah...';
            try {
                await apiFetch('/creator/media', { method: 'POST', body: formData });
                form.reset();
                showStatus(status, 'Konten berhasil dipublikasikan.', 'success');
                await loadCreatorMedia();
            } catch (error) {
                if (error.status === 422 && error.body && error.body.errors) {
                    showFieldErrors(form, error.body.errors);
                    showStatus(status, 'Unggahan belum berhasil. Periksa error pada setiap field.', 'error');
                } else if (error.status === 403) {
                    showStatus(status, 'Akses ditolak. Hanya akun creator yang dapat mengunggah konten.', 'error');
                } else {
                    showStatus(status, error.message || 'Konten gagal diunggah.', 'error');
                }
            } finally {
                button.disabled = false;
                button.textContent = 'Publikasikan konten →';
            }
        });
    }

    updateNavigation();
    if (page === 'home') {
        setupFilters();
        loadMedia(1);
        loadCollection();
    }
    if (page === 'login' || page === 'register') {
        showAuthNotice();
        setupAuthForm();
    }
    if (page === 'creator' && requireCreatorAccess()) {
        setupCreatorForm();
        loadCreatorMedia();
    }
}());
