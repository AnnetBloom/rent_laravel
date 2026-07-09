// Импортируем саму библиотеку и её стили из node_modules
import SortableTree from 'sortable-tree';
import 'sortable-tree/dist/sortable-tree.css';

export default class extends window.Controller {
    // Определяем таргеты (в примере Orchid это были name и output)
    static get targets() {
        return ["container", "input"]
    }

    connect() {    
        // Читаем данные, которые Laravel передаст в HTML-атрибут
        const initialNodes = JSON.parse(this.element.dataset.treeNodes || '[]');

        if (typeof SortableTree === 'undefined') return;

        // Очищаем старое дерево из кэша Turbo перед рендером нового
        this.containerTarget.innerHTML = '';

        // Запускаем библиотеку на нашем контейнере
        this.tree = new SortableTree({
            nodes: initialNodes,
            element: this.containerTarget, // data-sortable-tree-target="container"
            // Отключаем блокировку, чтобы разрешить несколько корней
            lockRootLevel: false,
            initCollapseLevel: 2,

            icons: {
                // Используем стандартные стрелочки-треугольники
                collapsed: '<span class="my-icon">▶</span>',
                open: '<span class="my-icon">▼</span>',
            },

            // Передаем полный список классов состояний для CSS-анимаций перетаскивания
            styles: {
                tree: 'my-tree',
                node: 'my-tree__node',
                nodeHover: 'my-tree__node--hover',
                nodeDragging: 'my-tree__node--dragging',
                nodeDropBefore: 'my-tree__node--drop-before',
                nodeDropInside: 'my-tree__node--drop-inside',
                nodeDropAfter: 'my-tree__node--drop-after',
                label: 'my-tree__label',
                subnodes: 'my-tree__subnodes',
                collapse: 'my-tree__collapse',
            },

            // Функция рендеринга текста внутри рамки
            /*renderLabel: (data) => {
                return `<span>${data.title}</span>`;
            },*/

            // Разрешаем плагину выводить HTML-код ссылки и SVG напрямую
            renderLabel: (node) => node.title,

            // При каждом переносе кодируем структуру в JSON для Laravel , обновляем скрытое поле
            onChange: async ({ nodes }) => {
                this.inputTarget.value = JSON.stringify(nodes);
            },

            onClick: async (event, node) => {
                const deleteBtn = event.target.closest('.tree-node-delete-btn');
                
                if (deleteBtn) {
                    event.stopPropagation(); 
                    
                    const categoryId = deleteBtn.dataset.id;  

                    if (confirm('Вы уверены? Это удалит категорию и всех её детей!')) {

                        const csrfToken = document.getElementById('csrf_token')?.getAttribute('content');

                        try {
                            const response = await fetch(`/admin/categories/api/${categoryId}/delete`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            });

                            const result = await response.json();

                            if (response.ok && result.success) {
                                node.remove(); // удаляем ветку с экрана
                                
                                // Синхронизируем скрытое поле структуры дерева
                                if (this.tree && this.inputTarget) {
                                    this.inputTarget.value = JSON.stringify(this.tree.nodes);
                                }
                                alert(result.message);
                                
                            } else {
                                alert(result.message || 'Ошибка при удалении.');
                            }
                        } catch (error) {
                            console.error('Ошибка AJAX:', error);
                            alert('Критическая ошибка сети.');
                        }
                    }
                }
            },

        });        
    }

    disconnect() {
        if (this.tree) {
            // Метод destroy() для очистки памяти  
            this.tree.destroy();
        }
    }
}
