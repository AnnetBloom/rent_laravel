<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class CategoryApiController extends Controller
{
     public function destroy($id)
    {
        //  Находим категорию по ID как Eloquent модель
        $category = Category::find($id);

        if (!$category) {
            return response()->json([
                'success' => false, 
                'message' => 'Категория не найдена.'
            ], 404);
        }

        // TODO: Проверяем связанные товары
       /* if ($category->products()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Нельзя удалить категорию, к ней привязаны товары!'
            ], 400);
        }*/

        // Пакет aimeos/nestedset автоматически 
        // удалит саму модель, всех её детей и пересчитает индексы дерева
        Cache::lock('delete_tree_node', 30)->get(function() use ($category) {
            DB::transaction( function() use ($category) {                 
                $category->delete();
            });
        });
        

        // Возвращаем успешный JSON-ответ
        return response()->json([
            'success' => true,
            'message' => 'Категория и все её подкатегории успешно удалены.'
        ]);
    }
}
