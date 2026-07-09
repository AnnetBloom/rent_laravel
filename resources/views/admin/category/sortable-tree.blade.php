<div data-controller="sortable-tree" data-tree-nodes="{{ json_encode($nodes) }}" class="mb-3">
    <label class="form-label font-weight-bold d-block mb-3 text-secondary">Можно менять порядок и вложенность, перетаскивая категории</label>
    
    <!-- Контейнер для дерева -->
    <div data-sortable-tree-target="container"></div>
    
    <!-- Скрытое поле для отправки в базу -->
    <input type="hidden" 
           name="{{ $name }}" 
           data-sortable-tree-target="input" 
           value="{{ json_encode($nodes) }}">
</div>

<style>
    /* Настройка базовых параметров и кастомных CSS-свойств автора */
    .my-tree {
        --st-label-height: 3.4rem;
        --st-subnodes-padding-left: 2.5rem;
        --st-collapse-icon-width: 1.5rem;
        --st-collapse-icon-height: 3.4rem;
        --st-collapse-icon-size: 0.8rem;
        
        --line-color: #cbd5e1; /* Цвет линий связи (slate-300) */
        
        display: flex;
        flex-direction: column;
        margin: 1rem 0;
        padding-left: var(--st-collapse-icon-width); 
        list-style: none;
    }

    .my-tree__node {
        list-style: none;
        position: relative;
    }

    /* Обертка (Включает стрелочку слева и саму плашку) */
    .my-tree__label {
        display: flex;
        align-items: center;
        position: relative;
        min-height: var(--st-label-height);
        margin-bottom: 6px;
    }

    /* Позиционирование иконки-стрелочки снаружи рамки */
    .my-tree__collapse {
        position: absolute;
        left: calc(var(--st-collapse-icon-width) * -1);
        width: var(--st-collapse-icon-width);
        height: var(--st-label-height);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 10;
    }

    /* Сама белая плашка категории (Светлая тема Orchid) */
    .my-tree__label .tree-node-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 16px;
        width: 100%;
        height: var(--st-label-height);
        border: 1px solid #dee2e6;
        border-radius: 6px;
        color: #212529;
        background-color: #ffffff;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease-in-out;
        cursor: grab;
        font-weight: 500;
    }

    /* Эффект наведения  */
    .my-tree__label:hover .tree-node-content {
        color: #4e73df;
        background-color: #f8f9fc;
        border-color: #4e73df;
    }

    /* СТИЛИ СОСТОЯНИЙ ИЗ ДОКУМЕНТАЦИИ АВТОРА */

    /* 1. Элемент в процессе перетаскивания (становится пунктирным) */
    .my-tree__node--dragging .my-tree__label .tree-node-content {
        border-style: dashed !important;
        border-color: #4e73df !important;
        background-color: #f8f9fc !important;
        opacity: 0.6;
    }

    /* 2. Подсветка, когда мы заносим категорию внутрь другой категории */
    .my-tree__node--drop-inside > .my-tree__label .tree-node-content {
        z-index: 3;
        color: #4e73df !important;
        background-color: #eaecf4 !important;
        border-color: #4e73df !important;
    }

    /* ЛИНИИ СВЯЗИ ВЛОЖЕННОСТИ */
    .my-tree__subnodes {
        padding-left: var(--st-subnodes-padding-left) !important;
        position: relative;
        list-style: none;
    }

    /* Вертикальная направляющая линия */
    .my-tree__subnodes > .my-tree__node:not(:last-child)::before {
        content: '';
        position: absolute;
        left: calc((var(--st-subnodes-padding-left) / -2) - (var(--st-collapse-icon-width) / 2));
        top: 0;
        height: 100%;
        border-left: 2px solid var(--line-color);
        z-index: 1;
    }

    /* Горизонтальный соединительный уголок */
    .my-tree__subnodes > .my-tree__node::after {
        content: '';
        position: absolute;
        left: calc((var(--st-subnodes-padding-left) / -2) - (var(--st-collapse-icon-width) / 2));
        top: 0;
        width: calc((var(--st-subnodes-padding-left) / 2) + (var(--st-collapse-icon-width) / 2));
        height: calc(var(--st-label-height) / 2); 
        border-left: 2px solid var(--line-color);
        border-bottom: 2px solid var(--line-color);
        border-bottom-left-radius: 6px;
        z-index: 1;
    }

    /* Стилизация текста кастомной иконки стрелочки */
    .my-icon {
        font-size: 9px;
        color: #94a3b8;
        user-select: none;
    }

    /* Стили для контейнера названия (чтобы текст не слипался с кнопкой) */
    .tree-node-title {
        flex-grow: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding-right: 15px;
    }

    /* Кнопка карандаша */
    .tree-node-edit-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 4px;
        color: #6c757d;
        background-color: #f8f9fa;
        border: 1px solid #ced4da;
        transition: all 0.2s ease-in-out;
        cursor: pointer;
        z-index: 99; /* Помещаем поверх событий перетаскивания */
    }
    /* Эффект при наведении на карандаш */
    .tree-node-edit-btn:hover {
        color: #ffffff !important;
        background-color: #4e73df; /* Фирменный синий */
        border-color: #4e73df;
        transform: scale(1.05);
    }

    /* Изменяем курсор на дефолтный при наведении на саму кнопку редактирования */
    .tree-node-edit-btn *, .tree-node-delete-btn * {
        cursor: pointer;
    }

    /* Отключаем кнопку во время перетаскивания всей карточки */
    .my-tree__node--dragging .tree-node-edit-btn {
        pointer-events: none;
        opacity: 0.4;
    }

    /* Кнопка удаления */
    .tree-node-delete-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 4px;
        color: #dc3545;
        background-color: #f8f9fa;
        border: 1px solid #010c16;
        transition: all 0.2s ease-in-out;
        cursor: pointer;
        z-index: 99;
    }

    /* Эффект при наведении на корзину */
    .tree-node-delete-btn:hover {
        color: #ffffff !important;
        background-color: #dc3545; /* Красный */
        border-color: #dc3545;
        transform: scale(1.05);
    }

</style>
