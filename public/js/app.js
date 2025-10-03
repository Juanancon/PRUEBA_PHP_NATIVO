// Application state
let currentUser = JSON.parse(localStorage.getItem('currentUser') || 'null');
let currentViewMode = localStorage.getItem('viewMode') || 'grid';
let currentBooks = [];
let searchTimeout;
let currentPage = 1;
let totalPages = 1;
let isSearching = false;
let currentSortBy = 'created_at';
let currentSortOrder = 'DESC';
let currentPaginationData = null;
let currentPerPage = parseInt(localStorage.getItem('perPage') || '12');

document.addEventListener('DOMContentLoaded', () => {
    const authToken = booksAPI.getToken();

    if (authToken) {
        showApp();
        loadBooks();
        setViewMode(currentViewMode);

        // Set initial perPage value in dropdown
        const perPageSelect = document.getElementById('perPageSelect');
        if (perPageSelect) {
            perPageSelect.value = currentPerPage;
        }
    } else {
        showLogin();
    }

    const searchInput = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearSearchBtn');

    searchInput.addEventListener('input', (e) => {
        if (e.target.value.length > 0) {
            clearBtn.classList.remove('hidden');
        } else {
            clearBtn.classList.add('hidden');
        }

        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            if (e.target.value.trim()) {
                searchBooks(e.target.value.trim());
            } else {
                loadBooks();
            }
        }, 500);
    });
});

async function handleLogin(e) {
    e.preventDefault();
    const username = document.getElementById('loginUsername').value;
    const password = document.getElementById('loginPassword').value;

    try {
        const data = await booksAPI.login(username, password);

        if (data.success) {
            booksAPI.setToken(data.data.token);
            currentUser = data.data.user;
            localStorage.setItem('currentUser', JSON.stringify(currentUser));
            showNotification(i18n.t('login.welcome'), 'success');
            showApp();
            loadBooks();
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    } catch (error) {
        showNotification(i18n.t('msg.error.connection'), 'error');
    }
}

function logout() {
    booksAPI.setToken(null);
    currentUser = null;
    localStorage.removeItem('currentUser');
    showLogin();
    showNotification(i18n.t('msg.logout'), 'info');
}

function showLogin() {
    document.getElementById('loginSection').classList.remove('hidden');
    document.getElementById('appSection').classList.add('hidden');
    document.getElementById('userMenu').classList.add('hidden');
}

function showApp() {
    document.getElementById('loginSection').classList.add('hidden');
    document.getElementById('appSection').classList.remove('hidden');
    document.getElementById('userMenu').classList.remove('hidden');
    const username = currentUser?.username || '';
    document.getElementById('usernameDisplay').textContent = username;
    document.getElementById('usernameDropdown').textContent = username;
}

function toggleUserDropdown() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('hidden');
}

document.addEventListener('click', (e) => {
    const userMenu = document.getElementById('userMenu');
    const userDropdown = document.getElementById('userDropdown');

    if (userMenu && !userMenu.contains(e.target) && userDropdown && !userDropdown.classList.contains('hidden')) {
        userDropdown.classList.add('hidden');
    }
});

async function loadBooks(page = 1) {
    showLoading();
    isSearching = false;
    currentPage = page;
    try {
        const data = await booksAPI.getBooks(page, currentPerPage, currentSortBy, currentSortOrder);

        if (data.success) {
            if (data.pagination) {
                totalPages = data.pagination.total_pages;
                updatePagination(data.pagination);
            }
            displayBooks(data.data);
        }
    } catch (error) {
        showNotification(i18n.t('msg.error.load'), 'error');
    }
    hideLoading();
}

function changeSortOrder(value) {
    // Split by the LAST underscore to handle fields like "publication_year"
    const lastUnderscoreIndex = value.lastIndexOf('_');
    const sortBy = value.substring(0, lastUnderscoreIndex);
    const sortOrder = value.substring(lastUnderscoreIndex + 1);

    currentSortBy = sortBy;
    currentSortOrder = sortOrder;
    currentPage = 1;
    loadBooks(1);
}

function changePerPage(perPage) {
    currentPerPage = parseInt(perPage);
    localStorage.setItem('perPage', currentPerPage);
    currentPage = 1;
    loadBooks(1);
}

