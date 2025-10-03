<x-admin.layout>

    <x-slot:heading>تعديل سؤال</x-slot:heading>
    <div class="box box-primary">
        <x-admin.box-header action="/admin/quizzes/search/ " />
        <div class="box-body">

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form role="form" action="/admin/quizzes/{{ $quiz->id }}" method="POST">
                @csrf
                @method('PUT')

                <div class="box-body">

                    {{-- ===== فلاتر الدورة/الكتاب/الدرس ===== --}}
                    @php
                        $currentLesson = $quiz->lesson ?? null;
                        $currentBook   = $currentLesson?->book ?? null;
                        $currentCourse = $currentBook?->course ?? null;
                    @endphp

                    <div class="col-md-12">
                        <label for="course_id">الدورة <span style="color:red;">*</span></label>
                        <select class="form-control select2" id="course_id" data-placeholder="اختر الدورة">
                            <option value=""></option>
                            @foreach ($courses as $course)
                                @php
                                    // يدعم حقول عنوان متعددة اللغات (JSON) أو نص عادي
                                    $title = is_array($course->title)
                                        ? ($course->title['ar'] ?? (reset($course->title) ?: $course->id))
                                        : ($course->title ?? $course->id);
                                @endphp
                                <option value="{{ $course->id }}"
                                    {{ (old('course_id', $currentCourse?->id) == $course->id) ? 'selected' : '' }}>
                                    {{ $title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label for="book_id">الوحدة/الكتاب <span style="color:red;">*</span></label>
                        <select class="form-control select2" id="book_id" data-placeholder="اختر الوحدة">
                            <option value=""></option>
                            {{-- سيتم تعبئتها آليًا حسب الدورة + اختيار المربوط حالياً --}}
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label for="lesson_id">الدرس <span style="color:red;">*</span></label>
                        <select class="form-control select2" id="lesson_id" name="lesson_id" required data-placeholder="اختر الدرس">
                            <option value=""></option>
                            {{-- سيتم تعبئتها آليًا حسب الوحدة + اختيار المربوط حالياً --}}
                        </select>
                        @error('lesson_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>

                    {{-- ===== باقي نموذج السؤال ===== --}}
                    <div id="questionsContainer">
                        <section class="question">
                            <div class="col-md-10 form-group">
                                <label for="question"><h3>السؤال<span style="color:red;"> *</span></h3></label>
                                <textarea class="mce" rows="5" cols="150" name="question" id="question">{!! old('question', $quiz->question) !!}</textarea>

                                <label for="answers" style="display:block;"><h3>الإجابات<span style="color:red;"> *</span></h3></label>
                                <input type="text" name="answer0" class="form-control" required
                                       value="{{ old('answer0', $quiz->answer0) }}">
                                <input type="text" name="answer1" class="form-control" required
                                       value="{{ old('answer1', $quiz->answer1) }}">
                                <input type="text" name="answer2" class="form-control" required
                                       value="{{ old('answer2', $quiz->answer2) }}">
                                <input type="text" name="answer3" class="form-control" required
                                       value="{{ old('answer3', $quiz->answer3) }}">

                                <div class="col-md-12 form-group">
                                    <label for="rightAnswer"><h3>الإجابة الصحيحة<span style="color:red;"> *</span></h3></label>
                                    <input type="text" name="right_answer" class="form-control" id="answer" required
                                           value="{{ old('right_answer', $quiz->right_answer) }}">
                                </div>
                            </div>

                            <div class="col-md-8 form-group">
                                <label for="explaination">شرح الإجابة</label>
                                <textarea class="mce" rows="5" cols="150" name="explaination">{!! old('explaination', $quiz->explaination) !!}</textarea>
                            </div>
                        </section>
                    </div>

                </div>

                <div class="box-footer">
                    <button type="submit" class="btn btn-primary">@lang('admin.form.save')</button>
                </div>
            </form>
        </div>
    </div>
<!-- TinyMCE + MathJax -->
<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>

<script>
    function initTiny(selector = "textarea.mce") {
        tinymce.init({
            selector: selector,
            license_key: 'gpl',
            plugins: 'preview importcss searchreplace mathjax autolink autosave save directionality code visualblocks visualchars fullscreen image link media codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount help quickbars emoticons accordion',
            toolbar: 'undo redo | blocks fontfamily fontsize | mathjax | code | bold italic underline strikethrough | link image media table | align lineheight | checklist numlist bullist indent outdent | removeformat',
            menubar: 'file edit view insert format tools table help',

            // MathJax config
            mathjax: {
                lib: 'https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js',
                symbols: { start: '\\(', end: '\\)' }
            },

            // RTL + Arabic
            directionality: 'rtl',
            language: 'ar',

            content_style: `
                body { direction: rtl; text-align: right; font-family: "Amiri", "Scheherazade", serif; }
                .mjx-container { direction: rtl !important; text-align: right !important; }
            `,

            setup: function (editor) {
                editor.on('change keyup SetContent', function () {
                    tinymce.triggerSave();
                    if (window.MathJax) {
                        const iframe = editor.iframeElement;
                        if (iframe?.contentWindow?.document) {
                            MathJax.typesetPromise([iframe.contentWindow.document.body]);
                        }
                    }
                });
            }
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        initTiny();
    });
</script>

    {{-- سكربت تعبئة مترابطة + تهيئة بالقيم الحالية --}}
    <script>
        $(document).ready(function () {
            // فعّل select2 إن لزم
            if ($.fn.select2) {
                $('.select2').select2({ allowClear: true, width: '100%' });
            }

            const init = {
                courseId: "{{ old('course_id', $currentCourse?->id) }}",
                bookId:   "{{ old('book_id',   $currentBook?->id) }}",
                lessonId: "{{ old('lesson_id', $currentLesson?->id ?? $quiz->lesson_id) }}",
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
                    if (selectedId) {
                        $('#lesson_id').val(selectedId);
                    }
                    if ($.fn.select2) {
                        $('#lesson_id').trigger('change.select2');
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

            // تهيئة أولية بالقيم الحالية
            if (init.courseId) {
                fillBooks(init.courseId, init.bookId);
            }
            if (init.bookId) {
                // لو سبق تحميل الكتب، سيملأ الدروس ويحدد الحالي
                fillLessons(init.bookId, init.lessonId);
            }
        });
    </script>

</x-admin.layout>
