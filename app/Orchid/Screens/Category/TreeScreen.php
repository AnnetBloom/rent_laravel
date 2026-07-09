<?php

namespace App\Orchid\Screens\Category;

use Orchid\Screen\Screen;
use Orchid\Support\Facades\Layout;
use Orchid\Screen\Actions\Button;
use Illuminate\Http\Request;
use App\Models\Category;
use Orchid\Support\Facades\Alert;
use Orchid\Screen\Actions\Link;
use Orchid\Support\Facades\Toast;

class TreeScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        // Получаем все категории в правильном для NestedSet иерархическом порядке
        $nodes = Category::defaultOrder()->get()->toTree();

        // Преобразуем коллекцию в формат, который требует sortable-tree
        $formattedTree = $this->formatForSortableTree($nodes);

        return [
            'nodes' => $formattedTree,
            'name'  => 'tree_output',
        ];
    }


   
    private function formatForSortableTree($nodes)
    {
        return $nodes->map(function ($node) {
            // Ссылка на редактирование категории (откроет экран CategoryEditScreen)
            $editUrl = route('platform.categories.edit', $node->id);

            // URL для удаления. Отправляем запрос на ТЕКУЩИЙ роут экрана дерева
            // Передаем параметр _call (имя метода в PHP) и id удаляемой ноды
            $deleteUrl = route(request()->route()->getName(), [
                '_call' => 'destroy',
                'id'    => $node->id
            ]);

            $html = '<div class="tree-node-content d-flex align-items-center justify-content-between w-100">';
            $html .= '<span class="tree-node-title fw-bold">' . e($node->name) . '</span>';
            $html .= '<div class="tree-node-actions d-flex align-items-center">';

            // 1. Кнопка редактирования (Карандаш)
            $html .= '<a href="' . $editUrl . '" class="tree-node-edit-btn me-2" title="Редактировать" draggable="false">';
            $html .= '<svg xmlns="http://w3.org" width="14" height="14" fill="currentColor" class="text-secondary" viewBox="0 0 16 16">';
            $html .= '<path d="M12.854.146a.5.5 0 0 0-.707 0L10.5 1.793 14.207 5.5l1.647-1.646a.5.5 0 0 0 0-.708zm.646 6.061L9.793 2.5 3.293 9H3.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.207zm-7.468 7.468A.5.5 0 0 1 6 13.5V13h-.5a.5.5 0 0 1-.5-.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.5-.5V10h-.5a.5.5 0 0 1-.175-.032l-.179.178a.5.5 0 0 0-.11.168l-2 5a.5.5 0 0 0 .65.65l5-2a.5.5 0 0 0 .168-.11z"/>';
            $html .= '</svg>';
            $html .= '</a>';

            // Кнопка удаления (Корзина) 
            $html .= '<button type="button" class="tree-node-delete-btn btn btn-link p-0 border-0"  data-id="' . $node->id . '" title="Удалить" draggable="false">';
            $html .= '<svg xmlns="http://w3.org" width="14" height="14" fill="currentColor" class="text-danger" viewBox="0 0 16 16">';
            $html .= '<path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z"/>';
            $html .= '<path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z"/>';
            $html .= '</svg>';
            $html .= '</button>';


            $html .= '</div>';
            $html .= '</div>';

            return [
                'data' => [
                    'id'    => $node->id,
                    'title' => $html,
                ],
                'nodes' => $node->children->isNotEmpty()
                    ? $this->formatForSortableTree($node->children)
                    : []
            ];
        })->toArray();
    }



    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Управление категориями';
    }

    /**
     * The screen's action buttons.
     *
     * @return \Orchid\Screen\Action[]
     */
    public function commandBar(): iterable
    {
        return [
            Link::make('Добавить категорию')
                ->icon('bs.plus-circle')
                ->route('platform.categories.create'),

            Button::make('Сохранить порядок')
                ->icon('bs.check-circle')
                ->method('saveOrder')
        ];
    }

    /**
     * The screen's layout elements.
     *
     * @return \Orchid\Screen\Layout[]|string[]
     */
    public function layout(): iterable
    {
        return [
            Layout::view('admin.category.sortable-tree')
        ];
    }



    public function saveOrder(Request $request)
    {
        $rawTree = $request->input('tree_output');

        if (empty($rawTree)) {
            Alert::warning('Дерево пустое.');
            return;
        }

        // Декодируем входящий JSON от sortable-tree
        $incomingData = json_decode($rawTree, true);

        if (!is_array($incomingData)) {
            Alert::error('Ошибка обработки данных дерева.');
            return;
        }

        // Приводим структуру к формату, который понимает rebuildTree (ключ 'children' вместо 'nodes')
        $nestedSetData = $this->convertToNestedSetFormat($incomingData);

        // перестраиваем все дерево в базе данных за один вызов
        // Второй параметр false означает не удалять из БД категории, которых нет в этом JSON
        Category::rebuildTree($nestedSetData, false);

        //$nestedSetData is an array of nodes:
        /*$nestedSetData = [
            [ 'id' => 1, 'name' => 'foo', 'children' => [ ... ] ],
            [ 'name' => 'bar' ],
        ];*/

        Alert::success('Порядок и вложенность категорий успешно сохранены!');
    }

    /**
     * Подготавливаем данные для сохранения: меняем ключ 'nodes' на 'children' для NestedSet 
     */
    /*
    Массив который приходит от sortable-tree выглядит примерно так:

    array:5 [▼ // app/Orchid/Screens/Category/TreeScreen.php:124
    0 => array:3 [▼
        "element" => array:6 [▼
        "_id" => "LXCnUaencboNwS72igQ1f"
        "_data" => array:2 [▼
            "id" => 1
            "title" => "Электроника"
        ]
        "_icons" => array:2 [▶]
        "_label" => []
        "_nodes" => []
        "_collapseButton" => []
        ]
        "id" => "LXCnUaencboNwS72igQ1f"
        "subnodes" => array:1 [▼
        0 => array:3 [▼
            "element" => array:6 [▼
            "_id" => "XXHdOWHUzlJ8_nWUnCNxb"
            "_data" => array:2 [▼
                "id" => 2
                "title" => "Смартфоны"
            ]
            "_icons" => array:2 [▶]
            "_label" => []
            "_nodes" => []
            "_collapseButton" => []
            ]
            "id" => "XXHdOWHUzlJ8_nWUnCNxb"
            "subnodes" => []
        ]
        ]
    ] */
    private function convertToNestedSetFormat(array $nodes): array
    {
        $result = [];
        foreach ($nodes as $node) {
            $id = null;

            if (isset($node['element']['_data']['id'])) {
                $id = $node['element']['_data']['id'];
            }

            if ((int)$id > 0) {
                $formatted = [
                    'id' => (int) $id,
                ];

                // Рекурсивно собираем подноды
                $children = $node['subnodes'];

                if (!empty($children) && is_array($children)) {
                    $formatted['children'] = $this->convertToNestedSetFormat($children);
                }

                $result[] = $formatted;
            }
        }

        return $result;
    }


}
