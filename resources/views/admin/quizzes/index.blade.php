<x-admin.layout>
    <x-slot:heading>الأسئلة</x-slot:heading>

    <div class="box box-primary">
        {{-- شريط أدوات + بحث بالكلمة --}}
        <x-admin.box-header action="/quiz/search/?keyword=" addHref="{{ url()->current() . '/create' }}" />

        <div class="box-body">

            {{-- فلاتر (GET) --}}
            <form method="GET" action="{{ url()->current() }}" class="row" style="margin-bottom:15px;">
                @csrf
                <div class="col-md-3">
                    <label for="course_id">الدورة</label>
                    <select class="form-control select2" id="course_id" name="course_id" data-placeholder="اختَر الدورة">
                        <option value=""></option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}" {{ (string)$course->id === (string)request('course_id') ? 'selected' : '' }}>
                                {{ is_array($course->title) ? ($course->title['ar'] ?? $course->title[array_key_first($course->title)] ?? $course->id) : $course->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="book_id">الوحدة/الكتاب</label>
                    <select class="form-control select2" id="book_id" name="book_id" data-placeholder="اختَر الوحدة">
                        <option value=""></option>
                        {{-- سيتم تعبئتها Ajax + إعادة تعبئة إذا وُجدت قيمة مسبقة --}}
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="lesson_id">الدرس</label>
                    <select class="form-control select2" id="lesson_id" name="lesson_id" data-placeholder="اختَر الدرس">
                        <option value=""></option>
                        {{-- سيتم تعبئتها Ajax + إعادة تعبئة إذا وُجدت قيمة مسبقة --}}
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="keyword">بحث في السؤال</label>
                    <input type="text" class="form-control" id="keyword" name="keyword" value="{{ request('keyword') }}" placeholder="كلمة مفتاحية...">
                </div>

                <div class="col-md-12" style="margin-top:10px;">
                    <button type="submit" class="btn btn-primary">تطبيق الفلاتر</button>
                    <a href="{{ url()->current() }}" class="btn btn-default">مسح</a>
                </div>
            </form>

            @if (session('message') !== null)
                <div class="alert alert-success">{{ session('message') }}</div>
            @endif

            <table class="table table-bordered">
                <tr>
                    <th style="width:80px;"><center>رقم سري</center></th>
                    <th><center>السؤال</center></th>
                    <th><center>الدرس</center></th>
                    <th><center>أكشن</center></th>
                </tr>

                @if(isset($quizzes))
                    @foreach ($quizzes as $quiz)
                        @isset($quiz->lesson)
                            <tr>
                                <td><center>{{ $quiz->id }}</center></td>
                                <td><center>{{ $quiz->question }}</center></td>
                                <td>{{ $quiz->lesson->name ?: '' }}</td>
                                <td>
                                    <center>
                                        <a href="/admin/quizzes/{{ $quiz->id }}/edit" class="btn btn-primary edit"><i class="fa fa-edit"></i></a>
                                        <button class="btn btn-danger delete" form="deletelesson{{ $quiz->id }}" onclick="return confirm('Are you sure?')">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </center>
                                </td>
                            </tr>
                            <form action="/admin/quizzes/{{ $quiz->id }}" class="hidden" id="deletelesson{{ $quiz->id }}" method="POST">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endisset
                    @endforeach
                @endif
            </table>

            <div class="text-left px-3">
                <div class="pagination">
                    {{-- نحافظ على المعاملات المختارة أثناء التنقل --}}
                    {!! $quizzes->appends(request()->query())->links() !!}
                </div>
            </div>
        </div>
    </div>

    {{-- Ajax لتعبئة الكتاب/الدرس + إعادة اختيار القيم المخزنة في الاستعلام --}}
    <script>
        $(document).ready(function () {
            const courseIdInit = "{{ request('course_id') }}";
            const bookIdInit   = "{{ request('book_id') }}";
            const lessonIdInit = "{{ request('lesson_id') }}";
            const locale = 'ar';

            function fillBooks(courseId, selectedId = '') {
                $('#book_id').empty().append('<option value=""></option>');
                $('#lesson_id').empty().append('<option value=""></option>');
                if (!courseId) return;

                $.get(`/get-books/${courseId}`, function (data) {
                    $.each(data, function (_, value) {
                        let title = value.title;
                        if (typeof title === 'object' && title !== null) {
                            title = title[locale] ?? Object.values(title)[0] ?? value.id;
                        }
                        $('#book_id').append(`<option value="${value.id}">${title}</option>`);
                    });
                    if (selectedId) {
                        $('#book_id').val(selectedId).trigger('change');
                    }
                });
            }

            function fillLessons(bookId, selectedId = '') {
                $('#lesson_id').empty().append('<option value=""></option>');
                if (!bookId) return;

                $.get(`/get-lessons/${bookId}`, function (data) {
                    $.each(data, function (_, value) {
                        $('#lesson_id').append(`<option value="${value.id}">${value.name}</option>`);
                    });
                    if (selectedId) {
                        $('#lesson_id').val(selectedId).trigger('change');
                    }
                });
            }

            // تغيّر الدورة
            $('#course_id').on('change', function () {
                const v = $(this).val();
                if (v) fillBooks(v, '');
                else {
                    $('#book_id').empty().append('<option value=""></option>');
                    $('#lesson_id').empty().append('<option value=""></option>');
                }
            });

            // تغيّر الكتاب
            $('#book_id').on('change', function () {
                const v = $(this).val();
                if (v) fillLessons(v, '');
                else {
                    $('#lesson_id').empty().append('<option value=""></option>');
                }
            });

            // إعادة تعبئة عند الدخول إذا كانت هناك قيم في الاستعلام
            if (courseIdInit) {
                fillBooks(courseIdInit, bookIdInit);
            }
            if (bookIdInit) {
                // قد يصل الاسترجاع غير متزامن، لكن إن كانت الدورة محمّلة بالفعل سيعمل هذا الاستدعاء
                fillLessons(bookIdInit, lessonIdInit);
            }
        });
    </script>
</x-admin.layout>
