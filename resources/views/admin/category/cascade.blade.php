<div class="bg-white rounded shadow-sm p-4">
    <!-- Стили структуры дерева -->
    <style>
        .tree-list { list-style: none; padding-left: 25px; min-height: 20px; margin: 4px 0; border-radius: 4px; transition: all 0.2s ease; }
        .tree-list:first-child { padding-left: 0; }
        .tree-item { margin: 8px 0; background: #ffffff; border: 1px solid #d1d3e2; border-radius: 4px; position: relative; }
        .tree-handle { padding: 12px 15px; cursor: grab; display: flex; justify-content: space-between; align-items: center; background: #f8f9fa; border-bottom: 1px solid #e3e6f0; user-select: none; }
        .tree-handle:active { cursor: grabbing; }
        
        /* Стили при перетаскивании (HTML5) */
        .tree-item.dragging { opacity: 0.4; border: 1px dashed #4e73df; }
        .tree-list.drag-over { background: rgba(78, 115, 223, 0.1) !important; border: 1px dashed #4e73df; }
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
            // Данные категорий из PHP (из метода query)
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

                // 1. Сборка иерархии в памяти JS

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

                // 2. Рекурсивная генерация HTML (Чистый HTML5 с атрибутом draggable)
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
                                <span><i class="bs.list me-2"></i>${node.name}</span>
                                <a href="${editUrl}" class="btn btn-link btn-sm p-0" data-turbo="false">Редактировать</a>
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

                // 3. Навешивание родных событий мыши HTML5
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

                    // 1. Активируем прелоадер: блокируем кнопку и меняем текст
                    const originalHtml = saveBtn.innerHTML;
                    saveBtn.setAttribute('disabled', 'true');
                    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Сохранение...';

                    window.axios.post('{{ route("platform.categories.reorder") }}', {
                        tree: treeData
                    })
                    .then(response => {
                        // 2. Выводим встроенный Toast от Laravel Orchid
                        if (window.platform && typeof window.platform.alert === 'function') {
                            // Параметры: (Заголовок, Текст, Тип уведомления)
                            // Типы могут быть: 'success', 'info', 'warning', 'danger'
                            window.platform.alert('Обновлено', 'Структура категорий успешно сохранена!', 'success');
                        } else {
                            alert('Структура сохранена!');
                        }
                    })
                    .catch(error => {
                        console.error(error);
                        // Выводим Toast об ошибке
                        if (window.platform && typeof window.platform.alert === 'function') {
                            window.platform.alert('Ошибка', 'Не удалось сохранить структуру категорий.', 'danger');
                        } else {
                            alert('Произошла ошибка при сохранении.');
                        }
                    })
                    .then(() => {
                        // 3. Этот блок выполнится ВСЕГДА (и при успехе, и при ошибке)
                        // Возвращаем кнопку в исходное состояние и останавливаем прелоадер
                        saveBtn.removeAttribute('disabled');
                        saveBtn.innerHTML = originalHtml;
                    });
                });
            }


            function startAll() {
                const container = document.getElementById('categories-native-tree');
                if (container) container.classList.remove('rendered');
                initNativeTree();
                bindSaveButton();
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
