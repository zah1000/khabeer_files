<template>
  <div class="container">
    <div class="main-f">
                <div class="favorites-bar">
                    <button class="fav-btn" @click="loadFavoriteQuizzes">
                      ⭐ عرض المفضلة
                    </button>
                    <button class="fav-btn alt" v-if="isShowingFavorites" @click="reloadCurrentContext">
                      الرجوع للأسئلة
                    </button>
                  </div>
      <div class="select-row">
          <!-- الدورة -->
    <!--       <div class="select-group">
            <label for="course">الدورة</label>
            <select id="course" v-model="selectedCourse" @change="fetchBooks">
              <option disabled value="">اختر الدورة</option>
              <option v-for="course in courses" :value="course.id" :key="course.id">
                {{ course.title }}
              </option>
            </select>
          </div>
-->

          <!-- الوحدة -->
          <div class="select-group">
            <label for="book">المعيار</label>
            <select id="book" v-model="selectedBook" @change="fetchLessons" :disabled="!selectedCourse || loadingBooks">
              <option disabled selected>اختر المعيار</option>
              <option v-if="loadingBooks" disabled>جاري التحميل...</option>
              <option v-for="book in books" :value="book.id" :key="book.id">
                {{ book.title }}
              </option>
            </select>
          </div>

          <!-- الدرس -->
          <div class="select-group">
            <label for="lesson">الموضوع</label>
            <select id="lesson" v-model="selectedLesson" @change="loadQuestions" :disabled="!selectedBook || loadingLessons">
              <option disabled selected>اختر الموضوع</option>
              <option v-if="loadingLessons" disabled>جاري التحميل...</option>
              <option v-for="l in lessons" :value="l.id" :key="l.id">
                {{ l.name }}
              </option>
            </select>
          </div>
        </div>
    </div>

      <div class="bordered mt-4"></div>
      <h2 v-if="selectedBookTitle" style="margin: 17px;">{{ selectedBookTitle }}</h2>
      <fieldset class="main-head" id="fixedHead">
        <h3>
          <p class="scorr1">النتيجة</p>
          <p class="scorr"><span>{{ totalQuestions }} / {{ score }}</span></p>
        </h3>
      </fieldset>
      <fieldset class="sub-head">
      <h2>{{ lesson?.name || course?.title?.ar }}</h2>
      </fieldset>

    <div v-for="(q, index) in paginatedQuestions" :key="q.id" :id="'question-' + q.id">
      <fieldset>
        <template v-for="(block, idx) in q.blocks" :key="idx">
          <div v-if="block.type === 'q'" 
              :class="[block.class1, block.class2, block.class3]" 
              style="display:none"
              v-html="block.content">
          </div>

          <div v-else 
              :class="[block.class1, block.class2, q.expClass]"
              style="display:block" 
              v-html="scrambleHtmlSafe(decryptAES(q.question))">
          </div>
        </template>

        <!-- أزرار المفضلة والتبليغ -->
          <div class="question-actions mt-2 flex gap-3 justify-end">
          <!-- زر المفضلة -->
          <button 
            @click="toggleFavorite(q.id)" 
            class="action-btn favorite" 
            :title="q.is_favorite ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة'">
            <i :class="q.is_favorite ? 'fas fa-heart' : 'far fa-heart'"></i>
          </button>

          <!-- زر التبليغ -->
          <button 
            @click="openReportModal(q.id)" 
            class="action-btn-report report" 
            title="تبليغ عن السؤال">
            <i class="fas fa-flag"></i>
          </button>

          </div>

        <div class="form-group">
          <div
              v-for="(answer, i) in q.decryptedAnswers"
              :key="i"
              class="radio"
              :class="{
                rightA: answeredQuestions[q.id] && answer === q.decryptedRightAnswer,
                wrongA: answeredQuestions[q.id] && answer !== q.decryptedRightAnswer && selected[q.id] === answer
              }"
            >
              <label>
                <input
                  type="radio"
                  :name="`q${q.id}_${randomSalt[q.id]}`"
                  :value="scrambleHtmlSafe(answer)"
                  @change="selectAnswer(q, answer, index)"
                  :disabled="answeredQuestions[q.id]"
                >
                <span v-html="scrambleHtmlSafe(answer)"></span>
              </label>
            </div>
        <!-- زر الشرح -->
            <div v-if="q.explaination && answeredQuestions[q.id]" class="explanation-box mt-2">
              <strong>الشرح:</strong>
              <div v-html="scrambleHtmlSafe(decryptAES(q.explaination))" class="p-2 explanation-text"></div>

              <div class="actions-row" style="display:flex; gap:.5rem; margin-top:.5rem">
                <button @click="openModal(q.explaination)" class="text-btn" title="عرض الشرح">عرض الإجابة</button>
                <button @click="openComments(q.id)" class="text-btn" title="التعليقات">التعليقات</button>
              </div>
            </div>

            <!-- مودال التعليقات (نفس ما أرسلته لك سابقًا، مع quiz_id) -->
            <div v-if="showCommentsModal" class="modal-backdrop" @click.self="closeComments">
              <div class="modal-panel">
                <div class="modal-head">
                  <h3>التعليقات</h3>
                  <button class="text-btn" @click="closeComments">×</button>
                </div>

                <div class="new-comment">
                  <textarea v-model="draftComment" placeholder="أضف تعليقًا..."></textarea>
                  <button class="text-btn" @click="addComment" :disabled="!draftComment.trim()">إرسال</button>
                </div>

                <div class="comments-list" ref="commentsList" @scroll.passive="onCommentsScroll">
                  <div class="comment-item" v-for="c in comments" :key="c.id">
                    <div class="comment-header">
                      <strong>

                        <a :href="`/u/${c.user?.id}`" class="user-link">
                          @{{ c.user?.username || c.user?.name || 'مستخدم' }}
                        </a>

                      </strong>
                      <small>{{ new Date(c.created_at).toLocaleString() }}</small>

                      <button
                        v-if="currentUserId && c.user?.id !== currentUserId"
                        class="text-btn"
                        type="button"
                        @click.stop.prevent="toggleFollow(c.user)"
                      >
                        {{ followState[c.user.id]?.following ? 'إلغاء المتابعة' : 'متابعة' }}
                      </button>

                    </div>

                    <div v-if="editId === c.id">
                      <textarea v-model="editBody"></textarea>
                      <button class="text-btn" @click="saveEdit(c.id)">حفظ</button>
                      <button class="text-btn danger" @click="cancelEdit">إلغاء</button>
                    </div>
                    <div v-else class="comment-body" v-html="escapeHtml(c.body)"></div>

                    <div class="comment-actions">
                      <span @click="startReply(c.id)" style="cursor:pointer;">رد</span>
                      <span v-if="c.user_id === currentUserId || isAdmin" @click="startEdit(c)" style="cursor:pointer; margin-right:8px;">تعديل</span>
                      <span v-if="c.user_id === currentUserId || isAdmin" @click="removeComment(c.id)" style="cursor:pointer; margin-right:8px; color:red;">حذف</span>
                    </div>

                    <div class="replies" v-if="c.children?.length">
                      <div class="reply" v-for="r in c.children" :key="r.id">
                        <div class="comment-header">
                          <strong>
                          
                            @{{ r.user?.username || r.user?.name || 'مستخدم' }}
                          </strong>

                          <small>{{ new Date(r.created_at).toLocaleString() }}</small>
                        </div>

                        <div v-if="editId === r.id">
                          <textarea v-model="editBody"></textarea>
                          <button class="text-btn" @click="saveEdit(r.id)">حفظ</button>
                          <button class="text-btn danger" @click="cancelEdit">إلغاء</button>
                        </div>
                        <div v-else class="comment-body" v-html="escapeHtml(r.body)"></div>

                        <div class="comment-actions">
                          <span @click="startReply(c.id)" style="cursor:pointer;">رد</span>
                          <span v-if="r.user_id === currentUserId || isAdmin" @click="startEdit(r)" style="cursor:pointer; margin-right:8px;">تعديل</span>
                          <span v-if="r.user_id === currentUserId || isAdmin" @click="removeComment(r.id)" style="cursor:pointer; margin-right:8px; color:red;">حذف</span>
                        </div>
                      </div>
                    </div>

                    <div v-if="replyParentId === c.id" class="reply-box">
                      <textarea v-model="replyDraft" placeholder="اكتب ردّك..."></textarea>
                      <button class="text-btn" @click="submitReply(c.id)" :disabled="!replyDraft.trim()">إرسال الرد</button>
                      <button class="text-btn danger" @click="cancelReply">إلغاء</button>
                    </div>
                  </div>
                </div>
                  <div v-if="loadingMore" style="text-align:center; padding:8px; color:#666">جاري التحميل…</div>
                      <div v-else-if="!hasMore && comments.length" style="text-align:center; padding:8px; color:#999">لا مزيد من التعليقات</div>
                    </div>
              </div>



            
            <div v-if="showAnswerModal" class="modal" @click.self="closeModal">
            <div class="modal-content">
                <span class="close" @click="closeModal">&times;</span>
                <div v-html="scrambleHtmlSafe(decryptAES(currentExplanation))" class="p-4 explanation-text"></div>
            </div>
            </div>


        </div>
      </fieldset>
    </div>
    
    <div class="pagination-controls mt-6 flex justify-center gap-2" v-if="totalPages > 1">
  <button
    class="page-btn"
    @click="currentPage--"
    :disabled="currentPage === 1"
  >
    السابق
  </button>

  <button
    v-for="(page, i) in visiblePages"
    :key="i"
    @click="typeof page === 'number' && (currentPage = page)"
    :class="['page-btn', { active: currentPage === page, dots: page === '...' }]"
    :disabled="page === '...'"
  >
    {{ page }}
  </button>

  <button
    class="page-btn"
    @click="currentPage++"
    :disabled="currentPage === totalPages"
  >
    التالي
  </button>
