<x-admin.layout>

    <x-slot:heading>إنشاء كتاب</x-slot:heading>
    <div class="box box-primary">
        <x-admin.box-header action="/admin/books/search/ " />
        <div class="box-body">

            <form role="form" action="/admin/books" method="POST">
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

                    <!-- الدورة -->
                    <div class="col-md-2">
                        <label for="course_id">@lang('admin.courses.title') <span style="color:red;"> *</span></label>
                        <select class="form-control select2" style="width: 100%;height:100%" name="course_id" required>
                            <option value=""></option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}" {{ old('course_id') == $course->id ? 'selected' : '' }}>
                                    {{ $course->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('course_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <!-- الفصل -->
                    <div class="col-md-3">
                        <label for="term_id">@lang('admin.books.term') <span style="color:red;"> *</span></label>
                        <select class="form-control select2" style="width: 100%;height:100%" name="term_id" required>
                            <option value=""></option>
                            @foreach ($terms as $term)
                                <option value="{{ $term->id }}" {{ old('term_id') == $term->id ? 'selected' : '' }}>
                                    {{ $term->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('term_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <!-- الوحدة -->
                    <div class="col-md-3">
                        <label for="unit_id">الوحدة <span style="color:red;"> *</span></label>
                        <select class="form-control select2" style="width: 100%;height:100%" name="unit_id" required>
                            <option value=""></option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" {{ old('unit_id') == $unit->id ? 'selected' : '' }}>
                                    {{ $unit->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('unit_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <!-- العنوان -->
                    <div class="col-md-8 form-group">
                        <label for="title">الموضوع <span style="color:red;"> *</span></label>
                        <input type="text" name="title" class="form-control" id="title" value="{{ old('title') }}" required>
                        @error('title') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <!-- العنوان المختصر -->
                    <div class="col-md-8 form-group">
                        <label for="short_title">عنوان مختصر <span style="color:red;"> *</span></label>
                        <input type="text" name="short_title" class="form-control" id="short_title"
                               value="{{ old('short_title') }}" required>
                        @error('short_title') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>

                    <!-- التفاصيل -->
                    <div class="col-md-8 form-group">
                        <label for="details">كتابة تفاصيل للموضوع <span style="color:red;"> *</span></label>
                        <textarea name="details" class="tinyMce form-control" rows="5" required>{{ old('details') }}</textarea>
                        @error('details') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>

                </div>

                <div class="box-footer">
                    <button type="submit" class="btn btn-primary">@lang('admin.form.save')</button>
                </div>
            </form>

        </div>
    </div>

    {{-- TinyMCE + MathJax --}}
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
    });
</script>


</x-admin.layout>
