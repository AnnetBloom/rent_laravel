<div class="bg-white rounded shadow-sm p-4">
    <!-- Стили структуры дерева -->
    <style>
        .tree-list { list-style: none; padding-left: 25px; min-height: 20px; margin: 4px 0; border-radius: 4px; transition: all 0.2s ease; }
        .tree-list:first-child { padding-left: 0; }
        .tree-item { margin: 8px 0; background: #ffffff; border: 1px solid #d1d3e2; border-radius: 4px; position: relative; }
        .tree-handle { 
            padding: 12px 15px; 
            cursor: grab; 
            display: flex; 
            justify-content: space-between; /* Прижимает элементы к разным краям */
            align-items: center; 
            background: #f8f9fa; 
            user-select: none; 
        }
        .tree-handle:active { cursor: grabbing; }       

        /* Стили при перетаскивании (HTML5) */
        .tree-item.dragging { opacity: 0.4; border: 1px dashed #4e73df; }
        .tree-list.drag-over { background: rgba(78, 115, 223, 0.1) !important; border: 1px dashed #4e73df; }

        /* СТИЛИ ДЛЯ КНОПОК */
        .tree-actions {
            margin-left: auto; /* Жесткий предохранитель сдвига к правому краю */
        }
        .delete-tree-item-btn {
            padding: 4px 12px;
            font-size: 0.85rem;
            border-radius: 4px;
            transition: all 0.15s ease-in-out;
        }
        /* Небольшой интерактив для ссылки редактирования */
        .tree-actions a:hover {
            color: var(--bs-primary) !important;
            text-decoration: underline !important;
        }
    </style>

    <!-- Контейнер, куда JS выведет категории -->
    <div id="categories-native-tree"></div>

    <!-- Кнопка сохранения порядка -->
    <div class="mt-4 ">
        <button id="save-tree-btn" class="btn btn-primary">
            <i class="bs.check-circle me-2"></i>Сохранить структуру
        </button>
    </div>

    <script>
        (function() {
            // Данные категорий (из метода query)
            const rawCategories = {!! json_encode($categories) !!};

            function initNativeTree() {
                const container = document.getElementById('categories-native-tree');
                // Защита от повторного запуска
                if (!container || container.classList.contains('rendered')) return;
                // дерево сейчас будет создано
                container.classList.add('rendered');
                container.innerHTML = '';

                if (!rawCategories || rawCategories.length === 0) {
                    container.innerHTML = '<p class="text-muted">Категории не найдены.</p>';
                    return;
                }

                // Сборка иерархии в памяти JS

                // Создаем карту категорий по ID и массив корневых элементов
                const itemMap = {};
                // Массив корневых элементов (без родителя)
                const treeRoot = [];

                rawCategories.forEach(item => {
                    itemMap[item.id] = { ...item, children: [] };
                });

                rawCategories.forEach(item => {
                    const mappedItem = itemMap[item.id];
                    if (item.parent_id && itemMap[item.parent_id]) {
                        itemMap[item.parent_id].children.push(mappedItem);
                    } else {
                        treeRoot.push(mappedItem);
                    }
                });

                // Рекурсивная генерация HTML (Чистый HTML5 с атрибутом draggable)
                function generateHTML(nodes) {
                    const ul = document.createElement('ul');
                    ul.className = 'tree-list';

                    nodes.forEach(node => {
                        const li = document.createElement('li');
                        li.className = 'tree-item';
                        li.setAttribute('data-id', node.id);
                        li.setAttribute('draggable', 'true'); // Включаем родной Drag & Drop браузера

                        const editUrl = '{{ route("platform.categories.edit", ":id") }}'.replace(':id', node.id);

                        li.innerHTML = `
                            <div class="tree-handle">
                                 <span class="tree-title fw-bold text-dark">${node.name} <small class="text-muted">(${node.slug})</small></span>

                                <div class="tree-actions d-flex align-items-center gap-3">
                                    <a href="${editUrl}" class="btn btn-link btn-sm text-secondary p-0 text-decoration-none">Редактировать</a>
                                    <button class="btn btn-outline-danger btn-sm delete-tree-item-btn" data-id="${node.id}">
                                        <i class="bs.trash me-1"></i> Удалить
                                    </button>
                                </div>
                            </div>
                        `;

                        // Рекурсивно строим потомков
                        const childUl = generateHTML(node.children);
                        li.appendChild(childUl);
                        ul.appendChild(li);
                    });

                    return ul;
                }

                const rootUl = generateHTML(treeRoot);
                container.appendChild(rootUl);

                // Навешивание родных событий мыши HTML5
                let draggedItem = null;

                container.querySelectorAll('.tree-item').forEach(item => {
                    // Начало перетаскивания
                    item.addEventListener('dragstart', function(e) {
                        draggedItem = item;
                        item.classList.add('dragging');
                        e.stopPropagation(); // Защита от перетаскивания родителей вместе с детьми
                    });

                    // Конец перетаскивания
                    item.addEventListener('dragend', function(e) {
                        item.classList.remove('dragging');
                        draggedItem = null;
                        e.stopPropagation();
                    });
                });

                // События для списков-приемников 
                container.querySelectorAll('.tree-list').forEach(list => {
                    // Когда элемент проносится над списком
                    list.addEventListener('dragover', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        list.classList.add('drag-over');
                    });

                    // Когда уводим элемент со списка
                    list.addEventListener('dragleave', function(e) {
                        list.classList.remove('drag-over');
                    });

                    // Момент сброса элемента в список (Drop)
                    list.addEventListener('drop', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        list.classList.remove('drag-over');

                        if (draggedItem) {
                            // Проверка: нельзя сбросить родителя в своего собственного ребенка
                            if (draggedItem.contains(list)) {
                                alert('Нельзя переместить категорию внутрь самой себя!');
                                return;
                            }
                            list.appendChild(draggedItem);
                        }
                    });
                });
            }

            // Функция сборки дерева обратно в JSON массив
            function buildTreeJSON(ul) {
                const items = [];
                ul.querySelectorAll(':scope > .tree-item').forEach(li => {
                    const item = { id: li.getAttribute('data-id') };
                    const subUl = li.querySelector(':scope > .tree-list');
                    if (subUl && subUl.querySelector('.tree-item')) {
                        item.children = buildTreeJSON(subUl);
                    }
                    items.push(item);
                });
                return items;
            }

            // Навешивание события на кнопку сохранения
            function bindSaveButton() {
                const saveBtn = document.getElementById('save-tree-btn');
                if (!saveBtn || saveBtn.classList.contains('click-bound')) return;
                saveBtn.classList.add('click-bound');

                saveBtn.addEventListener('click', function () {
                    const rootUl = document.querySelector('#categories-native-tree > .tree-list');
                    if (!rootUl) return;

                    const treeData = buildTreeJSON(rootUl);

                    // Активируем прелоадер: блокируем кнопку и меняем текст
                    const originalHtml = saveBtn.innerHTML;
                    saveBtn.setAttribute('disabled', 'true');
                    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Сохранение...';

                    window.axios.post('{{ route("platform.categories.reorder") }}', {
                        tree: treeData
                    })
                    .then(response => {
                        alert('Структура сохранена!');                       
                    })
                    .catch(error => {
                        console.error(error);
                        alert('Произошла ошибка при сохранении.');
                    })
                    .then(() => {
                        // Этот блок выполнится всегда (и при успехе, и при ошибке)
                        // Возвращаем кнопку в исходное состояние и останавливаем прелоадер
                        saveBtn.removeAttribute('disabled');
                        saveBtn.innerHTML = originalHtml;
                    });
                });
            }

            // Кнопка удаления категории (и всех её подкатегорий)
            function bindDeleteButton() {
                const treeRoot = document.getElementById('categories-native-tree');
                // Проверка, чтобы не навешивать событие дважды
                if (!treeRoot || treeRoot.classList.contains('delete-bound')) return;
                treeRoot.classList.add('delete-bound');

                treeRoot.addEventListener('click', function (e) {
                    // Проверяем, кликнул ли пользователь именно по кнопке удаления (или по иконке внутри неё)
                    const deleteBtn = e.target.closest('.delete-tree-item-btn');
                    if (!deleteBtn) return;

                    const itemId = deleteBtn.getAttribute('data-id');
                    const itemElement = deleteBtn.closest('.tree-item'); // HTML-контейнер всей ветки категории

                    if (!confirm('Вы уверены? Это действие удалит выбранную категорию и ВСЕ её подкатегории!')) {
                        return;
                    }

                    // Визуально блокируем кнопку на время AJAX-запроса
                    const originalHtml = deleteBtn.innerHTML;
                    deleteBtn.setAttribute('disabled', 'true');
                    deleteBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';

                    window.axios.post('{{ route("platform.categories.delete") }}', {
                        id: itemId
                    })
                    .then(response => {
                        // Если сервер успешно удалил запись, удаляем HTML-элемент из DOM дерева
                        if (itemElement) {
                            itemElement.remove();
                        }

                        if (window.platform && typeof window.platform.alert === 'function') {
                            window.platform.alert('Удалено', 'Категория успешно удалена!', 'success');
                        } else {
                            alert('Удалено!');
                        }
                    })
                    .catch(error => {
                        console.error(error);
                        // Разблокируем кнопку в случае ошибки
                        deleteBtn.removeAttribute('disabled');
                        deleteBtn.innerHTML = originalHtml;

                        let errorMsg = 'Не удалось удалить категорию.';
                        if (error.response && error.response.status === 423) {
                            errorMsg = 'Дерево занято другим процессом. Попробуйте еще раз.';
                         } else if (error.response.status === 400 && error.response.data.message) {
                            // Выводим точное сообщение 
                            errorMsg = error.response.data.message;
                        }

                        if (window.platform && typeof window.platform.alert === 'function') {
                            window.platform.alert('Ошибка', errorMsg, 'danger');
                        } else {
                            alert(errorMsg);
                        }
                    });
                });
            }

            function startAll() {
                const container = document.getElementById('categories-native-tree');
                if (container) container.classList.remove('rendered');
                initNativeTree();
                bindSaveButton();
                bindDeleteButton();
            }

            // Интеграция с Turbo-загрузкой Laravel Orchid
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', startAll);
            } else {
                startAll();
            }
            document.addEventListener('turbo:load', startAll);
        })();
    </script>
</div>
