<?php

namespace App\Orchid\Screens\Category;

use Orchid\Screen\Screen;
use App\Models\Category;
use Illuminate\Http\Request;
use Orchid\Screen\Actions\Link;
use Orchid\Support\Facades\Layout;
use Illuminate\Support\Str; 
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
    /*
        [
        { "id": "1", "children": [ { "id": "3" } ] },
        { "id": "2" }
        ]
    */
    public function reorder(Request $request)
    {
        $request->validate([
            'tree' => 'required|array',
        ]);

        $treeData = $request->input('tree', []);
        //dd($treeData);

        try {
            // Создаем замок на 30 секунд. Ключ должен быть уникальным для дерева категорий.
            // Если кто-то еще нажмет "Сохранить", его запрос подождет или вернет ошибку, не ломая базу.
            $result = Cache::lock('categories_tree_rebuild_lock', 30)->get(function () use ($treeData) {

                // Внутри замка открываем транзакцию БД
                return DB::transaction(function () use ($treeData) {

                    // Выполняем перестроение. Вторым аргументом передаем false,
                    // чтобы случайно не удалить категории, которых не было на экране.
                    Category::rebuildTree($treeData, false);

                    return true;
                });
            });

            // Если замок не удалось получить (например, кто-то уже сохраняет дерево прямо сейчас)
            if (!$result) {
                return response()->json([
                    'success' => false,
                    'message' => 'Дерево категорий сейчас редактируется другим пользователем. Попробуйте позже.'
                ], 423); // 423 Locked
            }

            return response()->json([
                'success' => true,
                'message' => 'Структура успешно обновлена'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при обновлении структуры: ' . $e->getMessage()
            ], 500);
        }
    }


    public function delete(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:categories,id', 
        ]);

        try {
            $result = Cache::lock('categories_tree_rebuild_lock', 30)->get(function () use ($request) {

                return DB::transaction(function () use ($request) {
                    $category = Category::findOrFail($request->id);

                    /*// TODO Проверка на товары (в будущем )
                    //  Получаем ID самой категории и всех её потомков
                    // Метод pluck('id') соберет их в массив [5, 6, 7...]
                    $categoryIds = $category->descendants()->pluck('id')->push($category->id);
                    
                    // Проверяем, есть ли товары, привязанные к любой из этих категорий
                    $hasProducts = Product::whereIn('category_id', $categoryIds)->exists();
                    
                    if ($hasProducts) {                       
                        throw new \Exception('Нельзя удалить категорию, так как в ней или её подкатегориях содержатся товары.');
                    }*/

                    // Пакет автоматически удалит эту категорию, 
                    // всех её потомков и пересчитает дерево
                    $category->delete();

                    return true;
                });
            });

            if (!$result) {
                return response()->json([
                    'success' => false,
                    'message' => 'Дерево категорий заблокировано. Попробуйте позже.'
                ], 423);
            }

            return response()->json([
                'success' => true,
                'message' => 'Категория и её подкатегории успешно удалены.'
            ]);
        } catch (\Exception $e) {
            logger()->error('Ошибка при удалении категории: ' . $e->getMessage());

             return response()->json([
                'success' => false,
                'message' => 'Не удалось удалить категорию: ' . $e->getMessage()
            ], 400); // 400 Bad Request
        }
    }


    /*public function reorder(Request $request)
    {
        $treeData = $request->input('tree', []);

        Cache::lock('delete_tree_node', 30)->get(function() use ($treeData) {
            DB::transaction( function() use ($treeData) {                 
                 $this->updateNodeRelations($treeData, null);

                // update tree values
                //Category::fixTree(); 
            });
        });       

        return response()->json([
            'success' => true,
            'message' => 'Структура успешно обновлена'
        ], 200);
    }*/

    /**
     * Рекурсивный метод для сохранения связей parent_id 
     */
    /*private function updateNodeRelations(array $nodes, ?int $parentId)
    {
        foreach ($nodes as $nodeData) {
            $category = Category::find($nodeData['id']);

            if ($category) {
                // Если вытащили в корень
                if ($parentId === null) {
                    if (!$category->isRoot()) {
                        $category->makeRoot()->save(); 
                    }
                } else {
                    // Если перенесли внутрь другой категории
                    if ($category->parent_id !== $parentId) {
                        $parentModel = Category::find($parentId);
                        if ($parentModel) {
                            $category->appendToNode($parentModel)->save(); 
                        }
                    }
                }

                // Идем глубже по дереву
                if (!empty($nodeData['children'])) {
                    $this->updateNodeRelations($nodeData['children'], $category->id);
                }
            }
        }
    }*/
}
