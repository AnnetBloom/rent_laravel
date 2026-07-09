<?php

namespace App\Orchid\Screens\Category;

use Orchid\Screen\Screen;
use App\Models\Category;
use Illuminate\Http\Request;
use Orchid\Screen\Actions\Link;
use Orchid\Support\Facades\Layout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class CategoryTreeScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'categories' => \App\Models\Category::defaultOrder()->get(),
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Дерево категорий (Drag & Drop)';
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
            Layout::view('admin.category.cascade'),
        ];
    }

    /**
     * Асинхронный AJAX метод обработки изменения структуры дерева
     */
    public function reorder(Request $request)
    {
        $treeData = $request->input('tree', []);

        Cache::lock('delete_tree_node', 30)->get(function() use ($treeData) {
            DB::transaction( function() use ($treeData) {                 
                 $this->updateNodeRelations($treeData, null);

                // update tree values
                //Category::fixTree(); - лучше перенести в фоновую задачу, не в транзиции
            });
        });       

        return response()->json([
            'success' => true,
            'message' => 'Структура успешно обновлена'
        ], 200);
    }

    /**
     * Рекурсивный метод для сохранения связей parent_id 
     */
    private function updateNodeRelations(array $nodes, ?int $parentId)
    {
        foreach ($nodes as $nodeData) {
            $category = Category::find($nodeData['id']);

            if ($category) {
                // Если вытащили в корень
                if ($parentId === null) {
                    if (!$category->isRoot()) {
                        $category->makeRoot()->save(); // Используем метод пакета aimeos
                    }
                } else {
                    // Если перенесли внутрь другой категории
                    if ($category->parent_id !== $parentId) {
                        $parentModel = Category::find($parentId);
                        if ($parentModel) {
                            $category->appendToNode($parentModel)->save(); // Используем метод пакета aimeos
                        }
                    }
                }

                // Идем глубже по дереву
                if (!empty($nodeData['children'])) {
                    $this->updateNodeRelations($nodeData['children'], $category->id);
                }
                /*// Обновляем родителя напрямую
                $category->parent_id = $parentId;
                $category->save();

                // Если у элемента есть перетащенные внутрь дети, обрабатываем их рекурсивно
                if (!empty($nodeData['children'])) {
                    $this->updateNodeRelations($nodeData['children'], $category->id);
                }*/
            }
        }
    }
}
