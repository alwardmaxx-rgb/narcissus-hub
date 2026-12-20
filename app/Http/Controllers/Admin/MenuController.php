<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        return view(\App\Support\StaffApp::view('admin.menu'), ['categories' => MenuCategory::orderBy('sort')->with('items')->get()]);
    }

    public function saveItem(Request $request, ?MenuItem $item = null)
    {
        $data = $request->validate([
            'menu_category_id' => 'required|exists:menu_categories,id',
            'name' => 'required|string|max:120',
            'name_en' => 'nullable|string|max:120',
            'price' => 'nullable|integer|min:0',
            'kcal' => 'nullable|integer|min:0',
            'available' => 'required|boolean',
        ]);
        $item ? $item->update($data) : MenuItem::create($data + ['sort' => 999]);

        return back()->with('ok', 'تم حفظ "'.$data['name'].'".');
    }

    /** Quick on/off from the list, e.g. when an item runs out. */
    public function toggle(MenuItem $item)
    {
        $item->update(['available' => ! $item->available]);

        return back()->with('ok', $item->name.': '.($item->available ? 'متوفر' : 'غير متوفر الآن'));
    }

    public function saveCategory(Request $request, ?MenuCategory $category = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'name_en' => 'nullable|string|max:80',
            'active' => 'required|boolean',
        ]);
        $category ? $category->update($data) : MenuCategory::create($data + ['sort' => (int) MenuCategory::max('sort') + 1]);

        return back()->with('ok', 'تم الحفظ.');
    }
}
