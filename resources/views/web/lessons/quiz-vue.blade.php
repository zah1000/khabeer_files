<!DOCTYPE html>
<html dir="rtl" lang="ar">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">

    <!--=============== BOXICONS ===============-->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <link rel="stylesheet" href="/assets/web/css/styles.css">
    <link rel="stylesheet" href="/assets/web/css/quizz.css">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"
        integrity="sha256-hwg4gsxgFZhOsEEamdOYGBf13FyQuiTwlAQgxVSNgt4=" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.form/4.2.2/jquery.form.min.js"
        integrity="sha256-2Pjr1OlpZMY6qesJM68t2v39t+lMLvxwpa8QlRjJroA=" crossorigin="anonymous"></script>

    @if (isset($lesson))
        <title>اختبار عن {{ $lesson->name }}</title>
    @elseif (isset($course))
        <title>اختبار عن {{ $course->title }}</title>
    @else
        <title>اختبار</title>
    @endif
</head>

<body>

    <!--=============== HEADER ===============-->
    <header class="header" id="header">
        <div class="container">
            <nav class="nav container">
                <a class="navbar-brand mr-auto" href="/">
                    <img src="/assets/web/img/logo.png" alt="خبير" class="default-logo">
                </a>
                <ul class="ml-auto light-nav">
                    <li><a class="nav-link" href="/">الرئيسية</a></li>
                    <li><a class="nav-link" href="#features">المميزات</a></li>
                    <li><a class="nav-link" href="/my-courses/">دوراتي</a></li>
                    <li><a class="nav-link" href="/courses/lesson_index/">الفهرس</a></li>
                </ul>
                <div class="nav__menu" id="nav-menu">
                    <ul class="nav__list">
                        <li class="nav__item">
                            <a href="/" class="nav__link">
                                <i class='bx bx-home-alt nav__icon'></i>
                                <span class="nav__name">الرئيسية</span>
                            </a>
                        </li>

                        @isset($lesson)
                            <li class="nav__item">
                                <a href="/lesson/{{ $lesson->slug }}" class="nav__link drawer-link" data-id="drawer-01">
                                    <i class='bx bx-book-content nav__icon'></i>
                                    <span class="nav__name">محتوى الدرس</span>
                                </a>
                            </li>

                            @if (!$lesson->quiz->isEmpty())
                                <li class="nav__item">
                                    <a href="/lesson/{{ $lesson->id }}/quiz/" class="nav__link active-link">
                                        <i class='bx bx-select-multiple nav__icon'></i>
                                        <span class="nav__name">اختبر</span>
                                    </a>
                                </li>
                            @endif
                        @endisset

                        <li class="nav__item">
                            <a href="#" class="nav__link">
                                <i class='bx bx-up-arrow-circle nav__icon'></i>
                                <span class="nav__name">اعلى</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <img src="/assets/web/img/perfil.png" alt="" class="nav__img">
            </nav>
        </div>
    </header>

    {{-- mount Vue component --}}
    <div id="vue-quiz-app"
        @if (isset($lesson)) data-lesson-id="{{ $lesson->id }}" @endif
        @if (isset($course)) data-course-id="{{ $course->id }}" @endif>
    </div>

    @vite('resources/js/pages/quiz-vue.js')

    <script>
        window.LESSON_ID = {{ isset($lesson) ? $lesson->id : 'null' }};
        window.COURSE_ID = {{ isset($course) ? $course->id : 'null' }};
        window.COURSE = @json($course);
        window.AUTH_ID = @json(auth()->id());                       // رقم أو null
        window.AUTH_IS_ADMIN = @json(optional(auth()->user())->is_admin); // true/false

        window.addEventListener('scroll', function () {
            const header = document.getElementById('fixedHead');
            if (header && window.scrollY > 100) {
                header.classList.add('main-head');
            } else if (header) {
                header.classList.remove('main-head');
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
  const menu = document.getElementById('nav-menu');
  if (menu) {
    menu.style.display = 'none';
  }
});

document.addEventListener('DOMContentLoaded', () => {
  const targetId = @json($targetQuestionId ?? null);
  if (!targetId) return;

  // دالة تحاول إيجاد العنصر والتمرير له، تعيد المحاولة حتى يظهر (بعد جلب البيانات)
  const tryFocus = (deadlineMs = 8000, everyMs = 200) => {
    const start = Date.now();
    const timer = setInterval(() => {
      const el = document.getElementById(`question-${targetId}`);
      if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        // تمييز بصري بسيط لـ 2 ثانية
        el.classList.add('ring-2', 'ring-yellow-400', 'rounded');
        setTimeout(() => el.classList.remove('ring-2', 'ring-yellow-400', 'rounded'), 2000);
        clearInterval(timer);
      } else if (Date.now() - start > deadlineMs) {
        clearInterval(timer);
      }
    }, everyMs);
  };

  tryFocus();
});


    </script>
<script>
    window.AES_KEY = @json(config('aes.key'));
    window.AES_IV  = @json(config('aes.iv'));
  </script>
</body>
</html>
