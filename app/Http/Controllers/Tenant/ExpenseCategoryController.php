<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ExpenseCategoryController extends Controller
{
    public function index()
    {
        return Inertia::render('Tenant/Expenses/Categories', [
            'categories' => ExpenseCategory::withCount('expenses')
                ->withSum('expenses as total_spent', 'amount')
                ->latest()
                ->get()
        ]);
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:expense_categories,name',
            'type' => 'required|in:vehicle,driver,office',
        ]);

        ExpenseCategory::create($data);
        return back()->with('success', 'تم إضافة التصنيف بنجاح');
        
    }

    public function destroy($id) // جرب تمرير الـ ID يدوياً بدل الموديل لقطع الشك
{
    // 1. جلب العنصر يدوياً للتأكد من وجوده
    $category = ExpenseCategory::find($id);

    if (!$category) {
        return back()->with('error', 'التصنيف غير موجود!');
    }
    if ($category->expenses()->exists()) {
        return back()->with('error', 'لا يمكن حذف تصنيف مرتبط بمصاريف');
    }
    $status = $category->delete();
    return back()->with('success', 'تم الحذف فعلياً');
}
}
