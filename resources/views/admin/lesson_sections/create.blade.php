<x-admin.layout>

    <x-slot:heading>إضافة قسم جديد</x-slot:heading>

    <div class="box box-primary">
        <div class="box-body">
            <form action="{{ route('lessonSections.store') }}" method="POST">
                @csrf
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

                    <!-- درس مرتبط -->
                    <div class="col-md-6 form-group">
                        <label for="lesson_id">اختر الدرس<span style="color:red;"> *</span></label>
                        <select class="form-control select2" name="lesson_id" required>
                            <option value="" selected disabled>اختر الدرس</option>
                            @foreach ($lessons as $lesson)
                                <option value="{{ $lesson->id }}" 
                                    {{ old('lesson_id') == $lesson->id ? 'selected' : '' }}>
                                    {{ $lesson->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('lesson_id')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- عنوان القسم -->
                    <div class="col-md-8 form-group">
                        <label for="title">عنوان القسم<span style="color:red;"> *</span></label>
                        <input type="text" name="title" class="form-control" id="title"
                            placeholder="عنوان القسم" value="{{ old('title') }}" required>
                        @error('title')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- محتوى القسم (TinyMCE + MathJax) -->
                    <div class="col-md-8 form-group">
                        <label for="content">محتوى القسم<span style="color:red;"> *</span></label>
                        <textarea name="content" class="tinyMce form-control" rows="5" required>
                            {{ old('content') }}
                        </textarea>
                        @error('content')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>

                </div>

                <!-- زر الحفظ -->
                <div class="box-footer col-md-12">
                    <button type="submit" class="btn btn-primary">حفظ</button>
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

                // CSS خاص بالمحتوى داخل المحرر
                content_style: `
                    body { direction: rtl; text-align: right; font-family: "Amiri", "Scheherazade", serif; }
                    .mjx-container { direction: rtl !important; text-align: right !important; }
                `,

                setup: function (editor) {
                    // تحديث المحتوى عند التغيير
                    editor.on('change keyup SetContent', function () {
                        tinymce.triggerSave();
                        if (window.MathJax) {
                            const iframe = editor.iframeElement;
                            if (iframe && iframe.contentWindow && iframe.contentWindow.document) {
                                MathJax.typesetPromise([iframe.contentWindow.document.body]);
                            }
                        }
                    });
                }
            });
        }

        document.addEventListener("DOMContentLoaded", function () {
            initTiny();
            // Sync before submit
            document.querySelector("form").addEventListener("submit", function () {
                tinymce.triggerSave();
            });
        });
    </script>

</x-admin.layout>
