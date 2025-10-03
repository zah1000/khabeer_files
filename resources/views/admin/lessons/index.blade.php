<x-admin.layout>
    <x-slot:heading>الدروس</x-slot:heading>

    <div class="box box-primary">
        <x-admin.box-header action="/lesson/search/?keyword=" addHref="{{ url()->current() . '/create' }}" />

        <div class="box-body">

            {{-- فلاتر الدورة/الكتاب/الدرس + بحث --}}
            <form method="GET" action="{{ url()->current() }}" class="row" style="margin-bottom:15px;">
                <div class="col-md-3">
                    <label for="course_id">الدورة</label>
                    <select class="form-control select2" id="course_id" name="course_id" data-placeholder="اختر الدورة">
                        <option value=""></option>
                        @foreach($courses as $course)
                            @php
                                $title = is_array($course->title)
                                    ? ($course->title['ar'] ?? (reset($course->title) ?: $course->id))
                                    : ($course->title ?? $course->id);
                            @endphp
                            <option value="{{ $course->id }}" {{ (string)request('course_id') === (string)$course->id ? 'selected' : '' }}>
                                {{ $title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="book_id">الكتاب/الوحدة</label>
                    <select class="form-control select2" id="book_id" name="book_id" data-placeholder="اختر الكتاب">
                        <option value=""></option>
                        {{-- يُملأ عبر Ajax + يعاد اختيار القيمة لو موجودة --}}
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="lesson_id">الدرس</label>
                    <select class="form-control select2" id="lesson_id" name="lesson_id" data-placeholder="اختر الدرس">
                        <option value=""></option>
                        {{-- يُملأ عبر Ajax + يعاد اختيار القيمة لو موجودة --}}
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="keyword">بحث</label>
                    <input type="text" id="keyword" name="keyword" class="form-control" placeholder="عنوان الدرس / وصف قصير / عنوان الكتاب"
                           value="{{ request('keyword') }}">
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
                    <th><center>عنوان الدرس</center></th>
                    <th><center>الكتاب</center></th>
                    <th><center>اكشن</center></th>
                </tr>

                @foreach ($lessons as $lesson)
                    @isset($lesson->book)
                        <tr>
                            <td><center>{{ $lesson->id }}</center></td>
                            <td><center>{{ $lesson->name }}</center></td>
                            <td><center>{{ $lesson->book->title }}</center></td>
                            <td>
                                <center>
                                    @if ($lesson->deleted_at == null)
                                        <a href="/admin/lessons/{{ $lesson->id }}/edit" class="btn btn-primary edit"><i class="fa fa-edit"></i></a>
                                        <a href="/admin/lessson/lesson-sections/{{ $lesson->id }}" class="btn btn-primary edit"><i class="fa fa-search"></i></a>
                                        <button class="btn btn-danger delete" form="deletelesson{{ $lesson->id }}" onclick="return confirm('Are you sure?')">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    @else
                                        <a href="/admin/trashed/lessons/{{ $lesson->id }}/restore" class="btn btn-primary edit"><i class="fa fa-undo"></i></a>
                                        <button class="btn btn-danger delete" form="forceDeleteLessons{{ $lesson->id }}" onclick="return confirm('Are you sure?')">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    @endif
                                </center>
                            </td>
                        </tr>
                        <form action="/admin/lessons/{{ $lesson->id }}" class="hidden" id="deletelesson{{ $lesson->id }}" method="POST">
                            @csrf @method('DELETE')
                        </form>
                        <form action="/admin/trashed/lessons/force-delete/{{ $lesson->id }}" class="hidden" id="forceDeleteLessons{{ $lesson->id }}" method="POST">
                            @csrf
                        </form>
                    @endisset
                @endforeach
            </table>
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{-- نحافظ على معاملات الاستعلام أثناء التصفح --}}
            {!! $lessons->appends(request()->query())->links() !!}
        </div>
    </div>

    {{-- Ajax لتعبئة الكتاب/الدرس + إعادة اختيار القيم المخزنة في الاستعلام --}}
    <script>
        $(document).ready(function () {
            if ($.fn.select2) { $('.select2').select2({ allowClear: true, width: '100%' }); }

            const init = {
                courseId: "{{ request('course_id') }}",
                bookId:   "{{ request('book_id') }}",
                lessonId: "{{ request('lesson_id') }}",
                locale:   'ar'
            };

            function fillBooks(courseId, selectedId = '') {
                $('#book_id').empty().append('<option value=""></option>');
                $('#lesson_id').empty().append('<option value=""></option>');
                if (!courseId) return;

                $.get(`/get-books/${courseId}`, function (data) {
                    $.each(data, function (_, value) {
                        let title = value.title;
                        if (typeof title === 'object' && title !== null) {
                            title = title[init.locale] ?? Object.values(title)[0] ?? value.id;
                        }
                        $('#book_id').append(`<option value="${value.id}">${title}</option>`);
                    });
                    if (selectedId) {
                        $('#book_id').val(selectedId).trigger('change');
                    } else if ($.fn.select2) {
                        $('#book_id').trigger('change.select2');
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
                    if (selectedId) { $('#lesson_id').val(selectedId); }
                    if ($.fn.select2) { $('#lesson_id').trigger('change.select2'); }
                });
            }

            $('#course_id').on('change', function () {
                const v = $(this).val();
                if (v) fillBooks(v, '');
                else {
                    $('#book_id').empty().append('<option value=""></option>');
                    $('#lesson_id').empty().append('<option value=""></option>');
                }
            });

            $('#book_id').on('change', function () {
                const v = $(this).val();
                if (v) fillLessons(v, '');
                else { $('#lesson_id').empty().append('<option value=""></option>'); }
            });

            // تهيئة أولية بالقيم الحالية من الاستعلام
            if (init.courseId) { fillBooks(init.courseId, init.bookId); }
            if (init.bookId)   { fillLessons(init.bookId, init.lessonId); }
        });
    </script>
</x-admin.layout>