</div>



    <form v-if="submit" action="/result/submit" method="POST">
      <input type="hidden" name="_token" :value="csrf">
      <input type="hidden" name="lesson_id" :value="lessonId" />
      <!--<button class="bttn" type="submit">ارسل النتيجة</button> -->
    </form>
  </div>
        <div>
            <a href="#" class="nav__link scroll-to-top">
                <i class='bx bx-up-arrow-circle nav__icon'></i>
                    <span class="nav__name"><i class="fas fa-arrow-up"></i></span>
            </a>
        </div>

        <!-- مودال التبليغ -->
        <div v-if="showReportModal" class="modal" @click.self="closeReportModal">
          <div class="modal-content">
            <span class="close" @click="closeReportModal">&times;</span>
            <h3>سبب التبليغ</h3>
            <textarea v-model="reportReason" placeholder="اكتب سبب التبليغ..."></textarea>
            <div class="modal-buttons">
              <button class="send-btn" @click="submitReport">إرسال</button>
              <button class="cancel-btn" @click="closeReportModal">إلغاء</button>
            </div>
          </div>
        </div>


</template>

<script setup>
import { ref, onMounted, computed, reactive, watch, watchEffect } from 'vue'
import axios from 'axios'
import CryptoJS from 'crypto-js';

const lessonId = ref(null)
const questions = ref([])
const lesson = ref(null)
const selected = ref({})
const score = ref(0)
const activeModal = ref(null)
const csrf = document.querySelector('meta[name="csrf-token"]')?.content
const submit = ref(true)
const answeredQuestions = ref({})

const courses = ref([])
const books = ref([])
const lessons = ref([])

const selectedCourse = ref(null)
const selectedBook = ref(null)
const selectedLesson = ref(null)
const allQuestions = ref([])
const course = window.COURSE;
const loadingBooks = ref(false);
const loadingLessons = ref(false);
const showReportModal = ref(false)
const reportReason = ref('')
const reportQuizId = ref(null)

