<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
  <meta charset="utf-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>اختبار عن {{ $lesson->name }}</title>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="/assets/web/css/styles.css">
  <link rel="stylesheet" href="/assets/web/css/quizz.css">

  @vite('resources/js/pages/lesson-quiz.js')
</head>
<body>
  <header class="header" id="header">
    <div class="container">
      <nav class="nav container">
        <a class="navbar-brand mr-auto" href="/">
          <img src="/assets/web/img/logo.png" alt="خبير" class="default-logo">
        </a>
        <ul class="ml-auto light-nav">
          <li><a class="nav-link" href="/">الرئيسية</a></li>
          <li><a class="nav-link" href="/my-courses/">دوراتي</a></li>
          <li><a class="nav-link" href="/courses/lesson_index/">الفهرس</a></li>
        </ul>
      </nav>
    </div>
  </header>

  {{-- تمرير المعرّفات للـ Vue لكي يفتح الفلاتر على نفس الدرس --}}
  <script>
    window.COURSE_ID = {{ $lesson->book->course->id }};
    window.BOOK_ID   = {{ $lesson->book_id }};
    window.LESSON_ID = {{ $lesson->id }};
    window.COURSE    = @json($lesson->book->course);
    window.AUTH_ID        = {{ auth()->id() ?? 'null' }};
    window.AUTH_IS_ADMIN  = {{ (auth()->user()->is_admin ?? false) ? 'true' : 'false' }};
  </script>

  <div id="lesson-quiz-app"></div>
</body>
<script>
  window.AES_KEY = @json(config('aes.key'));
  window.AES_IV  = @json(config('aes.iv'));
</script>

</html>
