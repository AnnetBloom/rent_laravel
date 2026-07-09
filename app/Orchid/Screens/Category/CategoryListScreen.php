<?php

namespace App\Orchid\Screens\Category;

use Orchid\Screen\Screen;
use App\Models\Category;
use Orchid\Screen\Actions\Link;
use Orchid\Support\Facades\Toast;
use Orchid\Support\Facades\Layout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class CategoryListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'category_tree' => Category::defaultOrder()->get()->toTree(),
        ];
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
        ];
    }

    /**
     * The screen's layout elements.
     *
     * @return \Orchid\Screen\Layout[]|string[]
     */
    public function layout(): array
    {
        return [
            Layout::view('admin.category.tree'),
        ];
    }

    // Метод перемещения категории ВВЕРХ на её уровне
    public function moveUp(int $id)
    {
        Cache::lock('delete_tree_node', 30)->get(function() use ($id) {
            DB::transaction( function() use ($id) {                 
                $category = Category::findOrFail($id);
                $category->up(); // Автоматический пересчёт индексов базы данных пакетом Aimeos
            });
        });        

        Toast::info('Категория успешно поднята выше');
    }

    // Метод перемещения категории ВНИЗ на её уровне
    public function moveDown(int $id)
    {
        Cache::lock('delete_tree_node', 30)->get(function() use ($id) {
            DB::transaction( function() use ($id) {                 
                $category = Category::findOrFail($id);
                $category->down();
            });
        });        

        Toast::info('Категория успешно опущена ниже');
    }
}


