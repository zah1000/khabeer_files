<x-admin.layout heading="أكواد الخصم">
    <div class="box box-primary">
        <div class="box-body">
            <form action="{{ route('promocodes.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label>الكود</label>
                    <input type="text" name="code" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>نوع الخصم</label>
                    <select name="discount_type" class="form-control" required>
                        <option value="percent">نسبة %</option>
                        <option value="fixed">قيمة ثابتة</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>قيمة الخصم</label>
                    <input type="number" name="discount_value" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>مربوط بدورة (اختياري)</label>
                    <select name="course_id" class="form-control">
                        <option value="">لكل الدورات</option>
                        @foreach(\App\Models\Course::all() as $course)
                            <option value="{{ $course->id }}">{{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>تاريخ الانتهاء</label>
                    <input type="date" name="expires_at" class="form-control">
                </div>
                <button type="submit" class="btn btn-success mt-3">حفظ</button>
            </form>
        </div>
    </div>
</x-admin.layout>