async function searchBooks(query) {
    showLoading();
    isSearching = true;
    currentPage = 1;
    try {
        const data = await booksAPI.searchBooks(query);

        if (data.success) {
            displayBooks(data.data);
            // Hide pagination when searching
            document.getElementById('pagination').classList.add('hidden');
        }
    } catch (error) {
        showNotification('Error en la búsqueda', 'error');
    }
    hideLoading();
}

function clearSearch() {
    const searchInput = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearSearchBtn');

    searchInput.value = '';
    clearBtn.classList.add('hidden');
    loadBooks();
    searchInput.focus();
}

function displayBooks(books) {
    const container = document.getElementById('booksContainer');
    const emptyState = document.getElementById('emptyState');

    currentBooks = books;

    if (books.length === 0) {
        container.innerHTML = '';
        emptyState.classList.remove('hidden');
        return;
    }

    emptyState.classList.add('hidden');

    if (currentViewMode === 'grid') {
        displayBooksGrid(books);
    } else {
        displayBooksList(books);
    }

    // Update button texts after rendering
    setTimeout(() => updateBookCards(), 100);
}

function decodeHtml(text) {
    if (!text) return '';
    const textarea = document.createElement('textarea');
    textarea.innerHTML = text;
    return textarea.value;
}

function escapeHtml(text) {
    if (!text) return '';
    text = decodeHtml(text);
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function truncateText(text, maxLength) {
    if (!text) return '';
    if (text.length <= maxLength) return escapeHtml(text);
    return escapeHtml(text.substring(0, maxLength)) + '...';
}

function displayBooksGrid(books) {
    const container = document.getElementById('booksContainer');
    container.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6';

    container.innerHTML = books.map(book => `
        <div class="bg-white rounded-lg shadow-md hover:shadow-xl transition overflow-hidden cursor-pointer" onclick="viewBookDetail(${book.id})">
            ${book.cover_url ? `
                <img
                    src="${book.cover_url}"
                    alt="${escapeHtml(book.title)}"
                    class="w-full h-48 object-cover"
                    onerror="this.onerror=null; this.outerHTML='<div class=\\'w-full h-48 bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center\\'><i class=\\'fas fa-book text-6xl text-white opacity-50\\'></i></div>'">
            ` : `
                <div class="w-full h-48 bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center">
                    <i class="fas fa-book text-6xl text-white opacity-50"></i>
                </div>
            `}
            <div class="p-4 md:p-6">
                <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-2 truncate">${escapeHtml(book.title)}</h3>
                <p class="text-gray-600 mb-2 text-sm md:text-base">
                    <i class="fas fa-user mr-2"></i>${escapeHtml(book.author)}
                </p>
                <p class="text-gray-500 text-xs md:text-sm mb-2">
                    <i class="fas fa-barcode mr-2"></i>ISBN: ${escapeHtml(book.isbn)}
                </p>
                ${book.publication_year ? `
                    <p class="text-gray-500 text-xs md:text-sm mb-4">
                        <i class="fas fa-calendar mr-2"></i>${book.publication_year}
                    </p>
                ` : ''}
                ${book.description ? `
                    <p class="text-gray-700 text-sm mb-4 line-clamp-3">${truncateText(book.description, 200)}</p>
                ` : ''}
            </div>
        </div>
    `).join('');
}

function displayBooksList(books) {
    const container = document.getElementById('booksContainer');
    container.className = 'flex flex-col gap-3';

    container.innerHTML = books.map(book => `
        <div class="bg-white rounded-lg shadow-md hover:shadow-xl transition overflow-hidden cursor-pointer" onclick="viewBookDetail(${book.id})">
            <div class="flex flex-row">
                ${book.cover_url ? `
                    <img
                        src="${book.cover_url}"
                        alt="${escapeHtml(book.title)}"
                        class="w-24 sm:w-32 md:w-40 h-32 sm:h-auto object-cover flex-shrink-0"
                        onerror="this.onerror=null; this.outerHTML='<div class=\\'w-24 sm:w-32 md:w-40 h-32 sm:h-auto bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center flex-shrink-0\\'><i class=\\'fas fa-book text-3xl sm:text-4xl md:text-5xl text-white opacity-50\\'></i></div>'">
                ` : `
                    <div class="w-24 sm:w-32 md:w-40 h-32 sm:h-auto bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-book text-3xl sm:text-4xl md:text-5xl text-white opacity-50"></i>
                    </div>
                `}
                <div class="flex-1 p-3 sm:p-4 md:p-5 flex flex-col justify-between min-w-0">
                    <div>
                        <h3 class="text-base sm:text-lg md:text-xl font-bold text-gray-800 mb-1 sm:mb-2 truncate">${escapeHtml(book.title)}</h3>
                        <p class="text-gray-600 mb-1 text-xs sm:text-sm md:text-base truncate">
                            <i class="fas fa-user mr-1 sm:mr-2"></i>${escapeHtml(book.author)}
                        </p>
                        <p class="text-gray-500 text-xs mb-1 truncate">
                            <i class="fas fa-barcode mr-1 sm:mr-2"></i>${escapeHtml(book.isbn)}
                        </p>
                        ${book.publication_year ? `
                            <p class="text-gray-500 text-xs mb-1">
                                <i class="fas fa-calendar mr-1 sm:mr-2"></i>${book.publication_year}
                            </p>
                        ` : ''}
                        ${book.description ? `
                            <p class="text-gray-700 text-xs sm:text-sm line-clamp-2 hidden sm:block">${truncateText(book.description, 150)}</p>
                        ` : ''}
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

function setViewMode(mode) {
    // If same mode, do nothing
    if (currentViewMode === mode) return;

    currentViewMode = mode;
    localStorage.setItem('viewMode', mode);

    const gridBtn = document.getElementById('gridViewBtn');
    const listBtn = document.getElementById('listViewBtn');

    if (mode === 'grid') {
        gridBtn.className = 'px-3 py-2 rounded-lg transition bg-indigo-600 text-white';
        listBtn.className = 'px-3 py-2 rounded-lg transition bg-gray-200 text-gray-700 hover:bg-gray-300';
    } else {
        listBtn.className = 'px-3 py-2 rounded-lg transition bg-indigo-600 text-white';
        gridBtn.className = 'px-3 py-2 rounded-lg transition bg-gray-200 text-gray-700 hover:bg-gray-300';
    }

    // Re-render books if they exist
    if (currentBooks.length > 0) {
        displayBooks(currentBooks);
    }
}

function updatePagination(pagination) {
    const paginationContainer = document.getElementById('pagination');

    if (!paginationContainer) return;

    // Store pagination data for i18n updates
    currentPaginationData = pagination;

    if (pagination.total_pages <= 1) {
        paginationContainer.classList.add('hidden');
        return;
    }

    paginationContainer.classList.remove('hidden');

    const { current_page, total_pages, total } = pagination;

    let paginationHTML = '<div class="flex items-center justify-center gap-2 flex-wrap">';

    // Previous button
    paginationHTML += `
        <button onclick="loadBooks(${current_page - 1})"
                ${current_page === 1 ? 'disabled' : ''}
                class="px-3 py-2 rounded-lg ${current_page === 1 ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-indigo-600 text-white hover:bg-indigo-700'} transition">
            <i class="fas fa-chevron-left"></i>
        </button>
    `;

    // Page numbers
    const maxVisiblePages = 5;
    let startPage = Math.max(1, current_page - Math.floor(maxVisiblePages / 2));
    let endPage = Math.min(total_pages, startPage + maxVisiblePages - 1);

    if (endPage - startPage < maxVisiblePages - 1) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
    }

    if (startPage > 1) {
        paginationHTML += `<button onclick="loadBooks(1)" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition">1</button>`;
        if (startPage > 2) {
            paginationHTML += `<span class="px-2">...</span>`;
        }
    }

    for (let i = startPage; i <= endPage; i++) {
        paginationHTML += `
            <button onclick="loadBooks(${i})"
                    class="px-3 py-2 rounded-lg ${i === current_page ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'} transition">
                ${i}
            </button>
        `;
    }

    if (endPage < total_pages) {
        if (endPage < total_pages - 1) {
            paginationHTML += `<span class="px-2">...</span>`;
        }
        paginationHTML += `<button onclick="loadBooks(${total_pages})" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 transition">${total_pages}</button>`;
    }

    // Next button
    paginationHTML += `
        <button onclick="loadBooks(${current_page + 1})"
                ${current_page === total_pages ? 'disabled' : ''}
                class="px-3 py-2 rounded-lg ${current_page === total_pages ? 'bg-gray-200 text-gray-400 cursor-not-allowed' : 'bg-indigo-600 text-white hover:bg-indigo-700'} transition">
            <i class="fas fa-chevron-right"></i>
        </button>
    `;

    paginationHTML += '</div>';
    paginationHTML += `<p class="text-center text-sm text-gray-600 mt-2">${i18n.t('pagination.showing')} ${pagination.per_page * (current_page - 1) + 1}-${Math.min(pagination.per_page * current_page, total)} ${i18n.t('pagination.of')} ${total} ${i18n.t('pagination.books')}</p>`;

    paginationContainer.innerHTML = paginationHTML;
}

async function handleBookSubmit(e) {
    e.preventDefault();

    const id = document.getElementById('bookId').value;
    const bookData = {
        title: document.getElementById('bookTitle').value,
        author: document.getElementById('bookAuthor').value,
        isbn: document.getElementById('bookIsbn').value || '',
        publication_year: parseInt(document.getElementById('bookYear').value) || 0,
        description: document.getElementById('bookDescription').value || ''
    };

    // Include cover URL if it was uploaded (only when editing)
    const coverUrl = document.getElementById('bookCoverUrl')?.value;
    if (id && coverUrl) {
        bookData.cover_url = coverUrl;
    }

    try {
        const data = id
            ? await booksAPI.updateBook(id, bookData)
            : await booksAPI.createBook(bookData);

        if (data.success) {
            showNotification(data.message, 'success');
            closeModal();
            loadBooks(currentPage);
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    } catch (error) {
        showNotification(i18n.t('msg.error.save'), 'error');
    }
}

let confirmCallback = null;

function showConfirmModal(title, message, onConfirm) {
    document.getElementById('confirmTitle').textContent = title;
    document.getElementById('confirmMessage').textContent = message;
    confirmCallback = onConfirm;
    document.getElementById('confirmModal').classList.remove('hidden');
}

function closeConfirmModal() {
    document.getElementById('confirmModal').classList.add('hidden');
    confirmCallback = null;
}

function confirmDelete() {
    if (confirmCallback) {
        confirmCallback();
    }
    closeConfirmModal();
}

async function deleteBook(id, title) {
    const confirmMsg = i18n.currentLang === 'es'
        ? `¿Estás seguro de que quieres eliminar "${title}"?`
        : `Are you sure you want to delete "${title}"?`;

    showConfirmModal(
        i18n.currentLang === 'es' ? 'Confirmar eliminación' : 'Confirm deletion',
        confirmMsg,
        async () => {
            try {
                const data = await booksAPI.deleteBook(id);

                if (data.success) {
                    showNotification(i18n.t('msg.book') + ' ' + i18n.t('msg.deleted'), 'success');
                    loadBooks();
                } else {
                    showNotification('Error: ' + data.error, 'error');
                }
            } catch (error) {
                showNotification(i18n.t('msg.error.delete'), 'error');
            }
        }
    );
}

function showNotification(message, type = 'info') {
    const notification = document.getElementById('notification');
    const icon = document.getElementById('notifIcon');
    const messageEl = document.getElementById('notifMessage');

    const colors = {
        success: 'text-green-500',
        error: 'text-red-500',
        info: 'text-blue-500'
    };

    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        info: 'fa-info-circle'
    };

    icon.className = `fas ${icons[type]} text-2xl mr-3 ${colors[type]}`;
    messageEl.textContent = message;
    notification.classList.remove('hidden');

    setTimeout(() => {
        notification.classList.add('hidden');
    }, 4000);
}

function showLoading() {
    document.getElementById('loadingSpinner').classList.remove('hidden');
    document.getElementById('booksContainer').classList.add('hidden');
    document.getElementById('emptyState').classList.add('hidden');
}

function hideLoading() {
    document.getElementById('loadingSpinner').classList.add('hidden');
    document.getElementById('booksContainer').classList.remove('hidden');
}

function changeLanguage(lang) {
    i18n.setLanguage(lang);
    updateTexts();
}

function updateTexts() {
    const lang = i18n.currentLang;
    document.documentElement.lang = lang;

    // Sync both language selectors
    const mobileSelector = document.getElementById('languageSelector');
    const desktopSelector = document.getElementById('languageSelectorDesktop');
    if (mobileSelector) mobileSelector.value = lang;
    if (desktopSelector) desktopSelector.value = lang;

    // Navbar
    const navTitle = document.querySelector('nav h1');
    if (navTitle) navTitle.textContent = i18n.t('app.title');

    const logoutBtn = document.querySelector('[onclick="logout()"]');
    if (logoutBtn) {
        const logoutText = i18n.t('nav.logout');
        const logoutShort = i18n.t('nav.logout.short') || logoutText.split(' ')[0];
        logoutBtn.innerHTML = '<i class="fas fa-sign-out-alt mr-1 md:mr-2"></i><span class="hidden sm:inline">' + logoutText + '</span><span class="sm:hidden">' + logoutShort + '</span>';
    }

    // Login Section
    const loginTitle = document.querySelector('#loginSection h2');
    if (loginTitle) {
        loginTitle.innerHTML = '<i class="fas fa-lock text-indigo-600 mr-2"></i>' + i18n.t('login.title');
    }
    const usernameLabel = document.querySelector('#loginSection label:nth-of-type(1)');
    if (usernameLabel) usernameLabel.textContent = i18n.t('login.username');

    const passwordLabel = document.querySelector('#loginSection label:nth-of-type(2)');
    if (passwordLabel) passwordLabel.textContent = i18n.t('login.password');

    const loginBtn = document.querySelector('#loginForm button[type="submit"]');
    if (loginBtn) {
        loginBtn.innerHTML = '<i class="fas fa-sign-in-alt mr-2"></i>' + i18n.t('login.button');
    }

    const loginDemo = document.querySelector('#loginSection p.text-sm');
    if (loginDemo) loginDemo.innerHTML = i18n.t('login.demo');

    // Search input
    const searchInput = document.getElementById('searchInput');
    if (searchInput) searchInput.placeholder = i18n.t('search.placeholder');

    // Add book button
    const addBtn = document.querySelector('[onclick="openAddModal()"]');
    if (addBtn) {
        addBtn.innerHTML = '<i class="fas fa-plus mr-2"></i>' + i18n.t('btn.add');
    }

    // Loading spinner
    const loadingText = document.querySelector('#loadingSpinner p');
    if (loadingText) loadingText.textContent = i18n.t('msg.loading');

    // Empty state
    const emptyText = document.querySelector('#emptyState p');
    if (emptyText) emptyText.textContent = i18n.t('msg.empty');

    // Modal labels
    const modalLabels = document.querySelectorAll('#bookModal label');
    if (modalLabels.length >= 5) {
        modalLabels[0].innerHTML = i18n.t('form.title') + ' <span class="text-red-500">' + i18n.t('form.required') + '</span>';
        modalLabels[1].innerHTML = i18n.t('form.author') + ' <span class="text-red-500">' + i18n.t('form.required') + '</span>';
        modalLabels[2].textContent = i18n.t('form.isbn');
        modalLabels[3].textContent = i18n.t('form.year');
        modalLabels[4].textContent = i18n.t('form.description');
    }

    // Modal buttons
    const saveBtn = document.querySelector('#bookForm button[type="submit"]');
    if (saveBtn) {
        saveBtn.innerHTML = '<i class="fas fa-save mr-2"></i>' + i18n.t('btn.save');
    }

    const cancelBtn = document.querySelector('#bookForm button[type="button"]');
    if (cancelBtn) {
        cancelBtn.innerHTML = '<i class="fas fa-times mr-2"></i>' + i18n.t('btn.cancel');
    }

    // Sort dropdown options
    const sortCreatedDesc = document.getElementById('sortCreatedDesc');
    const sortCreatedAsc = document.getElementById('sortCreatedAsc');
    const sortTitleAsc = document.getElementById('sortTitleAsc');
    const sortTitleDesc = document.getElementById('sortTitleDesc');
    const sortAuthorAsc = document.getElementById('sortAuthorAsc');
    const sortAuthorDesc = document.getElementById('sortAuthorDesc');
    const sortYearDesc = document.getElementById('sortYearDesc');
    const sortYearAsc = document.getElementById('sortYearAsc');
    const sortUpdatedDesc = document.getElementById('sortUpdatedDesc');

    if (sortCreatedDesc) sortCreatedDesc.textContent = i18n.t('sort.newest');
    if (sortCreatedAsc) sortCreatedAsc.textContent = i18n.t('sort.oldest');
    if (sortTitleAsc) sortTitleAsc.textContent = i18n.t('sort.titleAZ');
    if (sortTitleDesc) sortTitleDesc.textContent = i18n.t('sort.titleZA');
    if (sortAuthorAsc) sortAuthorAsc.textContent = i18n.t('sort.authorAZ');
    if (sortAuthorDesc) sortAuthorDesc.textContent = i18n.t('sort.authorZA');
    if (sortYearDesc) sortYearDesc.textContent = i18n.t('sort.yearNewest');
    if (sortYearAsc) sortYearAsc.textContent = i18n.t('sort.yearOldest');
    if (sortUpdatedDesc) sortUpdatedDesc.textContent = i18n.t('sort.lastUpdated');

    // Detail modal
    const detailTitle = document.getElementById('detailTitle');
    if (detailTitle) detailTitle.textContent = i18n.t('detail.title');

    const detailEditBtn = document.getElementById('detailEditBtn');
    if (detailEditBtn) detailEditBtn.textContent = i18n.t('detail.edit');

    const detailDeleteBtn = document.getElementById('detailDeleteBtn');
    if (detailDeleteBtn) detailDeleteBtn.textContent = i18n.t('detail.delete');

    // Confirmation modal buttons
    const confirmCancelBtn = document.getElementById('confirmCancelBtn');
    if (confirmCancelBtn) {
        confirmCancelBtn.innerHTML = '<i class="fas fa-times mr-2"></i>' + i18n.t('btn.cancel');
    }

    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.innerHTML = '<i class="fas fa-trash mr-2"></i>' + i18n.t('btn.delete');
    }

    // Detail modal labels (if modal is open)
    const detailLabelAuthor = document.querySelector('.detail-label-author');
    if (detailLabelAuthor) detailLabelAuthor.textContent = i18n.t('detail.author');

    const detailLabelIsbn = document.querySelector('.detail-label-isbn');
    if (detailLabelIsbn) detailLabelIsbn.textContent = i18n.t('detail.isbn');

    const detailLabelYear = document.querySelector('.detail-label-year');
    if (detailLabelYear) detailLabelYear.textContent = i18n.t('detail.year');

    const detailLabelDesc = document.querySelector('.detail-label-desc');
    if (detailLabelDesc) detailLabelDesc.textContent = i18n.t('detail.description');

    const detailLabelReg = document.querySelector('.detail-label-reg');
    if (detailLabelReg) detailLabelReg.textContent = i18n.t('detail.registered');

    // Update book cards if they exist
    updateBookCards();
}