const openReportModal = (quizId) => {
  reportQuizId.value = quizId
  reportReason.value = ''
  showReportModal.value = true
}

const closeReportModal = () => {
  showReportModal.value = false
  reportQuizId.value = null
}

const submitReport = async () => {
  if (!reportReason.value.trim()) {
    alert("الرجاء كتابة سبب التبليغ");
    return;
  }
  try {
    await axios.post(`/quizzes/${reportQuizId.value}/report`, {
      _token: csrf,
      reason: reportReason.value
    });
    alert("تم إرسال التبليغ بنجاح");
    closeReportModal();
  } catch (error) {
    console.error("فشل إرسال التبليغ", error);
    alert("حدث خطأ أثناء إرسال التبليغ");
  }
}

const totalQuestions = computed(() => questions.value.length)

const toggleFavorite = async (quizId) => {
  try {
    const { data } = await axios.post(`/quizzes/${quizId}/favorite`, { _token: csrf });
    const i = questions.value.findIndex(q => q.id === quizId);
    if (i !== -1) {
      questions.value[i].is_favorite = !!data.is_favorite;
      // إذا كنا نعرض قائمة المفضلة فقط وحذفت عنصرًا منها، نشيله فورًا
      if (isShowingFavorites.value && !data.is_favorite) {
        questions.value.splice(i, 1);
        // حافظ على سلامة الصفحة بعد الحذف
        const total = Math.ceil(questions.value.length / questionsPerPage);
        if (currentPage.value > total) currentPage.value = Math.max(total, 1);
      }
    }
  } catch (error) {
    console.error("فشل تحديث المفضلة", error);
  }
};


const reportQuiz = async (quizId) => {
  if (!confirm("هل تريد التبليغ عن هذا السؤال؟")) return;
  try {
    await axios.post(`/quizzes/${quizId}/report`, {
      _token: csrf
    });
    alert("تم إرسال التبليغ بنجاح");
  } catch (error) {
    console.error("فشل إرسال التبليغ", error);
  }
};

const selectAnswer = (q, answer, index) => {
  selected.value[q.id] = answer
  answeredQuestions.value[q.id] = true
  updateScore()
  if (activeModal.value !== index) {
    activeModal.value = null
  }
}

const selectedBookTitle = computed(() => {
  const book = books.value.find(b => b.id === selectedBook.value);
  return book ? book.title : '';
});

const updateScore = () => {
  score.value = Object.keys(selected.value).reduce((sum, key) => {
    const question = questions.value.find(q => q.id == key)
    return sum + (selected.value[key] === question?.decryptedRightAnswer ? 1 : 0)
  }, 0)
}


const showModal = (index) => {
  activeModal.value = index
}

onMounted(() => {
  selectedCourse.value = window.COURSE_ID;
  fetchBooks();
  //loadAllQuestionsForCourse(selectedCourse.value);
});

watch(books, (newBooks) => {
  if (newBooks.length && !selectedBook.value) {
    selectedBook.value = newBooks[0].id; // يختار أول كتاب
    fetchLessons(); // يجيب دروسه
  }
});
watch(lessons, (newLessons) => {
  if (newLessons.length && !selectedLesson.value) {
    selectedLesson.value = newLessons[0].id; // يختار أول درس
    loadQuestions(); // يجيب الأسئلة
  }
});

const fetchCourses = async () => {
  try {
    const { data } = await axios.get('/api/courses');
    courses.value = data.map(c => ({
      id: c.id,
      title: c.title?.ar ?? 'بدون عنوان'
    }));
  } catch (e) {
    console.error('خطأ في جلب الدورات', e);
  }
};



const fetchBooks = async () => {
  loadingBooks.value = true;
  books.value = [];
  lessons.value = [];
  selectedBook.value = null;
  selectedLesson.value = null;

  try {
    const { data } = await axios.get(`/get-books/${selectedCourse.value}`);
    books.value = data.map(b => ({
      id: b.id,
      title: typeof b.title === 'object' ? b.title.ar : b.title
    }));
  } catch (e) {
    console.error('خطأ في جلب الوحدات', e);
  } finally {
    loadingBooks.value = false;
  }
};

const fetchLessons = async () => {
  loadingLessons.value = true;
  lessons.value = [];
  selectedLesson.value = null;

  try {
    const { data } = await axios.get(`/get-lessons/${selectedBook.value}`);
    lessons.value = data;
  } catch (e) {
    console.error('خطأ في جلب الدروس', e);
  } finally {
    loadingLessons.value = false;
  }
};


const showAnswerModal = ref(false)
const currentExplanation = ref('')

const openModal = (htmlContent) => {
  currentExplanation.value = htmlContent
  showAnswerModal.value = true
}

const closeModal = () => {
  showAnswerModal.value = false
  currentExplanation.value = ''
}
const currentPage = ref(1)
const questionsPerPage = 10

const paginatedQuestions = computed(() => {
  const start = (currentPage.value - 1) * questionsPerPage
  const end = start + questionsPerPage
  return questions.value.slice(start, end)
})

const totalPages = computed(() =>
  Math.ceil(questions.value.length / questionsPerPage)
)

const visiblePages = computed(() => {
  const pages = []
  const total = totalPages.value

  if (total <= 7) {
    // إظهار كل الأزرار لو عدد الصفحات قليل
    for (let i = 1; i <= total; i++) {
      pages.push(i)
    }
  } else {
    // إظهار صفحات معينة مع نقاط فاصلة
    pages.push(1)
    if (currentPage.value > 3) pages.push('...')

    const start = Math.max(2, currentPage.value - 1)
    const end = Math.min(total - 1, currentPage.value + 1)
    for (let i = start; i <= end; i++) {
      pages.push(i)
    }

    if (currentPage.value < total - 2) pages.push('...')
    pages.push(total)
  }

  return pages
})

