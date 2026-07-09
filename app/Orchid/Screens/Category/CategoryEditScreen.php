<?php

namespace App\Orchid\Screens\Category;

use Orchid\Screen\Screen;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Select;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class CategoryEditScreen extends Screen
{

    public $category;

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(?Category $category = null): array
    {
        // Ключ 'category' связывает модель с префиксом полей 'category.name' в layout()
        return ['category' => $category];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(?Category $category = null): ?string
    {
        return $category && $category->exists ? 'Редактирование категории' : 'Добавление категории';
    }

    /**
     * The screen's action buttons.
     *
     * @return \Orchid\Screen\Action[]
     */
    public function commandBar(): array
    {
        return [
            Button::make('Сохранить')
                ->icon('bs.check-circle')
                ->method('save'),
        ];
    }

    /**
     * The screen's layout elements.
     *
     * @return \Orchid\Screen\Layout[]|string[]
     */
    public function layout(?Category $category = null): array
    {
        return [
            Layout::rows([
                Input::make('category.name')
                    ->title('Название категории')
                    ->placeholder('Введите название категории')
                    ->required(),

                Select::make('category.parent_id')
                    ->title('Родительская категория')
                    ->options(function () use ($category) {
                        $query = Category::defaultOrder();

                        // Если мы редактируем категорию, исключаем её саму и её потомков из списка выбора
                        if ($category && $category->exists) {
                            $query->whereNotDescendantOf($category)->where('id', '<>', $category->id);
                        }

                        return $query->get()->toFlatTree()->pluck('name', 'id')->toArray();
                    })
                    ->empty('Корневая директория (нет родителя)'),

            ]),
        ];
    }

    public function save(Request $request, ?Category $category = null)
    {
        $request->validate([
            'category.name'      => 'required|string|max:255',
            'category.parent_id' => 'nullable|integer',
        ]);

        // Создаем экземпляр, если категории еще нет в базе
        if ($category === null || !$category->exists) {
            $category = new Category();
        }

        // Получаем данные из формы
        $data = $request->input('category');

        // Логика сохранения для NestedSet
        $category->name = $data['name'];

        //Cache::lock('delete_tree_node', 30)->get(function() use ($category) {
            //DB::transaction( function() use ($category) {                 
                // Проверяем, изменился ли родитель или категория создается с нуля
                if (empty($data['parent_id'])) {
                    // Если родитель не выбран — делаем категорию корневой
                    $category->makeRoot();
                } else {
                    // Если родитель выбран — привязываем к нему
                    $category->parent_id = $data['parent_id'];
                }

                // Сохраняем модель через NestedSet (он сам пересчитает дерево)
                $category->save();
           // });
       // });

        

        Toast::info('Категория успешно сохранена в дереве!');

        return redirect()->route('platform.categories.edit', $category->id);
    }


    
}
