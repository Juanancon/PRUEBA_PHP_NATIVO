<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LibreriAPP</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">

    <!-- Suppress Tailwind CDN production warning -->
    <script>
        const originalWarn = console.warn;
        console.warn = function(...args) {
            if (args[0]?.includes?.('cdn.tailwindcss.com')) return;
            originalWarn.apply(console, args);
        };
    </script>

    <!-- Tailwind CSS via Play CDN -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="css/fontawesome.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/app.css">
</head>
<body class="bg-gray-50">
    <?php include 'partials/navbar.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Login Form -->
        <div id="loginSection" class="max-w-md mx-auto">
            <div class="bg-white rounded-lg shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">
                    <i class="fas fa-lock text-indigo-600 mr-2"></i>Iniciar Sesión
                </h2>
                <form id="loginForm" onsubmit="handleLogin(event)" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Usuario</label>
                        <input type="text" id="loginUsername" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Contraseña</label>
                        <input type="password" id="loginPassword" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 rounded-lg transition">
                        <i class="fas fa-sign-in-alt mr-2"></i>Entrar
                    </button>
                </form>
                <p class="text-sm text-gray-600 mt-4 text-center">
                    Usuario de prueba: <strong>admin</strong> / Contraseña: <strong>admin123</strong>
                </p>
            </div>
        </div>

        <!-- Main App -->
        <div id="appSection" class="hidden">
            <!-- Search Bar with Controls -->
            <div class="bg-white rounded-lg shadow-md p-4 md:p-6 mb-6">
                <div class="flex flex-col sm:flex-row gap-3 md:gap-4">
                    <!-- Search Input -->
                    <div class="flex-1">
                        <div class="relative">
                            <input type="text" id="searchInput" placeholder="Buscar por título o autor..."
                                class="w-full px-4 py-2 md:py-3 pl-10 md:pl-12 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm md:text-base">
                            <i class="fas fa-search absolute left-3 md:left-4 top-3 md:top-4 text-gray-400 text-sm md:text-base"></i>
                            <button id="clearSearchBtn" onclick="clearSearch()" class="hidden absolute right-3 top-2.5 md:top-3.5 text-gray-400 hover:text-gray-600 transition">
                                <i class="fas fa-times-circle text-lg md:text-xl"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Sort Dropdown -->
                    <div class="relative">
                        <select id="sortSelect" onchange="changeSortOrder(this.value)"
                            class="appearance-none bg-white border border-gray-300 rounded-lg px-3 py-2 pr-8 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent cursor-pointer w-full">
                            <option value="created_at_DESC" id="sortCreatedDesc">Más recientes</option>
                            <option value="created_at_ASC" id="sortCreatedAsc">Más antiguos</option>
                            <option value="title_ASC" id="sortTitleAsc">Título (A-Z)</option>
                            <option value="title_DESC" id="sortTitleDesc">Título (Z-A)</option>
                            <option value="author_ASC" id="sortAuthorAsc">Autor (A-Z)</option>
                            <option value="author_DESC" id="sortAuthorDesc">Autor (Z-A)</option>
                            <option value="publication_year_DESC" id="sortYearDesc">Año (más reciente)</option>
                            <option value="publication_year_ASC" id="sortYearAsc">Año (más antiguo)</option>
                            <option value="updated_at_DESC" id="sortUpdatedDesc">Última actualización</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none text-xs"></i>
                    </div>

                    <!-- Items Per Page -->
                    <div class="relative">
                        <select id="perPageSelect" onchange="changePerPage(this.value)"
                            class="appearance-none bg-white border border-gray-300 rounded-lg px-3 py-2 pr-8 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent cursor-pointer w-full">
                            <option value="12" id="perPage12">12 / página</option>
                            <option value="24" id="perPage24">24 / página</option>
                            <option value="48" id="perPage48">48 / página</option>
                            <option value="100" id="perPage100">100 / página</option>
                        </select>
                        <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none text-xs"></i>
                    </div>

                    <!-- View Toggle -->
                    <div class="flex gap-2">
                        <button id="gridViewBtn" onclick="setViewMode('grid')"
                            class="px-3 py-2 rounded-lg transition bg-indigo-600 text-white">
                            <i class="fas fa-th"></i>
                        </button>
                        <button id="listViewBtn" onclick="setViewMode('list')"
                            class="px-3 py-2 rounded-lg transition bg-gray-200 text-gray-700 hover:bg-gray-300">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>

                    <!-- Add Book Buttons -->
                    <div class="flex gap-2">
                        <button onclick="openAddModal()"
                            class="bg-green-600 hover:bg-green-700 text-white px-3 md:px-4 py-2 md:py-3 rounded-lg font-semibold transition whitespace-nowrap text-sm md:text-base">
                            <i class="fas fa-plus mr-1 md:mr-2"></i>Manual
                        </button>
                        <button onclick="openAutoAddModal()"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 md:px-4 py-2 md:py-3 rounded-lg font-semibold transition whitespace-nowrap text-sm md:text-base">
                            <i class="fas fa-magic mr-1 md:mr-2"></i>Auto
                        </button>
                    </div>
                </div>
            </div>

            <!-- Books Container -->
            <div id="booksContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
                <!-- Books will be loaded here -->
            </div>

            <!-- Loading Spinner -->
            <div id="loadingSpinner" class="hidden text-center py-12">
                <i class="fas fa-spinner fa-spin text-4xl text-indigo-600"></i>
                <p class="text-gray-600 mt-4">Cargando libros...</p>
            </div>

            <!-- Empty State -->
            <div id="emptyState" class="hidden text-center py-12">
                <i class="fas fa-book-open text-6xl text-gray-300 mb-4"></i>
                <p class="text-gray-600 text-lg">No se encontraron libros</p>
            </div>

            <!-- Pagination -->
            <div id="pagination" class="mt-8 hidden">
                <!-- Pagination will be loaded here -->
            </div>
        </div>
    </div>

    <?php include 'partials/modals.php'; ?>

    <!-- JavaScript Files -->
    <script src="i18n-translations.js"></script>
    <script src="js/api/books.js"></script>
    <script src="js/components/modal.js"></script>
    <script src="js/app.js"></script>
</body>
</html>