const loadQuestions = async () => {
  try {
    const { data } = await axios.get(`/lesson/${selectedLesson.value}/quiz-data`)
    questions.value = data.questions.map((q, index) => {
      const decryptedAnswers = [
        decryptAES(q.answer0),
        decryptAES(q.answer1),
        decryptAES(q.answer2),
        decryptAES(q.answer3)
      ];
      const realBlock = {
        type: "real",
        class1: randomClassDiv("q-"),
        class2: randomClassDiv("q-"),
      };
      const fakeBlocks = Array.from(
        { length: Math.floor(Math.random() * 3) + 2 },
        () => ({
          type: "q",
          class1: randomClassDiv("q-"),
          class2: randomClassDiv("q-"),
          class3: randomClassDiv("exp-"),
          content: randomFakeContent()
        })
      );


      const blocks = shuffleArray([...fakeBlocks, realBlock]);

      return {
        ...q,
        decryptedAnswers,
        decryptedRightAnswer: decryptAES(data.answers[index]),
        right_answer: data.answers[index],
        is_favorite: !!q.is_favorite,
        is_reported: !!q.is_reported,
        expClass: randomClass(),
        blocks 
      };
    });

    lesson.value = data.lesson
    submit.value = data.submit
    currentPage.value = 1
    selected.value = {}
    answeredQuestions.value = {}
    score.value = 0
  } catch (e) {
    console.error('فشل تحميل الأسئلة', e)
  }
}


const loadAllQuestionsForCourse = async (courseId) => {
  try {
    const { data } = await axios.get(`/quizzes/by-course/${courseId}`);
    questions.value = data.questions.map((q, index) => ({
      ...q,
      decryptedAnswers: [
        decryptAES(q.answer0),
        decryptAES(q.answer1),
        decryptAES(q.answer2),
        decryptAES(q.answer3)
      ],
      decryptedRightAnswer: decryptAES(data.answers[index]),
      right_answer: data.answers[index],
      is_favorite: !!q.is_favorite,
      is_reported: !!q.is_reported,
      expClass: randomClass()
    }));

    course.value = data.course; // عشان تقدر تعرض عنوان الكورس
    currentPage.value = 1;
    selected.value = {};
    answeredQuestions.value = {};
    score.value = 0;
  } catch (e) {
    console.error('فشل تحميل الأسئلة', e);
  }
};



const isShowingFavorites = ref(false);
const lastContext = ref({ // لحفظ أين كنت
  mode: null,            // 'lesson' أو 'course'
  lessonId: null,
  courseId: null,
});

const loadFavoriteQuizzes = async () => {
  try {
    const { data } = await axios.get('/quizzes/favorites');
    if (!Array.isArray(data)) {
      alert('لم يتم استرجاع المفضلة. تأكد من تسجيل الدخول.');
      return;
    }

    lastContext.value = {
      mode: selectedLesson.value ? 'lesson' : (selectedCourse.value ? 'course' : null),
      lessonId: selectedLesson.value ?? null,
      courseId: selectedCourse.value ?? null,
    };

questions.value = data.map((q, index) => {
  const decryptedAnswers = [
    decryptAES(q.answer0),
    decryptAES(q.answer1),
    decryptAES(q.answer2),
    decryptAES(q.answer3)
  ];

  const realBlock = {
    type: "real",
    class1: randomClassDiv("q-"),
    class2: randomClassDiv("q-"),
  };
  const fakeBlocks = Array.from(
    { length: Math.floor(Math.random() * 3) + 2 },
    () => ({
      type: "q",
      class: randomClassDiv("q-"),
      content: randomFakeContent()
    })
  );
  const blocks = shuffleArray([...fakeBlocks, realBlock]);

  return {
    ...q,
    decryptedAnswers,
    decryptedRightAnswer: decryptAES(q.right_answer),
    right_answer: q.right_answer,
    is_favorite: !!q.is_favorite,
    is_reported: !!q.is_reported,
    expClass: randomClass(),
    blocks
  };
});

    isShowingFavorites.value = true;
    currentPage.value = 1;
    selected.value = {};
    answeredQuestions.value = {};
    score.value = 0;
  } catch (e) {
    if (e?.response?.status === 401) {
      alert('الرجاء تسجيل الدخول لعرض المفضلة.');
    } else {
      console.error('فشل جلب المفضلة', e);
      alert('حدث خطأ أثناء جلب المفضلة');
    }
  }
};


const reloadCurrentContext = async () => {
  isShowingFavorites.value = false;
  // ارجع حسب السياق السابق
  if (lastContext.value.mode === 'lesson' && lastContext.value.lessonId) {
    selectedLesson.value = lastContext.value.lessonId;
    await loadQuestions();
  } else if (lastContext.value.mode === 'course' && lastContext.value.courseId) {
    await loadAllQuestionsForCourse(lastContext.value.courseId);
  } else {
    // ما في سياق: فقط نظّف
    questions.value = [];
  }
};


const showCommentsModal = ref(false)
const activeQuizId = ref(null)
const comments = ref([])
const draftComment = ref('')
const replyParentId = ref(null)
const replyDraft = ref('')
const editId = ref(null)
const editBody = ref('')
const currentUserId = window.AUTH_ID || null
const isAdmin = window.AUTH_IS_ADMIN || false
const commentsPage   = ref(1)
const commentsPer    = 5
const hasMore        = ref(true)
const loadingMore    = ref(false)
const isToggling = ref({})
const loadingState = ref({})

const commentsList   = ref(null)

async function openComments(quizId){
  activeQuizId.value = quizId
  showCommentsModal.value = true
  await loadComments(true)
  await preloadFollowForVisible()
}

function collectUserIdsFromComments(list){
  const ids = new Set()
  for (const c of list){
    if (c?.user?.id) ids.add(c.user.id)
    if (Array.isArray(c.children)){
      for (const r of c.children){
        if (r?.user?.id) ids.add(r.user.id)
      }
    }
  }
  return [...ids]
}

async function preloadFollowForVisible(){
  const ids = collectUserIdsFromComments(comments.value)
  await Promise.all(ids.map(id => ensureFollowState({ id })))
}

