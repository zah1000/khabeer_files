<x-admin.layout>

    <x-slot:heading>إنشاء درس</x-slot:heading>
    <div class="box box-primary">
        <x-admin.box-header action="/admin/books/search/ " />
        <div class="box-body">

            <form role="form" action="/admin/lessons" method="POST">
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
                    <div class="col-md-3">
                        <label for="course_id">الدورة <span style="color:red;"> *</span></label>
                        <select id="course_id" class="form-control select2" style="width:100%;" required>
                            <option value="">{{ __('اختر الدورة') }}</option>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}">
                                    {{ is_array($course->title) ? ($course->title[app()->getLocale()] ?? reset($course->title)) : $course->title }}
                                </option>
                            @endforeach
                        </select>
                        
                    </div>
                    
                    <div class="col-md-3">
                        <label for="book_id">@lang('admin.lessons.book') <span style="color:red;"> *</span></label>
                        <select class="form-control select2" id="book_id" name="book_id" required style="width:100%;">
                            <option value="">{{ __('اختر الكتاب') }}</option>
                        
                            @isset($books)
                                @foreach ($books as $book)
                                    <option value="{{ $book->id }}" {{ old('book_id') == $book->id ? 'selected' : '' }}>
                                        {{ is_array($book->title) ? ($book->title[app()->getLocale()] ?? reset($book->title)) : $book->title }}
                                    </option>
                                @endforeach
                            @endisset
                        </select>
                        
                        @error('book_id')
                            <span class="text-red-600 text-sm">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="name">الموضوع<span style="color:red;"> *</span></label>
                        <input type="text" name="name" class="form-control" id="name" placeholder="الموضوع"
                            value="{{ old('name') }}">
                    </div>
                    <div class="col-md-8 form-group">
                        <label for="short_title">نظرة عامة<span style="color:red;"> *</span></label>
                    </div>

                    <div class="col-md-8 form-group">
                        <input type="text" name="short_title" class="form-control" id="short_title"
                            placeholder="نظرة عامة" value="{{ old('short_title') }}" required>
                    </div>
                    <div class="row d-block"
                        style='display:block; margin-top: 30px; margin-bottom:30px; clear: both;text-decoration: underline;'>
                        <h3>أقسام الدرس</h3>
                    </div>
                    <div id="sectionsContainer" class="row">
                        <div class="col-md-8 form-group">
                            <label for="section[0]title">قسم الدرس<span style="color:red;"> *</span></label>
                            <input type="text" name="section[0][title]" class="form-control" placeholder="قسم الدرس"
                                value="{{ old('section[0][title]') }}" required>
                        </div>
                        <div class="col-md-2" style="padding-top: 30px;">
                            <button type = "button" id = "add" name="add"
                                class="btn btn-success align-self-center">إضافة قسم جديد</button>
                        </div>
                        <div class="col-md-8 form-group">
                            <label for="section[0]content">المحتوى <span style="color:red;"> *</span></label>
                            <textarea rows="5" cols="150" name="section[0][content]" class="tinyMce"
                                value ="{{ old('section[0][content]') }}"></textarea>
                        </div>
                        <div class="sectionBordered"></div>

                    </div>

                    <div class="col-md-8 form-group">
                        <label for="active">منشور <span style="color:red;"> *</span></label>
                        <input type="checkbox" name="active" value="1" checked>
                    </div>

                </div>
                <!-- /.box-body -->
                <script>
                    var i = 0;
                    $('#add').click(function() {
                        i++;
                        $("div#sectionsContainer").append(`
                            <div class="row section">
                                <div class="col-md-8 form-group">
                                    <label for="section[` + i + `]title">قسم الدرس<span style="color:red;"> *</span></label>
                                    <input type="text" name="section[` + i + `][title]" class="form-control" placeholder="قسم الدرس" required>
                                </div>
                                <div class="col-md-2" style="padding-top: 30px;">
                                    <button type="button" name="remove" class="btn btn-danger align-self-center remove">حذف</button>
                                </div>
                                <div class="col-md-8 form-group">
                                    <label for="section[` + i + `]content">المحتوى <span style="color:red;"> *</span></label>
                                    <textarea rows="5" cols="150" name="section[` + i + `][content]" class="tinyMce cke_required"></textarea>
                                </div>
                            </div>
                            <hr>
                        `);

                        // شغّل TinyMCE الجديد مع إعدادات MathJax
                        setTimeout(() => initTiny(), 300);
                    });

                    $(document).on('click', '.remove', function() {
                        $(this).parents("div.section").remove();
                    });

                </script>

                <div class="box-footer col-md-12" style="clear: both;">
                    <button type="submit" class="btn btn-primary">@lang('admin.form.save')</button>
                </div>
            </form>


        </div>

    </div>
    <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
    <script src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
    <script src="/js/app.js"></script> {{-- أو المسار اللي فيه import plugins --}}
    
    <script>
        function initTiny(selector = 'textarea.tinyMce') {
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
    
                // أسلوب خاص بمحتوى المحرر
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
    
        // init on page load
        document.addEventListener("DOMContentLoaded", function() {
            initTiny();
        });
    

    </script>
    
    <script>
        const OLD_BOOK_ID = @json(old('book_id'));
        
        document.getElementById('course_id').addEventListener('change', function () {
            const courseId  = this.value;
            const bookSelect = document.getElementById('book_id');
        
            bookSelect.innerHTML = '<option value="">{{ __('جاري التحميل...') }}</option>';
        
            if (!courseId) {
                bookSelect.innerHTML = '<option value="">{{ __('اختر الكتاب') }}</option>';
                return;
            }
        
            fetch(`/admin/course/books/${courseId}`)
                .then(res => res.json())
                .then(payload => {
                    const list = Array.isArray(payload) ? payload : (payload.data || []);
                    bookSelect.innerHTML = '<option value="">{{ __('اختر الكتاب') }}</option>';
                    list.forEach(b => {
                        const opt = document.createElement('option');
                        opt.value = b.id;
                        opt.textContent = b.title ?? '';
                        if (OLD_BOOK_ID && String(OLD_BOOK_ID) === String(b.id)) opt.selected = true;
                        bookSelect.appendChild(opt);
                    });
        
                    if ($(bookSelect).hasClass('select2')) {
                        $(bookSelect).trigger('change.select2');
                    }
                })
                .catch(() => {
                    bookSelect.innerHTML = '<option value="">{{ __('حدث خطأ في جلب البيانات') }}</option>';
                });
        });
        </script>
        
        
</x-admin.layout>
