<x-admin.layout>

    <x-slot:heading>إنشاء أسئلة</x-slot:heading>
    <div class="box box-primary">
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
            <form role="form" action="/admin/quizzes" method="POST">
                @csrf
                <div class="box-body">
                    <!-- الدورة -->
                    <div class="col-md-12">
                        <label for="course_id">الدورة <span style="color:red;"> *</span></label>
                        <select class="form-control select2" id="course_id" name="course_id" required>
                            <option selected></option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->title }}</option>
                            @endforeach
                        </select>
                        @error('course_id')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- الوحدة -->
                    <div class="col-md-12">
                        <label for="book_id">الوحدة <span style="color:red;"> *</span></label>
                        <select class="form-control select2" id="book_id" name="book_id" required>
                            <option selected></option>
                        </select>
                        @error('book_id')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- الدرس -->
                    <div class="col-md-12">
                        <label for="lesson_id">الدرس <span style="color:red;"> *</span></label>
                        <select class="form-control select2" id="lesson_id" name="lesson_id" required>
                            <option selected></option>
                        </select>
                        @error('lesson_id')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>

                    <div id="questionsContainer">
                        <section class="question[0] question">
                            <div class="col-md-10 form-group">
                                <label for="question">
                                    <h3>السؤال<span style="color:red;"> *</span></h3>
                                </label>
                                <textarea rows="5" cols="150" name="question[0][question]" class="tinyMce form-control">
                                    {{ old('question') ? old('question')[0]['question'] : '' }}
                                </textarea>

                                <label style="display: block;">
                                    <h3>الإجابات<span style="color:red;"> *</span></h3>
                                </label>
                                <div class="col-md-3 form-group">
                                    <input type="text" name="question[0][answer0]" class="form-control"
                                        value="{{ old('question') ? old('question')[0]['answer0'] : '' }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <input type="text" name="question[0][answer1]" class="form-control"
                                        value="{{ old('question') ? old('question')[0]['answer1'] : '' }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <input type="text" name="question[0][answer2]" class="form-control"
                                        value="{{ old('question') ? old('question')[0]['answer2'] : '' }}">
                                </div>
                                <div class="col-md-3 form-group">
                                    <input type="text" name="question[0][answer3]" class="form-control"
                                        value="{{ old('question') ? old('question')[0]['answer3'] : '' }}">
                                </div>

                                <div class="col-md-12 form-group">
                                    <label>
                                        <h3>الإجابة الصحيحة<span style="color:red;"> *</span></h3>
                                    </label>
                                    <input type="text" name="question[0][right_answer]" class="form-control"
                                        placeholder="الإجابة الصحيحة"
                                        value="{{ old('question') ? old('question')[0]['right_answer'] : '' }}">
                                </div>

                                <div class="col-md-8 form-group">
                                    <label for="question[0][explaination]">شرح الإجابة <span style="color:red;"> *</span></label>
                                    <textarea rows="5" cols="150" name="question[0][explaination]" class="tinyMce">
                                        {{ old('question[0][explaination]') }}
                                    </textarea>
                                </div>
                            </div>
                            <div class="col-md-2" style="padding-top: 80px;">
                                <button type="button" id="add" class="btn btn-success">إضافة سؤال آخر</button>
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
        function initTiny(selector = "textarea.tinyMce") {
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

            // إضافة سؤال جديد
            let i = 0;
            $('#add').click(function () {
                i++;
                $("#questionsContainer").append(`
                    <section class="question[`+i+`] question">
                        <div class="col-md-10 form-group">
                            <label><h3>السؤال<span style="color:red;"> *</span></h3></label>
                            <textarea rows="5" cols="150" name="question[`+i+`][question]" class="tinyMce form-control"></textarea>

                            <label style="display:block;"><h3>الإجابات<span style="color:red;"> *</span></h3></label>
                            <div class="col-md-3 form-group"><input type="text" name="question[`+i+`][answer0]" class="form-control" required></div>
                            <div class="col-md-3 form-group"><input type="text" name="question[`+i+`][answer1]" class="form-control" required></div>
                            <div class="col-md-3 form-group"><input type="text" name="question[`+i+`][answer2]" class="form-control" required></div>
                            <div class="col-md-3 form-group"><input type="text" name="question[`+i+`][answer3]" class="form-control" required></div>

                            <div class="col-md-12 form-group">
                                <label><h3>الإجابة الصحيحة<span style="color:red;"> *</span></h3></label>
                                <input type="text" name="question[`+i+`][right_answer]" class="form-control" placeholder="الإجابة الصحيحة" required>
                            </div>

                            <div class="col-md-8 form-group">
                                <label>شرح الإجابة <span style="color:red;"> *</span></label>
                                <textarea rows="5" cols="150" name="question[`+i+`][explaination]" class="tinyMce"></textarea>
                            </div>
                        </div>
                        <div class="col-md-2" style="padding-top:80px;">
                            <button type="button" class="btn btn-danger remove">مسح</button>
                        </div>
                    </section>
                `);

                // init TinyMCE للمحررات الجديدة
                setTimeout(() => initTiny(), 300);
            });

            $(document).on('click', '.remove', function () {
                $(this).parents("section.question").remove();
            });
        });
    </script>
<script>
    $(document).ready(function () {
    $('#course_id').on('change', function () {
        let courseId = $(this).val();
        if (courseId) {
            $.ajax({
                url: `/get-books/${courseId}`,
                type: 'GET',
                success: function (data) {
                    $('#book_id').empty().append('<option selected></option>');
                    $('#lesson_id').empty().append('<option selected></option>');
                    $.each(data, function (key, value) {
                        let locale = 'ar'; // Change this to dynamically detect the user's locale
                        $('#book_id').append(`<option value="${value.id}">${value.title[locale]}</option>`);

                    });
                }
            });
        } else {
            $('#book_id').empty().append('<option selected></option>');
            $('#lesson_id').empty().append('<option selected></option>');
        }
    });

    $('#book_id').on('change', function () {
        let bookId = $(this).val();
        if (bookId) {
            $.ajax({
                url: `/get-lessons/${bookId}`,
                type: 'GET',
                success: function (data) {
                    $('#lesson_id').empty().append('<option selected></option>');
                    $.each(data, function (key, value) {
                        $('#lesson_id').append(`<option value="${value.id}">${value.name}</option>`);
                    });
                }
            });
        } else {
            $('#lesson_id').empty().append('<option selected></option>');
        }
    });
});

</script>

</x-admin.layout>
