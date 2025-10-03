<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;

class PromoCodeController extends Controller
{
    public function index()
    {
        $codes = PromoCode::latest()->paginate(20);
        return view('admin.promocodes.index', compact('codes'));
    }

    public function create()
    {
        return view('admin.promocodes.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|unique:promo_codes,code',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:0',
            'course_id' => 'nullable|exists:courses,id',
            'expires_at' => 'nullable|date|after:today',
        ]);

        PromoCode::create($request->all());

        return redirect()->route('promocodes.index')
            ->with('success', 'تم إضافة الكود بنجاح');
    }

    public function edit(PromoCode $promocode)
    {
        return view('admin.promocodes.edit', compact('promocode'));
    }

    public function update(Request $request, PromoCode $promocode)
    {
        $request->validate([
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:0',
            'course_id' => 'nullable|exists:courses,id',
            'expires_at' => 'nullable|date|after:today',
        ]);

        $promocode->update($request->all());

        return redirect()->route('promocodes.index')
            ->with('success', 'تم تحديث الكود بنجاح');
    }

    public function destroy(PromoCode $promocode)
    {
        $promocode->delete();

        return redirect()->route('promocodes.index')
            ->with('success', 'تم حذف الكود بنجاح');
    }
}