watch(comments, async (newList) => {
  const ids = collectUserIdsFromComments(newList)
  for (const id of ids) {
    await ensureFollowState({ id })
  }
}, { deep: true })


function closeComments(){
  showCommentsModal.value = false
  activeQuizId.value = null
  comments.value = []
  draftComment.value = ''
  cancelReply()
  cancelEdit()
}

async function loadComments(reset = true){
  if (reset) {
    commentsPage.value = 1
    hasMore.value = true
    comments.value = []
  }
  const { data } = await axios.get(
    `/comments/${activeQuizId.value}?page=${commentsPage.value}&per_page=${commentsPer}`
  )
  // دمج النتائج
  comments.value = reset ? data.data : [...comments.value, ...data.data]
  hasMore.value = !!data.next_page_url
}

async function loadMoreComments(){
  if (loadingMore.value || !hasMore.value) return
  loadingMore.value = true
  try {
    commentsPage.value += 1
    await loadComments(false)
  } finally {
    loadingMore.value = false
  }
}

function onCommentsScroll(e){
  const el = e.target
  const nearBottom = el.scrollTop + el.clientHeight >= el.scrollHeight - 50
  if (nearBottom) loadMoreComments()
}

async function addComment(){
  try {
    const { data: newComment } = await axios.post('/comments', {
      quiz_id: activeQuizId.value,
      body: draftComment.value
    })
    // أحيانًا الـ API لا يعيد children => نضمن وجودها
    newComment.children = newComment.children || []

    // نضيفه أعلى القائمة بدون loadComments()
    comments.value = [newComment, ...comments.value]
    draftComment.value = ''
  } catch (e) {
    console.error('فشل إضافة التعليق', e)
    alert('تعذّر إضافة التعليق')
  }
}

function startReply(parentId){
  replyParentId.value = parentId
  replyDraft.value = ''
}
function cancelReply(){
  replyParentId.value = null
  replyDraft.value = ''
}

async function submitReply(parentId){
  try {
    const { data: newReply } = await axios.post('/comments', {
      quiz_id: activeQuizId.value,
      parent_id: parentId,
      body: replyDraft.value
    })
    // ضف الرد محليًا داخل children للأب
    const parent = comments.value.find(c => c.id === parentId)
    if (parent) {
      const children = parent.children ? [...parent.children] : []
      parent.children = [...children, newReply] // تبديل المرجع لضمان reactivity
    }
    cancelReply()
  } catch (e) {
    console.error('فشل إضافة الرد', e)
    alert('تعذّر إضافة الرد')
  }
}

function startEdit(c){
  editId.value = c.id
  editBody.value = c.body
}
function cancelEdit(){
  editId.value = null
  editBody.value = ''
}

async function saveEdit(id){
  try {
    const { data: updated } = await axios.put(`/comments/${id}`, { body: editBody.value })
    // حدّث داخل الشجرة
    updateCommentInTree(comments.value, updated)
    cancelEdit()
  } catch (e) {
    console.error('فشل تعديل التعليق', e)
    alert('تعذّر تعديل التعليق')
  }
}

async function removeComment(id){
  if(!confirm('حذف التعليق؟')) return
  try {
    await axios.delete(`/comments/${id}`)
    removeCommentFromTree(comments.value, id)
  } catch (e) {
    console.error('فشل حذف التعليق', e)
    alert('تعذّر حذف التعليق')
  }
}

function escapeHtml(str){
  return str
}

function updateCommentInTree(list, updated){
  for (let i = 0; i < list.length; i++){
    const node = list[i]
    if (node.id === updated.id){
      // حافظ على الردود الموجودة
      const keepChildren = node.children || []
      list[i] = { ...node, ...updated, children: keepChildren }
      return true
    }
    if (node.children && node.children.length){
      // انسخ children لتفعيل reactivity عند التعديل العميق
      const found = updateCommentInTree(node.children = [...node.children], updated)
      if (found) return true
    }
  }
  return false
}

function removeCommentFromTree(list, id){
  const idx = list.findIndex(n => n.id === id)
  if (idx !== -1){
    list.splice(idx, 1)
    return true
  }
  for (const node of list){
    if (node.children && node.children.length){
      const removed = removeCommentFromTree(node.children, id)
      if (removed){
        // تأكد أن تغيير المرجع يحصل
        node.children = [...node.children]
        return true
      }
    }
  }
  return false
}

const followState = ref({}) // { [userId]: { following: bool, followers: n, followings: n } }

async function ensureFollowState(u){
  if (!u?.id) return;

  // لو الحالة موجودة لا تعيد جلبها (تجنّب الكتابة فوق حالة متغيرة لتوّها)
  if (followState.value[u.id]) return;

  // لو فيه طلب جارٍ لنفس المستخدم، لا تبدأ واحد جديد
  if (loadingState.value[u.id]) return;
  loadingState.value[u.id] = true;

  try {
    const [{data: st}, {data: cnt}] = await Promise.all([
      axios.get(`/users/${u.id}/follow-status`),
      axios.get(`/users/${u.id}/follow-counts`),
    ]);

    // قبل الكتابة تحقّق: لو صارت الحالة موجودة (مثلًا بسبب toggle) لا تكتب فوقها
    if (!followState.value[u.id]) {
      followState.value[u.id] = { following: !!st.following, ...cnt };
    }
  } finally {
    loadingState.value[u.id] = false;
  }
}

