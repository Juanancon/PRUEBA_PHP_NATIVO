const API_URL = '/api';

class BooksAPI {
    constructor() {
        this.token = localStorage.getItem('authToken');
        this.csrfToken = null;
        this.refreshInterval = null;

        if (this.token) {
            this.startTokenRefresh();
            this.fetchCsrfToken();
        }
    }

    async fetchCsrfToken() {
        try {
            const response = await fetch(`${API_URL}/csrf-token`);
            const data = await response.json();
            if (data.success && data.token) {
                this.csrfToken = data.token;
            }
        } catch (error) {
            console.error('Failed to fetch CSRF token:', error);
        }
    }

    setToken(token) {
        this.token = token;
        if (token) {
            localStorage.setItem('authToken', token);
            this.startTokenRefresh();
            this.fetchCsrfToken();
        } else {
            localStorage.removeItem('authToken');
            this.stopTokenRefresh();
            this.csrfToken = null;
        }
    }

    // Start automatic token refresh every 50 minutes (before 1h expiration)
    startTokenRefresh() {
        this.stopTokenRefresh(); // Clear any existing interval
        this.refreshInterval = setInterval(() => {
            this.refreshToken();
        }, 50 * 60 * 1000); // 50 minutes
    }

    stopTokenRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }

    async refreshToken() {
        try {
            const response = await fetch(`${API_URL}/auth/refresh`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${this.token}`
                }
            });

            if (response.ok) {
                const data = await response.json();
                if (data.success && data.data.token) {
                    this.setToken(data.data.token);
                    console.log('Token refreshed automatically');
                }
            }
        } catch (error) {
            console.error('Token refresh failed:', error);
        }
    }

    getToken() {
        return this.token;
    }

    // Check if response indicates unauthorized and handle it
    async handleResponse(response) {
        const data = await response.json();

        // If unauthorized or token expired, logout automatically
        if (response.status === 401 || (data.error && (data.error.includes('Unauthorized') || data.error.includes('token')))) {
            this.setToken(null);
            localStorage.removeItem('currentUser');

            // Close all modals before logout
            this.closeAllModals();

            showNotification(i18n.t('msg.session.expired') || 'Sesión expirada. Por favor, inicia sesión nuevamente.', 'error');
            setTimeout(() => {
                if (typeof logout === 'function') {
                    logout();
                } else {
                    showLogin();
                }
            }, 1500);
        }

        return data;
    }

    // Close all open modals
    closeAllModals() {
        const modals = ['bookModal', 'bookDetailModal', 'autoAddModal', 'confirmModal'];
        modals.forEach(modalId => {
            const modal = document.getElementById(modalId);
            if (modal && !modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
            }
        });
    }

    async login(username, password) {
        const response = await fetch(`${API_URL}/auth/login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, password })
        });
        return await response.json();
    }

    async getBooks(page = 1, perPage = 12, sortBy = 'created_at', sortOrder = 'DESC') {
        const response = await fetch(`${API_URL}/books?page=${page}&per_page=${perPage}&sort_by=${sortBy}&sort_order=${sortOrder}`);
        return await response.json();
    }

    async getBook(id) {
        const response = await fetch(`${API_URL}/books/${id}`);
        return await response.json();
    }

    async searchBooks(query) {
        const response = await fetch(`${API_URL}/books/search?q=${encodeURIComponent(query)}`);
        return await response.json();
    }

    async createBook(bookData) {
        const response = await fetch(`${API_URL}/books`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${this.token}`,
                'X-CSRF-Token': this.csrfToken
            },
            body: JSON.stringify(bookData)
        });
        return await this.handleResponse(response);
    }

    async updateBook(id, bookData) {
        const response = await fetch(`${API_URL}/books/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${this.token}`,
                'X-CSRF-Token': this.csrfToken
            },
            body: JSON.stringify(bookData)
        });
        return await this.handleResponse(response);
    }

    async deleteBook(id) {
        const response = await fetch(`${API_URL}/books/${id}`, {
            method: 'DELETE',
            headers: {
                'Authorization': `Bearer ${this.token}`,
                'X-CSRF-Token': this.csrfToken
            }
        });
        return await this.handleResponse(response);
    }

    async searchOpenLibrary(query) {
        const response = await fetch(`https://openlibrary.org/search.json?q=${encodeURIComponent(query)}&limit=10`);
        return await response.json();
    }

    async getOpenLibraryBook(key) {
        // If key already ends with .json, don't add it again
        const url = key.endsWith('.json')
            ? `https://openlibrary.org${key}`
            : `https://openlibrary.org${key}.json`;
        const response = await fetch(url);
        return await response.json();
    }
}

const booksAPI = new BooksAPI();
