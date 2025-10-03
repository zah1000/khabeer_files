<?php


namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class CacheController extends Controller
{
    /** مسح كل كاش التطبيق */
    public function flushAll()
    {
        // يمسح كاش التطبيق (Redis/Memcached/ملفات...)
        Cache::flush();

        // (اختياري) مسح كاش الإعدادات/الراوتات/الڤيو
        // Artisan::call('config:clear');
        // Artisan::call('route:clear');
        // Artisan::call('view:clear');

        return back()->with('message', 'تم مسح الكاش بالكامل بنجاح.');
    }

    /** (اختياري) مسح كاش الكتالوج فقط إذا كنت تستخدم Cache::tags('catalog') */
    public function flushCatalog()
    {
        try {
            Cache::tags(['catalog'])->flush();
            return back()->with('message', 'تم تحديث كاش الكتالوج.');
        } catch (\Throwable $e) {
            // لو المتجر الحالي لا يدعم Tags (مثل file) بنرجع رسالة مناسبة
            return back()->with('message', 'المتجر الحالي لا يدعم Cache Tags، تم تجاهل العملية.');
        }
    }
}