async function toggleFollow(user) {
  if (!user?.id) return;
  if (isToggling.value[user.id]) return;
  isToggling.value[user.id] = true;

  // تأكّد من وجود حاوية حالة
  if (!followState.value[user.id]) {
    followState.value[user.id] = { following: false, followers: 0, followings: 0 };
  }

  const prev = followState.value[user.id].following;

  // تحديث تفاؤلي
  followState.value[user.id] = {
    ...followState.value[user.id],
    following: !prev,
    followers: (followState.value[user.id].followers ?? 0) + (!prev ? 1 : -1),
  };

  try {
    const { data } = await axios.post(`/users/${user.id}/follow-toggle`, { _token: csrf });

    // ثبّت نتيجة الخادم
    followState.value[user.id] = {
      ...followState.value[user.id],
      following: !!data.following,
      // لو أعطيتَ الأعداد من السيرفر حدثها هنا، وإلا اتركها كما هي
      // followers: data.followers,
    };

    // مهم: تجاهَل أي ensureFollowState قد يعود متأخرًا
    // أسهل طريقة: علّم أن الحالة "معبأة" الآن كي لا يكتب ensureFollowState فوقها
    // (نحن بالفعل لا نكتب إن كانت موجودة، كما عدّلنا بالأعلى)
  } catch (e) {
    console.error('خطأ في المتابعة', e);
    // ارجاع تفاؤلي
    followState.value[user.id] = {
      ...followState.value[user.id],
      following: prev,
      followers: (followState.value[user.id].followers ?? 0) + (prev ? 1 : -1),
    };
  } finally {
    isToggling.value[user.id] = false;
  }
}

async function preloadFollowState() {
  const ids = [...new Set(comments.value.map(c => c.user?.id).filter(Boolean))];
  for (const id of ids) {
    if (!followState.value[id]) {
      const { data } = await axios.get(`/users/${id}/follow-status`);
      followState.value[id] = { following: data.following, followers: 0, followings: 0 };
    }
  }
}

// عند فتح المودال، حمّل الحالة لأول مرة لكل أسماء معروضة
watch(showCommentsModal, async (open) => {
  if (open) {
    // انتظر تحميل comments ثم دوّر على المستخدمين الفريدين
    setTimeout(async () => {
      const ids = [...new Set(comments.value.map(c => c.user?.id).filter(Boolean))]
      for (const id of ids) {
        await ensureFollowState({id})
      }
    }, 0)
  }
})

import { nextTick } from 'vue' // تأكد الاستيراد موجود

// اقرأ question_id من الـ URL مرة واحدة
const targetQuestionId = (() => {
  const p = new URLSearchParams(window.location.search);
  const v = p.get('question_id');
  return v ? Number(v) : null;
})();

// دالة تركيز وتمييز السؤال المطلوب
const focusQuestionById = async (targetId) => {
  if (!targetId) return;

  // ابحث عن موضع السؤال داخل القائمة الكاملة
  const pos = questions.value.findIndex(q => Number(q.id) === Number(targetId));
  if (pos === -1) return;

  // احسب رقم الصفحة التي تحتوي السؤال
  const pageIndex = Math.floor(pos / questionsPerPage) + 1;

  // غيّر الصفحة إذا لزم
  if (currentPage.value !== pageIndex) {
    currentPage.value = pageIndex;
  }

  // انتظر الرندر ثم مرّر إليه وميّزه
  await nextTick();

  const scrollToTarget = () => {
    const el = document.getElementById(`question-${targetId}`);
    if (el) {
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      el.classList.add('flash-question');
      setTimeout(() => el.classList.remove('flash-question'), 9000);
      return true;
    }
    return false;
  };

  // حاول فورًا، وإن ما لقيته (لتأخر الرندر) أعد المحاولة لغاية 8 ثوانٍ
  if (!scrollToTarget()) {
    const start = Date.now();
    const timer = setInterval(() => {
      if (scrollToTarget() || Date.now() - start > 8000) {
        clearInterval(timer);
      }
    }, 200);
  }
};

function scrambleHtmlSafe(html) {
  // حرف صفر العرض
  const zw = '\u200B';

  // إذا النص فارغ
  if (!html) return '';

  // حلل الـ HTML إلى DOM
  const parser = new DOMParser();
  const doc = parser.parseFromString(`<div id="wrap">${html}</div>`, 'text/html');
  const root = doc.getElementById('wrap');

  // مسح نصوص داخل العقد فقط
  const walker = doc.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
  const nodes = [];
  let node;
  while ((node = walker.nextNode())) nodes.push(node);

  // عدّل كل نص بوضع حرف zero-width بين الأحرف
  for (const tNode of nodes) {
    const txt = tNode.nodeValue;
    if (!txt.trim()) continue; // تجاهل النصوص الفارغة/المساحات فقط لو حبيت
    // ضع حرف صفري بعد كل حرف (أو أي استراتيجية أخرى)
    tNode.nodeValue = txt.split('').join(zw);
  }

  return root.innerHTML;
}

const AES_KEY = CryptoJS.enc.Utf8.parse(window.AES_KEY.trim());
const AES_IV  = CryptoJS.enc.Utf8.parse(window.AES_IV.trim());

function decryptAES(cipherText) {
  try {

    const encryptedHexStr = CryptoJS.enc.Base64.parse(cipherText);

    const cipherParams = CryptoJS.lib.CipherParams.create({
      ciphertext: encryptedHexStr
    });

    const decrypted = CryptoJS.AES.decrypt(cipherParams, AES_KEY, {
      iv: AES_IV,
      mode: CryptoJS.mode.CBC,
      padding: CryptoJS.pad.Pkcs7
    });

    const result = decrypted.toString(CryptoJS.enc.Utf8);
    return result || '[تعذر]';
  } catch (e) {
    console.error("فشل فك التشفير:", e);
    return "[تعذر]";
  }
}


const randomSalt = reactive({})

watchEffect(() => {
  const sessionKey = Date.now().toString()
  for (const q of questions.value) {
    if (!randomSalt[q.id]) {
      randomSalt[q.id] = CryptoJS.SHA1(q.id + sessionKey).toString().slice(0, 8)
    }
  }
})

function randomClass(prefix = 'exp') {
  return prefix + '-' + Math.random().toString(36).substring(2, 8);
}

function randomClassDiv(prefix = 'q-') {
  return prefix + Math.random().toString(36).substring(2, 8);
}

