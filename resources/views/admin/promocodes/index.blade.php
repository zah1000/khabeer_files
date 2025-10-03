<x-admin.layout heading="أكواد الخصم" :itemCount="$codes->total()">
    <div class="box box-primary">
        <div class="box-body">
        <a href="{{ route('promocodes.create') }}" class="btn btn-success mb-3">إضافة كود جديد</a>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
    </div>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>الكود</th>
                    <th>النوع</th>
                    <th>القيمة</th>
                    <th>الدورة</th>
                    <th>ينتهي في</th>
                    <th>تحكم</th>
                </tr>
            </thead>
            <tbody>
                @foreach($codes as $code)
                    <tr>
                        <td>{{ $code->code }}</td>
                        <td>{{ $code->discount_type }}</td>
                        <td>{{ $code->discount_value }}</td>
                        <td>{{ $code->course_id ? $code->course->title : 'لكل الدورات' }}</td>
                        <td>{{ $code->expires_at ? \Illuminate\Support\Carbon::parse($code->expires_at)->format('Y-m-d') : 'بدون' }}</td>
                        <td>
                            <a href="{{ route('promocodes.edit', $code) }}" class="btn btn-primary btn-sm">تعديل</a>
                            <form action="{{ route('promocodes.destroy', $code) }}" method="POST" style="display:inline-block">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">حذف</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $codes->links() }}
    </div>
</x-admin.layout>
