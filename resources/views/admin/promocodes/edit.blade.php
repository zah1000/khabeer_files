<x-admin.layout heading="تعديل كود خصم">
    <div class="box box-primary">
        <div class="box-body">
            <form action="{{ route('promocodes.update', $promocode) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label>الكود</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $promocode->code) }}" readonly>
                </div>

                <div class="form-group">
                    <label>نوع الخصم</label>
                    <select name="discount_type" class="form-control" required>
                        <option value="percent" {{ $promocode->discount_type === 'percent' ? 'selected' : '' }}>نسبة %</option>
                        <option value="fixed" {{ $promocode->discount_type === 'fixed' ? 'selected' : '' }}>قيمة ثابتة</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>قيمة الخصم</label>
                    <input type="number" name="discount_value" class="form-control"
                        value="{{ old('discount_value', $promocode->discount_value) }}" required>
                </div>

                <div class="form-group">
                    <label>مربوط بدورة (اختياري)</label>
                    <select name="course_id" class="form-control">
                        <option value="">لكل الدورات</option>
                        @foreach(\App\Models\Course::all() as $course)
                            <option value="{{ $course->id }}" {{ $promocode->course_id == $course->id ? 'selected' : '' }}>
                                {{ $course->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label>تاريخ الانتهاء</label>
                    <input type="date" name="expires_at" class="form-control"
                        value="{{ old('expires_at', optional($promocode->expires_at)->format('Y-m-d')) }}">
                </div>

                <button type="submit" class="btn btn-primary mt-3">تحديث</button>
            </form>
        </div>
    </div>
</x-admin.layout>
