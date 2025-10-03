<x-admin.layout>
    <x-slot:heading>تعديل درس</x-slot:heading>
    <div class="box box-primary">
        <x-admin.box-header action="/admin/books/search/ " />
        <div class="box-body">

            <form role="form" action="/admin/lesson-sections/{{ $lessonSection->id }}" method="POST">
                @csrf
                @method('PUT')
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

                    {{-- اختيار الدرس: دروس الكتاب التابع للقسم فقط --}}
                    <div class="col-md-2">
                        <label for="lesson_id">@lang('admin.lessons.name') <span style="color:red;"> *</span></label>
                        <select class="form-control select2" id="lesson_id" name="lesson_id" style="width: 100%; height:100%" required>
                            <option value=""></option>
                            @foreach ($lessons as $lesson)
                                <option value="{{ $lesson->id }}"
                                    {{ old('lesson_id', $lessonSection->lesson_id) == $lesson->id ? 'selected' : '' }}>
                                    {{ $lesson->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('lesson_id')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-6 form-group">
                        <label for="title">الموضوع<span style="color:red;"> *</span></label>
                        <input type="text" name="title" class="form-control" id="title" placeholder="الموضوع"
                               value="{{ old('title', $lessonSection->title) }}">
                    </div>

                    <div class="col-md-8 form-group">
                        <label for="content">المحتوى <span style="color:red;"> *</span></label>
                        <textarea rows="5" cols="150" name="content" id="content" class="tinyMce">{!! old('content', $lessonSection->content) !!}</textarea>
                        @error('content')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-8 form-group">
                        <label for="active">منشور <span style="color:red;"> *</span></label>
                        <input type="checkbox" id="active" name="active" value="1"
                               {{ old('active', $lessonSection->active) ? 'checked' : '' }}>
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
    });
</script>

</x-admin.layout>
