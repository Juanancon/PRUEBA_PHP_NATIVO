const translations = {
    es: {
        'app.title': 'LibreriAPP',
        'nav.logout': 'Cerrar Sesión',

        // Login
        'login.title': 'Iniciar Sesión',
        'login.username': 'Usuario',
        'login.password': 'Contraseña',
        'login.button': 'Entrar',
        'login.demo': 'Usuario de prueba: <strong>admin</strong> / Contraseña: <strong>admin123</strong>',
        'login.success': '¡Bienvenido! Inicio de sesión exitoso',
        'login.error': 'Credenciales inválidas',

        // Search
        'search.placeholder': 'Buscar por título o autor...',
        'search.noResults': 'No se encontraron libros',

        // Buttons
        'btn.add': 'Añadir Libro',
        'btn.edit': 'Editar',
        'btn.delete': 'Eliminar',
        'btn.save': 'Guardar',
        'btn.cancel': 'Cancelar',

        // Modal
        'modal.add': 'Añadir Libro',
        'modal.edit': 'Editar Libro',
        'book.title': 'Título',
        'book.author': 'Autor',
        'book.isbn': 'ISBN',
        'book.year': 'Año de Publicación',
        'book.description': 'Descripción',
        'book.isbn.hint': 'Se obtendrá información adicional de Open Library',
        'book.required': 'Campo obligatorio',

        // Messages
        'msg.loading': 'Cargando libros...',
        'msg.empty': 'No se encontraron libros',
        'msg.saved': 'Libro guardado correctamente',
        'msg.deleted': 'Libro eliminado correctamente',
        'msg.delete.confirm': '¿Estás seguro de que quieres eliminar',
        'msg.error.load': 'Error al cargar los libros',
        'msg.error.save': 'Error al guardar el libro',
        'msg.error.delete': 'Error al eliminar el libro',
        'msg.error.connection': 'Error de conexión',
        'msg.logout': 'Sesión cerrada',

        // Book info
        'book.isbn.label': 'ISBN:',
    },
    en: {
        'app.title': 'LibreriAPP',
        'nav.logout': 'Logout',

        // Login
        'login.title': 'Sign In',
        'login.username': 'Username',
        'login.password': 'Password',
        'login.button': 'Sign In',
        'login.demo': 'Demo user: <strong>admin</strong> / Password: <strong>admin123</strong>',
        'login.success': 'Welcome! Login successful',
        'login.error': 'Invalid credentials',

        // Search
        'search.placeholder': 'Search by title or author...',
        'search.noResults': 'No books found',

        // Buttons
        'btn.add': 'Add Book',
        'btn.edit': 'Edit',
        'btn.delete': 'Delete',
        'btn.save': 'Save',
        'btn.cancel': 'Cancel',

        // Modal
        'modal.add': 'Add Book',
        'modal.edit': 'Edit Book',
        'book.title': 'Title',
        'book.author': 'Author',
        'book.isbn': 'ISBN',
        'book.year': 'Publication Year',
        'book.description': 'Description',
        'book.isbn.hint': 'Additional information will be fetched from Open Library',
        'book.required': 'Required field',

        // Messages
        'msg.loading': 'Loading books...',
        'msg.empty': 'No books found',
        'msg.saved': 'Book saved successfully',
        'msg.deleted': 'Book deleted successfully',
        'msg.delete.confirm': 'Are you sure you want to delete',
        'msg.error.load': 'Error loading books',
        'msg.error.save': 'Error saving book',
        'msg.error.delete': 'Error deleting book',
        'msg.error.connection': 'Connection error',
        'msg.logout': 'Session closed',

        // Book info
        'book.isbn.label': 'ISBN:',
    }
};

class I18n {
    constructor() {
        this.currentLang = localStorage.getItem('language') || 'es';
    }

    setLanguage(lang) {
        if (translations[lang]) {
            this.currentLang = lang;
            localStorage.setItem('language', lang);
            this.updateUI();
        }
    }

    t(key) {
        return translations[this.currentLang][key] || key;
    }

    getCurrentLanguage() {
        return this.currentLang;
    }

    updateUI() {
        // Update all elements with data-i18n attribute
        document.querySelectorAll('[data-i18n]').forEach(element => {
            const key = element.getAttribute('data-i18n');
            const text = this.t(key);

            if (element.tagName === 'INPUT' && element.type !== 'submit') {
                element.placeholder = text;
            } else {
                element.innerHTML = text;
            }
        });

        // Update document language
        document.documentElement.lang = this.currentLang;
    }
}

const i18n = new I18n();