function randomFakeContent() {
  const phrases = [
    "التعليم هو الركيزة الأساسية لتطور المجتمعات وتقدمها",
    "المعرفة قوة والفكر أساس النهضة الحضارية",
    "الطالب المجتهد يبني مستقبله بخطوات ثابتة وواثقة",
    "التقنية الحديثة أداة فاعلة في تسهيل عملية التعلم",
    "المعلم القدوة يزرع في طلابه حب العلم والانضباط",
    "القراءة الواعية توسع مدارك العقل وتنمي الإبداع",
    "التعلم التعاوني يعزز روح الفريق والعمل المشترك",
    "النجاح نتيجة طبيعية للجد والاجتهاد والمثابرة"
  ];

  // اختر جملة عشوائية
  let text = phrases[Math.floor(Math.random() * phrases.length)];

  // أضف zero-width space بين بعض الحروف
  const zw = "\u200B";
  text = text.split('').map(ch => (Math.random() > 0.3 ? ch + zw : ch)).join('');

  // كررها عدة مرات لتكون طويلة
  return text.repeat(2 + Math.floor(Math.random() * 3));
}


function buildBlocks(q) {
  const questionText = scrambleHtmlSafe(decryptAES(q.question));

  // عناصر وهمية
  const fakes = Array.from(
    { length: Math.floor(Math.random() * 3) + 2 },
    () => ({
      type: "q",
      class: randomClassDiv("q-") + " hidden-fake",
      content: randomFakeContent()
    })
  );

  // النص الحقيقي
  const real = {
    type: "real",
    class1: randomClassDiv("q-"),
    class2: randomClassDiv("q-"),
  };

  // خلط
  return shuffleArray([...fakes, real]);
}


function shuffleArray(arr) {
  for (let i = arr.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [arr[i], arr[j]] = [arr[j], arr[i]];
  }
  return arr;
}

function scrambleText(str) {
  if (!str) return '';
  // حرف صفر العرض
  const zw = '\u200B';
  // اقلب النص أو بدّل أحرف
  return str
    .split('')
    .map(ch => (Math.random() > 0.5 ? ch + zw : ch))
    .join('');
}

</script>

