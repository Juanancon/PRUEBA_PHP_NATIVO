<!-- Add/Edit Modal -->
<div id="bookModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 overflow-y-auto" onclick="closeModalOnOutsideClick(event, 'bookModal')">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full my-8" onclick="event.stopPropagation()">
        <div class="p-4 md:p-6 max-h-[85vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4 md:mb-6">
                <h3 id="modalTitle" class="text-lg md:text-2xl font-bold text-gray-800">
                    <i class="fas fa-book mr-2 text-indigo-600"></i>Añadir Libro
                </h3>
                <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl md:text-2xl"></i>
                </button>
            </div>
            <form id="bookForm" onsubmit="handleBookSubmit(event)" class="space-y-4">
                <input type="hidden" id="bookId">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Título <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="bookTitle" name="title" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        autocomplete="off">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Autor <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="bookAuthor" name="author" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        autocomplete="off">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        ISBN
                    </label>
                    <input type="text" id="bookIsbn" name="isbn"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="9780132350884" autocomplete="off">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Año de Publicación</label>
                    <input type="number" id="bookYear" name="year"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        min="1000" max="2099" autocomplete="off">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Descripción</label>
                    <textarea id="bookDescription" name="description" rows="4"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        autocomplete="off"></textarea>
                </div>

                <!-- Cover Upload (only shown when editing) -->
                <div id="coverUploadSection" class="hidden">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-image mr-1"></i>Portada del libro
                    </label>
                    <div id="coverDropZone" class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-indigo-500 transition cursor-pointer">
                        <div id="coverPreview" class="mb-4">
                            <img id="currentCover" src="" alt="Current cover" class="mx-auto max-h-48 rounded hidden">
                            <div id="noCoverPlaceholder" class="text-gray-400">
                                <i class="fas fa-cloud-upload-alt text-4xl mb-2"></i>
                                <p class="text-sm">Arrastra una imagen aquí o haz clic para seleccionar</p>
                                <p class="text-xs text-gray-500 mt-1">JPG, PNG o WebP (máx. 5MB)</p>
                            </div>
                        </div>
                        <input type="file" id="coverInput" accept="image/jpeg,image/jpg,image/png,image/webp" class="hidden">
                    </div>
                    <input type="hidden" id="bookCoverUrl" name="cover_url">
                </div>
                <div class="flex flex-col sm:flex-row gap-3 pt-4">
                    <button type="submit"
                        class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 md:py-3 rounded-lg transition text-sm md:text-base">
                        <i class="fas fa-save mr-2"></i>Guardar
                    </button>
                    <button type="button" onclick="closeModal()"
                        class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-2 md:py-3 rounded-lg transition text-sm md:text-base">
                        <i class="fas fa-times mr-2"></i>Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Book Detail Modal -->
<div id="bookDetailModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50 overflow-y-auto" onclick="closeModalOnOutsideClick(event, 'bookDetailModal')">
    <div class="bg-white rounded-lg shadow-xl max-w-3xl w-full my-8" onclick="event.stopPropagation()">
        <div class="p-4 md:p-6 max-h-[90vh] overflow-y-auto">
            <!-- Header -->
            <div class="flex justify-between items-start mb-4 md:mb-6">
                <h3 class="text-xl md:text-2xl font-bold text-gray-800">
                    <i class="fas fa-book-open mr-2 text-indigo-600"></i><span id="detailTitle">Detalles del Libro</span>
                </h3>
                <button onclick="closeDetailModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl md:text-2xl"></i>
                </button>
            </div>

            <!-- Book Content -->
            <div id="bookDetailContent" class="space-y-4">
                <!-- Content will be loaded here -->
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 mt-6 pt-4 border-t">
                <button onclick="editFromDetail()" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 md:py-3 rounded-lg transition text-sm md:text-base">
                    <i class="fas fa-edit mr-2"></i><span id="detailEditBtn">Editar Libro</span>
                </button>
                <button onclick="deleteFromDetail()" class="flex-1 bg-red-600 hover:bg-red-700 text-white font-semibold py-2 md:py-3 rounded-lg transition text-sm md:text-base">
                    <i class="fas fa-trash mr-2"></i><span id="detailDeleteBtn">Eliminar Libro</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Auto Add Modal -->
<div id="autoAddModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50" onclick="closeModalOnOutsideClick(event, 'autoAddModal')">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full" onclick="event.stopPropagation()">
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-magic mr-2 text-blue-600"></i>Añadir Libro desde Open Library
                </h3>
                <button onclick="closeAutoAddModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>

            <!-- Search Input -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Buscar por Título o Autor
                </label>
                <div class="relative">
                    <input type="text" id="autoSearchInput" placeholder="Don quijote, etc..."
                        class="w-full px-4 py-3 pl-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <i class="fas fa-search absolute left-4 top-4 text-gray-400"></i>
                    <div id="autoSearchLoader" class="hidden absolute right-4 top-3">
                        <i class="fas fa-spinner fa-spin text-blue-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Results -->
            <div id="autoSearchResults" class="max-h-96 overflow-y-auto">
                <p class="text-center text-gray-500 py-8">
                    <i class="fas fa-search text-4xl mb-2"></i><br>
                    Escribe al menos 3 caracteres para buscar
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div id="confirmModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-[60] confirm-modal-overlay" onclick="closeModalOnOutsideClick(event, 'confirmModal')">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full confirm-modal-content" onclick="event.stopPropagation()">
        <div class="p-6">
            <div class="flex items-center gap-4 mb-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-full bg-red-100 flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div>
                    <h3 id="confirmTitle" class="text-lg font-semibold text-gray-900">Confirmar eliminación</h3>
                    <p id="confirmMessage" class="text-sm text-gray-600 mt-1">¿Estás seguro de que quieres eliminar este elemento?</p>
                </div>
            </div>
            <div class="flex gap-3 mt-6">
                <button id="confirmCancelBtn" onclick="closeConfirmModal()" class="flex-1 px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold rounded-lg transition">
                    <i class="fas fa-times mr-2"></i>Cancelar
                </button>
                <button id="confirmDeleteBtn" onclick="confirmDelete()" class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg transition">
                    <i class="fas fa-trash mr-2"></i>Eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Notification Toast -->
<div id="notification" class="hidden fixed top-4 right-4 bg-white rounded-lg shadow-lg p-4 z-50 max-w-md">
    <div class="flex items-center">
        <i id="notifIcon" class="fas fa-check-circle text-2xl mr-3"></i>
        <p id="notifMessage" class="text-gray-800"></p>
    </div>
</div>
