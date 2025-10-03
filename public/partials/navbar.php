<!-- Navbar -->
<nav class="bg-indigo-600 text-white shadow-lg">
    <div class="container mx-auto px-4 py-3 md:py-4">
        <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-book text-xl md:text-2xl"></i>
                    <h1 class="text-xl md:text-2xl font-bold">LibreriAPP</h1>
                </div>
                <!-- Language Selector (Mobile) -->
                <select id="languageSelector" onchange="changeLanguage(this.value)"
                    class="md:hidden bg-indigo-700 text-white px-2 py-1 rounded-lg border-none cursor-pointer text-sm">
                    <option value="es">🇪🇸 ES</option>
                    <option value="en">🇬🇧 EN</option>
                </select>
            </div>
            <div class="flex items-center justify-between md:justify-end gap-3">
                <!-- Language Selector (Desktop) -->
                <select id="languageSelectorDesktop" onchange="changeLanguage(this.value)"
                    class="hidden md:block bg-indigo-700 text-white px-3 py-2 rounded-lg border-none cursor-pointer">
                    <option value="es">🇪🇸 Español</option>
                    <option value="en">🇬🇧 English</option>
                </select>

                <div id="userMenu" class="hidden relative">
                    <button id="userMenuButton" onclick="toggleUserDropdown()" class="flex items-center gap-2 bg-indigo-700 hover:bg-indigo-800 px-3 md:px-4 py-2 rounded-lg transition">
                        <i class="fas fa-user-circle text-lg md:text-xl"></i>
                        <span id="usernameDisplay" class="text-sm md:text-base"></span>
                        <i class="fas fa-chevron-down text-xs"></i>
                    </button>

                    <!-- Dropdown Menu -->
                    <div id="userDropdown" class="hidden absolute right-0 md:right-0 left-auto mt-2 w-48 bg-white rounded-lg shadow-lg py-2 z-50">
                        <div class="px-4 py-2 border-b border-gray-200">
                            <p class="text-sm text-gray-500">Conectado como</p>
                            <p id="usernameDropdown" class="text-sm font-semibold text-gray-800"></p>
                        </div>
                        <button onclick="logout()" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 flex items-center gap-2">
                            <i class="fas fa-sign-out-alt text-red-500"></i>
                            <span>Cerrar Sesión</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