<style scoped>
.rightA {
  background-color: #428542;
  color: white;
}
.wrongA {
  background-color: #e26e6e;
  color: white;
}
.text-btn {
  background: linear-gradient(135deg, #6366f1, #8b5cf6); /* تدرج أرجواني/نيلي */
  color: white;
  border: none;
  border-radius: 3px;
  padding: 2px 4px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
}

.text-btn:hover {
  background: linear-gradient(135deg, #4f46e5, #7c3aed);
  transform: translateY(-1px);
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
}

.modal {
  position: fixed;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  pointer-events: all;
}

.modal-content {
    background-color: #fefefe;
    margin: auto;
    padding: 20px;
    border: 1px solid #888;
    width: 55%;
}
.close {
  position: absolute;
  top: 10px;
  left: 15px;
  font-size: 28px;
  font-weight: bold;
  cursor: pointer;
}

.explanation-box {
  background-color: #f0f4ff;
  border: 1px solid #c7d2fe;
  padding: 10px;
  border-radius: 6px;
  font-size: 15px;
  line-height: 1.6;
  direction: rtl;
}
   .main-f {
        background-color: #fff;
        padding: 15px;
        border: 1px solid #ededd7;
        margin-left: 1rem;
        margin-right: 1rem;
        width: 97%!important;
    }

@media screen and (max-width: 1024px) {
    .container {
        width: 100%;
        margin: auto;
    }

    .main-f {
        width: 90%;
    }

    .modal-content {
        width: 77%;
    }
}

@media screen and (max-width: 768px) {
    .container {
        width: 100%;
        margin: auto;
    }

    .main-f {
        width: 90%;
    }

    .modal-content {
        width: 77%;
    }
}

@media screen and (max-width: 640px) {
    .container {
        width: 100%;
        margin: auto;
    }

    .main-f {
        width: 90%;
    }

    .modal-content {
        width: 77%;
    }
}

@media screen and (max-width: 480px) {
    .container {
        width: 100%;
        margin: auto;
    }

    .modal-content {
        width: 77%;
    }
}

@media screen and (max-width: 320px) {
    .container {
        width: 100%;
        margin: auto;
    }

    .main-f {
        width: 90%;
    }

    .modal-content {
        width: 77%;
    }
}

.pagination-controls {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 1rem;
}

.page-btn {
  background-color: #e5e7eb;
  color: #333;
  border: none;
  padding: 6px 12px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 500;
  transition: 0.3s ease;
  min-width: 36px;
  text-align: center;
}

.page-btn.active {
  background-color: #6366f1;
  color: white;
}

.page-btn:hover:not(:disabled):not(.dots) {
  background-color: #c7d2fe;
}

.page-btn.dots {
  cursor: default;
  background: none;
  color: #999;
}

.page-btn:disabled {
  background-color: #ddd;
  color: #888;
  cursor: not-allowed;
}

.main-head {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 1000;
  background-color: #5524a5!important;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  margin: 0px;
  border-radius: 0px;
}
.scroll-to-top {
  position: fixed;
  bottom: 24px;   /* = 6 * 4px (tailwind: bottom-6) */
  left: 24px;    /* = 6 * 4px (tailwind: right-6) */
  z-index: 9999;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  background-color: #2563eb; /* blue-600 */
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 9999px;
  box-shadow: 0 4px 6px rgba(0,0,0,0.2);
  cursor: pointer;
  transition: background-color 0.3s ease;
}

.scroll-to-top:hover {
  background-color: #1d4ed8; /* darker blue */
}
  .select-row {
    display: flex;
    flex-wrap: wrap; /* في الشاشات الصغيرة تنزل القوائم تحت */
    gap: 10px;       /* مسافة بين العناصر */
    margin: 17px;
  }

  /* كل قائمة لها نفس الحجم */
  .select-row .select-group {
    flex: 1;
    min-width: 200px; /* أقل عرض لكل قائمة */
  }

  /* تعديل select ليكون بنفس الارتفاع */
  .select-row select {
    width: 100%;
    padding: 6px;
    box-sizing: border-box;
  }

  .select-row label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
  }

.question-actions {
  position: absolute;
  top: 8px;
  left: 8px; /* في RTL سيكون أقصى اليسار */
  gap: 10px;
}
fieldset {
  position: relative;
}

.action-btn {
  background: none;
  border: none;
  cursor: pointer;
  font-size: 16px;
  color: #5524a5!important;
  margin: 0px 0px 0px 5px;
}

.action-btn-report {
  background: none;
  border: none;
  cursor: pointer;
  font-size: 16px;
  color: #5524a5bd!important;
}

.action-btn.favorite:hover i {
  color: #5524a5!important; /* أحمر */
}

.action-btn-report.report:hover i {
  color: #ca8a04; /* أصفر */
}
.modal {
  position: fixed;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
}

.modal-content {
  background: #fff;
  padding: 20px;
  border-radius: 8px;
  width: 90%;
  max-width: 400px;
  position: relative;
  box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.close {
  position: absolute;
  top: 10px;
  left: 15px;
  font-size: 20px;
  font-weight: bold;
  cursor: pointer;
  color: #555;
}

.close:hover {
  color: #000;
}

.modal-content h3 {
  margin-bottom: 10px;
  font-size: 18px;
  color: #333;
}

.modal-content textarea {
  width: 100%;
  min-height: 80px;
  resize: vertical;
  padding: 8px;
  font-size: 14px;
  border: 1px solid #ccc;
  border-radius: 4px;
  box-sizing: border-box;
}

.modal-buttons {
  margin-top: 12px;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.modal-buttons button {
  padding: 6px 14px;
  border: none;
  border-radius: 4px;
  font-size: 14px;
  cursor: pointer;
}

.modal-buttons .send-btn {
  background-color: #d33;
  color: #fff;
}

.modal-buttons .cancel-btn {
  background-color: #ccc;
  color: #000;
}

.modal-buttons button:hover {
  opacity: 0.9;
}
.favorites-bar {
  display: flex;
  gap: 8px;
  margin: 12px 16px;
}

.fav-btn {
  background-color: #fdfdfd;
  color: #000000;
  border: 1px solid #5524a5;
  padding: 6px 12px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 500;
}

.fav-btn:hover {
  /* background-color: #1e4fd1; */
}
 
.fav-btn.alt {
 /*  background-color: #6b7280; */ /* رمادي */
}
 /* 
.fav-btn.alt:hover {
  background-color: #565e6a;
}
*/

/* ===== Modal ===== */
.modal-backdrop{
  position: fixed; inset: 0;
  background: rgba(0,0,0,.45);
  display: flex; align-items: center; justify-content: center;
  z-index: 1000;
}
.modal-panel{
  width: min(820px, 95vw);
  max-height: 100vh;
  overflow: auto;
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(0,0,0,.15);
  padding: 16px;
  direction: rtl; /* علشان العربي */
}
.modal-head{
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 12px;
}
.modal-head h3{ margin: 0; font-size: 18px }
.modal-head button{
  background: transparent; border: 0; font-size: 22px; cursor: pointer; line-height: 1;
}

/* ===== Buttons / Links ===== */
.text-btn{
  background: #fff; color: #222;
  border: 1px solid #ddd;
  padding: 8px 12px; border-radius: 8px;
  font-weight: 600; cursor: pointer;
}
.text-btn:hover{ background: #f6f6f6 }
.text-btn.primary{ background:#1565d8; color:#fff; border-color:#1565d8 }
.text-btn.primary:hover{ filter: brightness(.95) }
.text-btn.danger{ background:#fff; color:#d32f2f; border-color:#e0b7b7 }
.text-btn.danger:hover{ background:#fdecec }

/* ===== Comment Composer ===== */
.new-comment textarea,
.reply-box textarea,
.comment-item textarea{
  width: 100%; min-height: 76px;
  padding: 10px 12px; border-radius: 10px;
  border: 1px solid #ddd; resize: vertical;
  font-family: inherit; font-size: 14px;
}

/* ===== Comment List ===== */
.comments-list{
   margin-top: 12px;
   max-height: 60vh;
   overflow: auto;
    }

.comment-item{
  border: 1px solid #eee; border-radius: 12px;
  padding: 10px; margin: 12px 0;
  background: #fff;
}
.comment-header{
  display: flex; gap: 10px; align-items: baseline;
  margin-bottom: 6px;
}
.comment-header strong{ font-size: 14px }
.comment-header small{ color: #777 }

.comment-body{ white-space: pre-wrap; line-height: 1.7; margin: 6px 0 10px }

/* أزرار التعليق */
.comment-actions{ display: flex; gap: 8px; flex-wrap: wrap; font-size: 12px; }
.comment-actions button{ padding: 6px 10px }

/* Replies */
.replies{
  margin-top: 8px; padding-right: 12px;
  border-right: 3px solid #f1f1f1; /* RTL */
  margin-right: 20px;
}
.reply{ margin-top: 8px }

/* شريط أزرار تحت الشرح */
.actions-row{ display: flex; gap: 8px; margin-top: 8px }

/* Helpers */
.mt-2{ margin-top: 8px }
.p-2{ padding: 8px }

.user-link { color:#1565d8; text-decoration:none }
.user-link:hover { text-decoration:underline }

.flash-question {
  outline: 3px solid gold;
  border-radius: 8px;
  transition: outline-color 0.3s ease;
}

.explanation-text {
  white-space: pre-wrap; /* يحافظ على الأسطر والمسافات */
  word-break: break-word; /* يمنع النص من الخروج خارج الإطار */
}

[class^="q-"] {
  font-size: large;
  padding-bottom: 1rem;
  font-weight: bold;
  margin-top: 10px;

  /* خصائص explanation-text */
  white-space: pre-wrap;
  word-break: break-word;
  user-select: none;
  -webkit-user-select: none;
  -moz-user-select: none;
}

/* تخفي العناصر الوهمية فقط */
.hidden-fake {
  display: none !important;
  visibility: hidden !important;
}
</style>
