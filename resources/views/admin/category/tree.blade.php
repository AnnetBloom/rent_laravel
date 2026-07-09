{{-- Обязательно оборачиваем всё в форму Orchid --}}
<form id="categories-tree-form" method="POST" action="{{ route('platform.categories') }}">
    @csrf 

    <div class="bg-white rounded shadow-sm p-4 text-black">
        <h3 class="mb-4">Управление структурой категорий</h3>
        
        @php
            if (!function_exists('renderCategoryTree')) {
                function renderCategoryTree($categories) {
                    echo '<ul class="list-group list-group-flush ps-4">';
                    foreach ($categories as $category) {
                        echo '<li class="list-group-item d-flex justify-content-between align-items-center">';
                        echo '<span>' . e($category->name) . ' <small class="text-muted">(' . e($category->slug) . ')</small></span>';
                        
                        // Кнопки управления
                        echo '<div class="btn-group btn-group-sm">';
                        
                        // Стрелочка ВВЕРХ: formaction указывает Orchid, какой метод вызвать на бэкенде
                        echo '<button type="submit" formaction="' . route('platform.categories', ['method' => 'moveUp', 'id' => $category->id]) . '" class="btn btn-outline-secondary">▲</button>';
                        
                        // Стрелочка ВНИЗ: вызывает метод moveDown
                        echo '<button type="submit" formaction="' . route('platform.categories', ['method' => 'moveDown', 'id' => $category->id]) . '" class="btn btn-outline-secondary">▼</button>';
                        
                        // Кнопка редактирования (обычная ссылка)
                        echo '<a href="' . route('platform.categories.edit', $category->id) . '" class="btn btn-outline-primary">✍️</a>';
                        
                        echo '</div>';
                        
                        echo '</li>';
                        
                        if ($category->children && $category->children->count() > 0) {
                            renderCategoryTree($category->children);
                        }
                    }
                    echo '</ul>';
                }
            }
        @endphp

        @if(isset($category_tree) && count($category_tree) > 0)
            {!! renderCategoryTree($category_tree) !!}
        @else
            <p class="text-muted">Категорий пока нет. Нажмите «Добавить категорию», чтобы создать первую.</p>
        @endif
    </div>
</form>