function updateBookCards() {
    // Update grid view buttons
    const editBtns = document.querySelectorAll('[onclick^="editBook"]:not(.list-btn-edit)');
    editBtns.forEach(btn => {
        btn.innerHTML = '<i class="fas fa-edit mr-1"></i>' + i18n.t('btn.edit');
    });

    const deleteBtns = document.querySelectorAll('[onclick^="deleteBook"]:not(.list-btn-delete)');
    deleteBtns.forEach(btn => {
        btn.innerHTML = '<i class="fas fa-trash mr-1"></i>' + i18n.t('btn.delete');
    });

    // Update list view buttons
    const listEditBtns = document.querySelectorAll('.list-btn-edit');
    listEditBtns.forEach(btn => {
        btn.innerHTML = '<i class="fas fa-edit"></i><span class="ml-1 hidden min-[400px]:inline">' + i18n.t('btn.edit') + '</span>';
    });

    const listDeleteBtns = document.querySelectorAll('.list-btn-delete');
    listDeleteBtns.forEach(btn => {
        btn.innerHTML = '<i class="fas fa-trash"></i><span class="ml-1 hidden min-[400px]:inline">' + i18n.t('btn.delete') + '</span>';
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const savedLang = localStorage.getItem('language') || 'es';
    i18n.currentLang = savedLang;
    document.getElementById('languageSelector').value = savedLang;
    const desktopSelector = document.getElementById('languageSelectorDesktop');
    if (desktopSelector) {
        desktopSelector.value = savedLang;
    }
    updateTexts();
});

function closeModalOnOutsideClick(event, modalId) {
    if (event.target.id === modalId) {
        const closeActions = {
            'bookModal': closeModal,
            'bookDetailModal': closeDetailModal,
            'autoAddModal': closeAutoAddModal,
            'confirmModal': closeConfirmModal
        };

        const closeAction = closeActions[modalId];
        if (closeAction) {
            closeAction();
        }
    }
}

function openAddModal() { modalManager.openAddModal(); }
function editBook(id) { modalManager.editBook(id); }
function closeModal() { modalManager.closeModal(); }
function viewBookDetail(id) { modalManager.viewBookDetail(id); }
function closeDetailModal() { modalManager.closeDetailModal(); }
function editFromDetail() { modalManager.editFromDetail(); }
function deleteFromDetail() { modalManager.deleteFromDetail(); }
function openAutoAddModal() { modalManager.openAutoAddModal(); }
function closeAutoAddModal() { modalManager.closeAutoAddModal(); }
