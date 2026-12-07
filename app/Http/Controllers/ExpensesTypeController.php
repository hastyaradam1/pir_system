<?php

namespace App\Http\Controllers;

use App\Models\ExpensesType;
use Illuminate\Http\Request;

class ExpensesTypeController extends Controller
{


     public function storeExpenseType(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
        ], [
            'name.required' => 'ناوی جۆری خەرجی پێویستە',
        ]);

        ExpensesType::create([
            'department_id' => session('selected_department_id'),
            'name' => $request->name,
        ]);

        return redirect()->route('expenses.create')->with('success', 'جۆری خەرجی ' . $request->name . ' دروستکرا');
    }

    // Update existing expense type
    public function updateExpenseType(Request $request, $id)
    {
        $request->validate([
            'name' => "required|string|exists:expenses_types,name,$id",
        ], [
            'name.required' => 'ناوی جۆری خەرجی پێویستە',
        ]);

        $type = ExpensesType::findOrFail($id);
        $type->update([
            'department_id' => session('selected_department_id'),
            'name' => $request->name,
        ]);

        return redirect()->route('expenses.create')->with('success', 'جۆری خەرجی نوێکرایەوە');
    }

    // Delete expense type
    public function destroyExpenseType($id)
    {
        $type = ExpensesType::findOrFail($id);

        // Optional: Prevent deletion if type has expenses
        if ($type->expenses()->count() > 0) {
            return redirect()->route('expenses.create')->with(['error' => 'ناتوانرێت جۆری خەرجی بسڕدرێتەوە چونکە خەرجی هەیە']);
        }

        $type->delete();
        return redirect()->route('expenses.create')->with('success', 'جۆری خەرجی ' . $type->name . ' سڕایەوە');
    }
}
