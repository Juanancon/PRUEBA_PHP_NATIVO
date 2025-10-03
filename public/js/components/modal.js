class ModalManager {
    constructor() {
        this.selectedBook = null;
        this.autoSearchTimeout = null;
        this.autoSearchBooks = [];
        this.setupCoverUpload();
    }

    setupCoverUpload() {
        const dropZone = document.getElementById('coverDropZone');
        const coverInput = document.getElementById('coverInput');
        const currentCover = document.getElementById('currentCover');

        if (!dropZone || !coverInput) return;

        // Click to select file
        dropZone.addEventListener('click', () => coverInput.click());

        // Handle file selection
        coverInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) this.handleCoverFile(file);
        });

        // Drag and drop handlers
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('border-indigo-500', 'bg-indigo-50');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('border-indigo-500', 'bg-indigo-50');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('border-indigo-500', 'bg-indigo-50');
            const file = e.dataTransfer.files[0];
            if (file && file.type.startsWith('image/')) {
                this.handleCoverFile(file);
            }
        });
    }

    async handleCoverFile(file) {
        // Validate file size (5MB max)
        if (file.size > 5 * 1024 * 1024) {
            showNotification(i18n.t('upload.tooBig') || 'La imagen es demasiado grande. Máximo 5MB', 'error');
            return;
        }

        // Validate file type
        const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            showNotification(i18n.t('upload.invalidFormat') || 'Formato no válido. Usa JPG, PNG o WebP', 'error');
            return;
        }

        // Upload file
        const formData = new FormData();
        formData.append('cover', file);

        try {
            const response = await fetch('/api/upload/cover', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${booksAPI.getToken()}`
                },
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                document.getElementById('bookCoverUrl').value = data.data.url;
                const currentCover = document.getElementById('currentCover');
                const placeholder = document.getElementById('noCoverPlaceholder');
                currentCover.src = data.data.url;
                currentCover.classList.remove('hidden');
                if (placeholder) placeholder.classList.add('hidden');
                showNotification(i18n.t('upload.success') || '✓ Portada subida correctamente', 'success');
            } else {
                showNotification(i18n.t('upload.error') || 'Error al subir la portada', 'error');
            }
        } catch (error) {
            console.error('Upload error:', error);
            showNotification(i18n.t('upload.error') || 'Error al subir la portada', 'error');
        }
    }

    openAddModal() {
        document.getElementById('modalTitle').innerHTML = '<i class="fas fa-plus mr-2 text-indigo-600"></i>' + i18n.t('modal.add.title');
        document.getElementById('bookForm').reset();
        document.getElementById('bookId').value = '';

        // Hide cover upload section when adding
        document.getElementById('coverUploadSection').classList.add('hidden');

        document.getElementById('bookModal').classList.remove('hidden');
    }

    async editBook(id) {
        try {
            const data = await booksAPI.getBook(id);

            if (data.success) {
                const book = data.data;
                document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit mr-2 text-indigo-600"></i>' + i18n.t('modal.edit.title');
                document.getElementById('bookId').value = book.id;
                document.getElementById('bookTitle').value = book.title;
                document.getElementById('bookAuthor').value = book.author;
                document.getElementById('bookIsbn').value = book.isbn;
                document.getElementById('bookYear').value = book.publication_year || '';
                document.getElementById('bookDescription').value = book.description || '';
                document.getElementById('bookCoverUrl').value = book.cover_url || '';

                // Show cover upload section when editing
                document.getElementById('coverUploadSection').classList.remove('hidden');

                // Show current cover if exists
                const currentCover = document.getElementById('currentCover');
                const noCoverDiv = document.getElementById('noCoverPlaceholder');
                if (book.cover_url) {
                    currentCover.src = book.cover_url;
                    currentCover.classList.remove('hidden');
                    if (noCoverDiv) noCoverDiv.classList.add('hidden');
                } else {
                    currentCover.classList.add('hidden');
                    if (noCoverDiv) noCoverDiv.classList.remove('hidden');
                }

                document.getElementById('bookModal').classList.remove('hidden');
            }
        } catch (error) {
            console.error('Error loading book:', error);
            showNotification(i18n.t('msg.error.load'), 'error');
        }
    }

    closeModal() {
        document.getElementById('bookModal').classList.add('hidden');
    }

    async viewBookDetail(id) {
        try {
            const data = await booksAPI.getBook(id);

            if (data.success) {
                this.selectedBook = data.data;
                const book = data.data;

                const content = document.getElementById('bookDetailContent');
                content.innerHTML = `
                    <div class="flex flex-col md:flex-row gap-6">
                        ${book.cover_url ? `
                            <img src="${book.cover_url}" alt="${book.title}" class="w-full md:w-64 h-64 md:h-80 object-cover rounded-lg shadow-md">
                        ` : `
                            <div class="w-full md:w-64 h-64 md:h-80 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-lg shadow-md flex items-center justify-center">
                                <i class="fas fa-book text-8xl text-white opacity-50"></i>
                            </div>
                        `}
                        <div class="flex-1 space-y-4">
                            <div>
                                <h4 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">${book.title}</h4>
                            </div>
                            <div class="space-y-3">
                                <div class="flex items-start">
                                    <i class="fas fa-user text-indigo-600 mr-3 mt-1"></i>
                                    <div>
                                        <p class="text-sm text-gray-500 detail-label-author">${i18n.t('detail.author')}</p>
                                        <p class="text-lg font-semibold text-gray-800">${book.author}</p>
                                    </div>
                                </div>
                                <div class="flex items-start">
                                    <i class="fas fa-barcode text-indigo-600 mr-3 mt-1"></i>
                                    <div>
                                        <p class="text-sm text-gray-500 detail-label-isbn">${i18n.t('detail.isbn')}</p>
                                        <p class="text-lg font-semibold text-gray-800">${book.isbn}</p>
                                    </div>
                                </div>
                                ${book.publication_year ? `
                                    <div class="flex items-start">
                                        <i class="fas fa-calendar text-indigo-600 mr-3 mt-1"></i>
                                        <div>
                                            <p class="text-sm text-gray-500 detail-label-year">${i18n.t('detail.year')}</p>
                                            <p class="text-lg font-semibold text-gray-800">${book.publication_year}</p>
                                        </div>
                                    </div>
                                ` : ''}
                                ${book.description ? `
                                    <div class="flex items-start">
                                        <i class="fas fa-align-left text-indigo-600 mr-3 mt-1"></i>
                                        <div class="flex-1">
                                            <p class="text-sm text-gray-500 detail-label-desc">${i18n.t('detail.description')}</p>
                                            <p id="bookDescriptionText" class="text-base text-gray-700 leading-relaxed ${book.description.length > 300 ? 'line-clamp-4' : ''}">${book.description}</p>
                                            ${book.description.length > 300 ? `
                                                <button id="toggleDescBtn" onclick="modalManager.toggleDescription()" class="text-indigo-600 hover:text-indigo-800 text-sm mt-2 font-medium">
                                                    <span id="toggleDescText">${i18n.t('detail.showMore') || 'Ver más'}</span>
                                                    <i id="toggleDescIcon" class="fas fa-chevron-down ml-1"></i>
                                                </button>
                                            ` : ''}
                                        </div>
                                    </div>
                                ` : ''}
                                <div class="flex items-start pt-2">
                                    <i class="fas fa-clock text-indigo-600 mr-3 mt-1"></i>
                                    <div>
                                        <p class="text-sm text-gray-500 detail-label-reg">${i18n.t('detail.registered')}</p>
                                        <p class="text-sm text-gray-600">${new Date(book.created_at).toLocaleString()}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                document.getElementById('bookDetailModal').classList.remove('hidden');
            }
        } catch (error) {
            showNotification('Error al cargar detalles del libro', 'error');
        }
    }

    closeDetailModal() {
        document.getElementById('bookDetailModal').classList.add('hidden');
        this.selectedBook = null;
    }

    toggleDescription() {
        const descText = document.getElementById('bookDescriptionText');
        const toggleText = document.getElementById('toggleDescText');
        const toggleIcon = document.getElementById('toggleDescIcon');

        if (descText.classList.contains('line-clamp-4')) {
            descText.classList.remove('line-clamp-4');
            toggleText.textContent = i18n.t('detail.showLess') || 'Ver menos';
            toggleIcon.classList.remove('fa-chevron-down');
            toggleIcon.classList.add('fa-chevron-up');
        } else {
            descText.classList.add('line-clamp-4');
            toggleText.textContent = i18n.t('detail.showMore') || 'Ver más';
            toggleIcon.classList.remove('fa-chevron-up');
            toggleIcon.classList.add('fa-chevron-down');
        }
    }

    editFromDetail() {
        if (this.selectedBook) {
            const bookId = this.selectedBook.id;
            this.closeDetailModal();
            this.editBook(bookId);
        }
    }

    async deleteFromDetail() {
        if (this.selectedBook) {
            const confirmMsg = i18n.currentLang === 'es'
                ? `¿Estás seguro de que quieres eliminar "${this.selectedBook.title}"?`
                : `Are you sure you want to delete "${this.selectedBook.title}"?`;

            const bookId = this.selectedBook.id;
            const modalManager = this;

            showConfirmModal(
                i18n.currentLang === 'es' ? 'Confirmar eliminación' : 'Confirm deletion',
                confirmMsg,
                async () => {
                    try {
                        const data = await booksAPI.deleteBook(bookId);

                        if (data.success) {
                            showNotification(i18n.t('msg.book') + ' ' + i18n.t('msg.deleted'), 'success');
                            modalManager.closeDetailModal();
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
    }

    openAutoAddModal() {
        const modal = document.getElementById('autoAddModal');
        const input = document.getElementById('autoSearchInput');
        const results = document.getElementById('autoSearchResults');

        modal.classList.remove('hidden');
        input.value = '';
        results.innerHTML = '<p class="text-center text-gray-500 py-8"><i class="fas fa-search text-4xl mb-2"></i><br>Escribe al menos 3 caracteres para buscar</p>';

        // Setup search listener
        input.removeEventListener('input', this.handleAutoSearch.bind(this));
        input.addEventListener('input', this.handleAutoSearch.bind(this));
    }

    closeAutoAddModal() {
        document.getElementById('autoAddModal').classList.add('hidden');
    }

    handleAutoSearch(e) {
        clearTimeout(this.autoSearchTimeout);
        const query = e.target.value.trim();
        const loader = document.getElementById('autoSearchLoader');
        const results = document.getElementById('autoSearchResults');

        if (query.length < 3) {
            results.innerHTML = '<p class="text-center text-gray-500 py-8"><i class="fas fa-search text-4xl mb-2"></i><br>Escribe al menos 3 caracteres para buscar</p>';
            loader.classList.add('hidden');
            return;
        }

        loader.classList.remove('hidden');

        this.autoSearchTimeout = setTimeout(async () => {
            try {
                const data = await booksAPI.searchOpenLibrary(query);
                this.displayAutoSearchResults(data.docs || []);
            } catch (error) {
                results.innerHTML = '<p class="text-center text-red-500 py-8"><i class="fas fa-exclamation-circle text-4xl mb-2"></i><br>Error al buscar libros</p>';
            } finally {
                loader.classList.add('hidden');
            }
        }, 600);
    }

    displayAutoSearchResults(books) {
        const results = document.getElementById('autoSearchResults');

        if (books.length === 0) {
            results.innerHTML = '<p class="text-center text-gray-500 py-8"><i class="fas fa-book text-4xl mb-2"></i><br>No se encontraron resultados</p>';
            return;
        }

        results.innerHTML = books.map((book, index) => {
            const title = book.title || 'Sin título';
            const author = book.author_name ? book.author_name.join(', ') : 'Autor desconocido';
            const year = book.first_publish_year || '';

            return `
                <div class="border-b last:border-b-0 p-4 hover:bg-gray-50 transition cursor-pointer" onclick="modalManager.addBookFromOpenLibrary(${index})">
                    <div class="flex gap-4">
                        ${book.cover_i ? `
                            <img src="https://covers.openlibrary.org/b/id/${book.cover_i}-M.jpg"
                                 alt="${title}" class="w-16 h-24 object-cover rounded shadow">
                        ` : `
                            <div class="w-16 h-24 bg-gray-200 rounded flex items-center justify-center">
                                <i class="fas fa-book text-gray-400"></i>
                            </div>
                        `}
                        <div class="flex-1">
                            <h4 class="font-semibold text-gray-800">${title}</h4>
                            <p class="text-sm text-gray-600">${author}</p>
                            ${year ? `<p class="text-xs text-gray-500">Año: ${year}</p>` : ''}
                        </div>
                        <button class="self-center bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition">
                            <i class="fas fa-plus mr-1"></i>Añadir
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        // Store books for selection
        this.autoSearchBooks = books;
    }

    async addBookFromOpenLibrary(index) {
        const book = this.autoSearchBooks[index];
        if (!book) return;

        // Check if we have a valid token
        if (!booksAPI.getToken()) {
            showNotification('Error: No hay sesión activa', 'error');
            return;
        }

        const bookData = {
            title: book.title || '',
            author: book.author_name ? book.author_name.join(', ') : '',
            isbn: '',
            publication_year: book.first_publish_year || 0,
            description: ''
        };

        // Get full book details including ISBN and description
        if (book.key) {
            try {
                const workData = await booksAPI.getOpenLibraryBook(book.key);

                // Get description from work
                if (workData.description) {
                    bookData.description = typeof workData.description === 'string' ? workData.description : (workData.description.value || '');
                }

                // Fetch editions to get ISBN
                const editionsUrl = `${book.key}/editions.json`;
                const editionsData = await booksAPI.getOpenLibraryBook(editionsUrl);

                // Get ISBN from first edition that has one
                if (editionsData.entries && editionsData.entries.length > 0) {
                    for (const edition of editionsData.entries) {
                        if (edition.isbn_13 && edition.isbn_13.length > 0) {
                            bookData.isbn = edition.isbn_13[0];
                            break;
                        } else if (edition.isbn_10 && edition.isbn_10.length > 0) {
                            bookData.isbn = edition.isbn_10[0];
                            break;
                        }
                    }
                }
            } catch (err) {
                console.error('Error fetching book details:', err);
            }
        }

        // Get cover URL
        if (book.cover_i) {
            bookData.cover_url = `https://covers.openlibrary.org/b/id/${book.cover_i}-L.jpg`;
        }

        // Save to database
        try {
            const data = await booksAPI.createBook(bookData);

            if (data.success) {
                showNotification('✓ Libro añadido desde Open Library', 'success');
                this.closeAutoAddModal();
                loadBooks();
            } else {
                showNotification('Error: ' + (data.error || 'Error desconocido'), 'error');
            }
        } catch (error) {
            console.error('Error al guardar:', error);
            showNotification('Error al guardar el libro', 'error');
        }
    }
}

const modalManager = new ModalManager();
