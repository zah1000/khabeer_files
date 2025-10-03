<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportQuizzesFromSql extends Command
{
    protected $signature = 'quizzes:import-sql
        {--file= : مسار ملف يحتوي على SQL خام}
        {--sql=  : SQL خام مباشرة كنص}
        {--force-lesson-id= : رقم lesson_id مفروض للجميع}
        {--unified : إن وُجد، يستخدم force-lesson-id بدلاً من الموجود داخل الـ SQL}
        {--mode=insert : طريقة التنفيذ: insert (إضافة صف Q2 جديد) أو append (إلحاق Q2 تحت Q1 في نفس الصف)}';

    protected $description = 'استيراد tuples بالشكل (\'Q1\',\'Q2\',lesson_id). في وضع insert: يُضيف صف Q2 جديد إن وُجد Q1. في وضع append: يحدّث صف Q1 ليُلحق Q2 بسطر جديد تحته.';

    public function handle(): int
    {
        // 1) جلب SQL الخام من --file أو --sql
        $sqlRaw = '';
        if ($path = $this->option('file')) {
            if (!is_file($path)) {
                $this->error("الملف غير موجود: {$path}");
                return self::FAILURE;
            }
            $sqlRaw = file_get_contents($path) ?: '';
        } elseif ($inline = $this->option('sql')) {
            $sqlRaw = $inline;
        } else {
            $this->warn('لم يتم تمرير --file أو --sql؛ سيتم استخدام مثال صغير افتراضي.');
            $sqlRaw = <<<SQL
('وفقا لما ورد في الفقرة 1 الحاسد يبين المحسود؟','لو عرف المحسود ما للحاسد عنده من يد وما أسدى إليه من نعمة ...','124'),
('وفقا لما ورد في النص يوصف الحاسد بأنه','لو عرف المحسود ما للحاسد عنده من يد ...','124'),
('إن العالم الافتراضي والمحاكاة يعملان بطريقة تجعل الشخص :','العالم الإفتراضي ...','124')
SQL;
        }

        // 2) خيارات
        $forceLessonId = $this->option('force-lesson-id');
        $useUnified    = (bool) $this->option('unified');
        $mode          = strtolower((string)($this->option('mode') ?? 'insert')); // insert | append
        if (!in_array($mode, ['insert','append'], true)) {
            $mode = 'insert';
        }

        // 3) Regex لاستخراج ('...','...',عدد)
        $pattern = "/\\(\\s*'((?:[^']|'')*)'\\s*,\\s*'((?:[^']|'')*)'\\s*,\\s*(\\d+)\\s*\\)/su";
        if (!preg_match_all($pattern, $sqlRaw, $matches, PREG_SET_ORDER)) {
            $this->error('لم يتم العثور على أي tuples بالصيغة المتوقعة.');
            return self::FAILURE;
        }

        // دالة فك الهروب: '' -> '
        $unescape = static fn (string $s): string => str_replace("''", "'", $s);

        $triples = [];
        foreach ($matches as $m) {
            $q1 = trim($unescape($m[1] ?? ''));
            $q2 = trim($unescape($m[2] ?? ''));
            $lidFromSql = (int) ($m[3] ?? 0);
            if ($q1 === '' || $q2 === '') continue;
            $triples[] = [$q1, $q2, $lidFromSql];
        }

        $this->info('تم استخراج ' . count($triples) . ' صفوف.');
        if (empty($triples)) {
            $this->warn('لا يوجد شيء لمعالجته.');
            return self::SUCCESS;
        }

        // 4) تجهيز أعمدة الإدراج لوضع insert فقط (لا نحتاجها لوضع append)
        $insertableCols = [];
        if ($mode === 'insert') {
            $allCols        = Schema::getColumnListing('quizzes');   // كل الأعمدة
            $generatedCols  = $this->getGeneratedColumns('quizzes'); // الأعمدة المُولَّدة (Generated)
            $alwaysSkip     = ['id', 'deleted_at'];                  // لا نُدرجها يدويًا
            // سنسمح بإدراج created_at/updated_at إن وُجدت
            $insertableCols = array_values(array_diff($allCols, array_merge($generatedCols, $alwaysSkip)));
        }

        // 5) كاش بالدرس: خرائط للمطابقة الحرفية والمُطبَّعة
        $lessonCache = []; // [lid => ['exact' => [q=>row], 'norm' => [norm(q)=>row]]]

        // عدّادات
        $insertedNew = 0;   // في وضع insert
        $appended    = 0;   // في وضع append
        $skippedNoQ1 = 0;
        $skippedDupQ2OrAlreadyAppended = 0;

        DB::beginTransaction();
        try {
            foreach ($triples as [$q1, $q2, $lidFromSql]) {
                $lid = $useUnified && $forceLessonId !== null
                    ? (int) $forceLessonId
                    : (int) $lidFromSql;

                // حمّل كاش الدرس إن لم يُحمّل
                if (!isset($lessonCache[$lid])) {
                    $lessonCache[$lid] = $this->buildLessonCache($lid);
                }
                $cache = $lessonCache[$lid];

                // إيجاد Q1 (حرفيًا، ثم مُطبَّع)
                $source = $cache['exact'][$q1] ?? null;
                if (!$source) {
                    $normQ1 = $this->normalize($q1);
                    $source = $cache['norm'][$normQ1] ?? null;
                }

                if (!$source) {
                    $skippedNoQ1++;
                    continue;
                }

                if ($mode === 'append') {
                    // لا نُكرر الإلحاق: إذا كان Q2 موجودًا بالفعل داخل نص السؤال (حرفيًا أو بعد التطبيع) نتخطّى
                    $currentQuestion = (string) ($source['question'] ?? $source->question ?? '');
                    $alreadyHasQ2 = (mb_strpos($currentQuestion, $q2) !== false);
                    if (!$alreadyHasQ2) {
                        $alreadyHasQ2 = (mb_strpos($this->normalize($currentQuestion), $this->normalize($q2)) !== false);
                    }
                    if ($alreadyHasQ2) {
                        $skippedDupQ2OrAlreadyAppended++;
                        continue;
                    }

                    // إلحاق Q2 في سطر جديد
                    $newQuestion = rtrim($currentQuestion) . "\n" . $q2;
                    $update = ['question' => $newQuestion];
                    if (Schema::hasColumn('quizzes', 'updated_at')) {
                        $update['updated_at'] = now();
                    }

                    $rowId = (int) ($source['id'] ?? $source->id);
                    DB::table('quizzes')->where('id', $rowId)->update($update);
                    $appended++;

                    // حدّث الكاش: أزِل القديم وأضف الجديد
                    unset($cache['exact'][$currentQuestion], $cache['norm'][$this->normalize($currentQuestion)]);
                    $cache['exact'][$newQuestion] = array_merge((array)$source, ['question' => $newQuestion]);
                    $cache['norm'][$this->normalize($newQuestion)] = $cache['exact'][$newQuestion];
                    $lessonCache[$lid] = $cache;
                    continue;
                }

                // ===== وضع INSERT (السلوك القديم: إنشاء صف جديد لـ Q2) =====

                // فحص تكرار Q2: حرفيًا ثم بعد التطبيع
                $existsQ2 = isset($cache['exact'][$q2]);
                if (!$existsQ2) {
                    $existsQ2 = isset($cache['norm'][$this->normalize($q2)]);
                }
                if ($existsQ2) {
                    $skippedDupQ2OrAlreadyAppended++;
                    continue;
                }

                // ابنِ صف الإدراج من صف Q1 مع استبدال السؤال والدرس فقط، واستبعاد الأعمدة غير المسموح إدراجها
                $sourceArr = (array) $source;
                $sourceArr['question']  = $q2;
                $sourceArr['lesson_id'] = $lid;
                if (in_array('created_at', $insertableCols, true)) $sourceArr['created_at'] = now();
                if (in_array('updated_at', $insertableCols, true)) $sourceArr['updated_at'] = now();

                $new = [];
                foreach ($insertableCols as $col) {
                    if (array_key_exists($col, $sourceArr)) {
                        $new[$col] = $sourceArr[$col];
                    }
                }

                DB::table('quizzes')->insert($new);
                $insertedNew++;

                // حدّث الكاش بإضافة Q2
                $cache['exact'][$q2] = $new;
                $cache['norm'][$this->normalize($q2)] = $new;
                $lessonCache[$lid] = $cache;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('خطأ: ' . $e->getMessage());
            return self::FAILURE;
        }

        if ($mode === 'append') {
            $this->info("اكتمل (append): تم الإلحاق {$appended} | لم يُعثر على Q1: {$skippedNoQ1} | سبق إلحاق/احتواء Q2: {$skippedDupQ2OrAlreadyAppended}");
        } else {
            $this->info("اكتمل (insert): تم إدراج {$insertedNew} | تم التخطي لعدم وجود Q1: {$skippedNoQ1} | تم التخطي لوجود Q2 مسبقًا: {$skippedDupQ2OrAlreadyAppended}");
        }

        return self::SUCCESS;
    }

    /** يبني كاش لأسئلة الدرس */
    private function buildLessonCache(int $lessonId): array
    {
        $rows = DB::table('quizzes')->where('lesson_id', $lessonId)->get();
        $exact = [];
        $norm  = [];
        foreach ($rows as $r) {
            $arr = (array) $r;
            $q   = $arr['question'] ?? '';
            $exact[$q] = $arr;
            $norm[$this->normalize($q)] = $arr;
        }
        return ['exact' => $exact, 'norm' => $norm];
    }

    /** تطبيع للنص للمقارنة فقط */
    private function normalize(string $s): string
    {
        // أسطر ومسافات خاصة
        $s = str_replace(["\r\n", "\r"], "\n", $s);
        $s = preg_replace('/\x{00A0}/u', ' ', $s);                         // NBSP
        $s = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $s);        // صفر العرض
        $s = preg_replace('/[ \t]+/u', ' ', $s);
        $s = preg_replace('/ *\n+ */u', "\n", $s);

        // تشكيل/تطويل/همزات/أرقام/علامات سؤال
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0610}-\x{061A}]/u', '', $s);
        $s = str_replace('ـ', '', $s);
        $s = preg_replace('/[أإآٱ]/u', 'ا', $s);
        $s = str_replace(['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'], ['0','1','2','3','4','5','6','7','8','9'], $s);
        $s = str_replace('؟', '?', $s);

        return trim($s);
    }

    /** أسماء الأعمدة المولَّدة (Generated Columns) */
    private function getGeneratedColumns(string $table): array
    {
        $conn = config('database.default');
        $db   = config("database.connections.{$conn}.database");

        $rows = DB::table('information_schema.COLUMNS')
            ->select('COLUMN_NAME', 'EXTRA')
            ->where('TABLE_SCHEMA', $db)
            ->where('TABLE_NAME', $table)
            ->whereIn('EXTRA', ['VIRTUAL GENERATED', 'STORED GENERATED'])
            ->get();

        return $rows->pluck('COLUMN_NAME')->all();
    }
}
