<x-web.layout>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <div class="profile-page" dir="rtl">
      <header class="profile-header">
        <div class="title-wrap" style="margin-top: 100px">
            <div class="avatar" aria-hidden="true">
            {{ mb_substr($user->name, 0, 1) }}
            </div>
            <div class="title-side">
            <h2 class="profile-name">{{ $user->name }}</h2>
            <div class="profile-meta">
                <i class='bx bx-time-five'></i>
                <span>انضم {{ $user->created_at->diffForHumans() }}</span>
            </div>
            </div>
    
            @auth
            @if(auth()->id() !== $user->id)
            <form id="followForm" method="POST" action="{{ route('follow.toggle', $user) }}" class="follow-form">
                @csrf
                <button type="submit" class="btn-follow {{ auth()->user()->isFollowing($user) ? 'is-following' : '' }}">
                    <i class='bx {{ auth()->user()->isFollowing($user) ? "bx-user-minus" : "bx-user-plus" }}'></i>
                    <span>{{ auth()->user()->isFollowing($user) ? 'إلغاء المتابعة' : 'متابعة' }}</span>
                </button>
            </form>
            @endif
            @endauth
        </div>
      </header>
  
      <section class="stats-grid">
        <div class="stat-card">
          <div class="stat-top">
            <span class="label">المتابعون</span>
            <i class='bx bxs-group'></i>
          </div>
          <div class="value">{{ $followers }}</div>
        </div>
  
            @php
            $followingsUrl = route('follow.followings', $user);
            $isMe = auth()->check() && auth()->id() === $user->id;
            @endphp

            <div class="stat-card followings-card"
                role="button" tabindex="0"
                data-url="{{ $followingsUrl }}"
                data-is-me="{{ $isMe ? '1' : '0' }}"
                aria-label="عرض المتابَعين">
            <div class="stat-top">
                <span class="label">تتابع</span>
                <i class='bx bxs-user-check'></i>
            </div>
            <div class="value" id="followingsCounter">{{ $followings }}</div>
            </div>

        <div class="stat-card">
          <div class="stat-top">
            <span class="label">الردود</span>
            <i class='bx bxs-message-dots'></i>
          </div>
          <div class="value">{{ $replies }}</div>
        </div>
  
        <div class="stat-card">
          <div class="stat-top">
            <span class="label">التعليقات</span>
            <i class='bx bxs-comment-detail'></i>
          </div>
          <div class="value">{{ $commentsCount }}</div>
        </div>
      </section>
  
      <section class="section-head">
        <h3><i class='bx bx-comment-detail'></i> جميع التعليقات</h3>
    </section>
    
    @if($allComments->count())
        <ul class="notif-list">
            @foreach($allComments as $comment)
                @php
                    $quiz   = $comment->quiz;
                    $lesson = $quiz?->lesson;
                    $book   = $lesson?->book;
                    $course = $book?->course;
                    $link   = ($quiz && $course) 
                                ? route('course.quiz', ['slug' => $course->slug, 'question_id' => $quiz->id])
                                : '#';
                @endphp
    
    <li class="notif-row" data-comment-id="{{ $comment->id }}" data-parent-id="{{ $comment->parent_id }}">
        <a href="{{ $link }}" class="notif-item">
          <div class="notif-icon">
            <i class='bx bxs-message-dots'></i>
          </div>
      
          <div class="notif-content">
            <div class="notif-line">
              <span class="notif-label">
                {{ \Illuminate\Support\Str::limit(strip_tags($comment->body), 100) }}
              </span>
            </div>
            <div class="notif-meta">
              <i class='bx bx-time-five'></i>
              <time>{{ $comment->created_at->diffForHumans() }}</time>
            </div>
          </div>
      
          {{-- هنا الإجراءات داخل نفس العنصر --}}
          <div class="notif-actions">
            <span class="action reply-action">رد</span>
      
            @if(auth()->check() && (auth()->id() === $comment->user_id || auth()->user()->is_admin))
              <span
                class="action danger delete-btn"
                data-id="{{ $comment->id }}"
                data-url="{{ route('comments.destroy', $comment) }}"
              >حذف</span>
            @endif
          </div>
      
          <div class="notif-chevron">
            <i class='bx bx-chevron-left'></i>
          </div>
        </a>
      </li>
      
            @endforeach

        </ul>
    
        <div class="notif-pagination">
            {{ $allComments->links() }}
        </div>
    @else
        <div class="notif-empty">
            <i class='bx bxs-inbox'></i>
            <p>لا توجد تعليقات حالياً</p>
        </div>
    @endif
</div>    

<div id="followingsModal" class="modal hidden">
    <div class="modal-backdrop"></div>
    <div class="modal-panel">
      <div class="modal-head">
        <strong>قائمة المتابَعين</strong>
        <button class="modal-close" aria-label="إغلاق">&times;</button>
      </div>
      <div id="followingsList" class="users-list"></div>
      <button id="loadMoreFollowings" class="load-more" style="display:none">تحميل المزيد</button>
    </div>
  </div>
  
</x-web.layout>

<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  // تهيئة axios و CSRF
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  if (csrf) axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf;
  axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

  /* ===== متابعة/إلغاء المتابعة (محمي) ===== */
  const followForm = document.getElementById('followForm');
  if (followForm) {
    followForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = followForm.querySelector('button');
      try {
        const res = await fetch(followForm.action, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': followForm.querySelector('[name=_token]').value, 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (data.following) {
          btn.classList.add('is-following');
          btn.querySelector('i').className = 'bx bx-user-minus';
          btn.querySelector('span').textContent = 'إلغاء المتابعة';
        } else {
          btn.classList.remove('is-following');
          btn.querySelector('i').className = 'bx bx-user-plus';
          btn.querySelector('span').textContent = 'متابعة';
        }
      } catch (err) { console.error(err); }
    });
  }

  /* ===== مودال تتابع (محمي بالعناصر) ===== */
  const followingsCard = document.querySelector('.followings-card');
  const modal = document.getElementById('followingsModal');
  const listEl = document.getElementById('followingsList');
  const loadMoreBtn = document.getElementById('loadMoreFollowings');
  const closeBtn = modal ? modal.querySelector('.modal-close') : null;
  const counterEl = document.getElementById('followingsCounter');

  let nextUrl = null, isMe = false;

  function openModal(){ modal?.classList.remove('hidden'); }
  function closeModal(){ if (!modal) return; modal.classList.add('hidden'); if (listEl) listEl.innerHTML=''; nextUrl=null; }
  function addUserRow(u){
    if (!listEl) return;
    const row = document.createElement('div');
    row.className = 'user-row';
    row.dataset.uid = u.id;
    row.innerHTML = `
      <div class="user-name">${u.name}</div>
      <div class="user-actions">
        <button class="${u.followed_by_me ? 'danger' : ''}" data-action="toggle" data-following="${u.followed_by_me ? 1 : 0}">
          ${u.followed_by_me ? 'إلغاء المتابعة' : 'متابعة'}
        </button>
      </div>`;
    listEl.appendChild(row);
  }
  async function loadFollowings(url){
    try{
      const { data } = await axios.get(url);
      (data?.data || []).forEach(addUserRow);
      nextUrl = data?.next_page_url || null;
      if (loadMoreBtn) loadMoreBtn.style.display = nextUrl ? 'block' : 'none';
    }catch(e){ console.error(e); alert('تعذّر تحميل القائمة'); }
  }
  async function toggleFollow(userId, btn){
    try{
      const res = await axios.post(`/users/${userId}/follow-toggle`);
      const following = !!res.data.following;
      btn.dataset.following = following ? 1 : 0;
      btn.textContent = following ? 'إلغاء المتابعة' : 'متابعة';
      btn.classList.toggle('danger', following);
      if (isMe && counterEl) {
        const current = parseInt(counterEl.textContent.trim(), 10) || 0;
        counterEl.textContent = following ? current + 1 : Math.max(0, current - 1);
      }
    }catch(e){
      if (e?.response?.status === 401) return alert('سجّل الدخول أولاً');
      console.error(e); alert('تعذّر تغيير المتابعة');
    }
  }

  if (followingsCard && modal && listEl && loadMoreBtn && closeBtn) {
    followingsCard.addEventListener('click', () => {
      const url = followingsCard.getAttribute('data-url');
      isMe = followingsCard.getAttribute('data-is-me') === '1';
      if (!url) return;
      openModal(); loadFollowings(url);
    });
    followingsCard.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); followingsCard.click(); }
    });
    closeBtn.addEventListener('click', closeModal);
    modal.querySelector('.modal-backdrop').addEventListener('click', closeModal);
    loadMoreBtn.addEventListener('click', () => { if (nextUrl) loadFollowings(nextUrl); });
    listEl.addEventListener('click', (e) => {
      const btn = e.target.closest('button[data-action="toggle"]');
      if (!btn) return;
      const row = btn.closest('.user-row');
      const uid = row?.dataset.uid;
      if (!uid) return;
      toggleFollow(uid, btn);
    });
  }

  /* ===== حذف التعليقات (يبقى شغّال) ===== */
  const list = document.querySelector('.notif-list');
  if (list) {
    const repliesValueEl  = document.querySelector('.stat-card:nth-of-type(3) .value');
    const commentsValueEl = document.querySelector('.stat-card:nth-of-type(4) .value');
    const toInt = el => el ? parseInt(el.textContent.trim(), 10) || 0 : 0;
    const setInt = (el,v) => { if (el) el.textContent = v };

    function removeCommentFromList(id){
      const li = document.querySelector(`li[data-comment-id="${id}"]`);
      if (!li) return;
      const parentId = li.getAttribute('data-parent-id');
      li.remove();
      setInt(commentsValueEl, Math.max(0, toInt(commentsValueEl) - 1));
      if (parentId) setInt(repliesValueEl, Math.max(0, toInt(repliesValueEl) - 1));
    }

    async function removeComment(id, url) {
      if (!confirm('حذف التعليق؟')) return;
      try {
        await axios.delete(url || `/comments/${id}`).catch(async (err) => {
          if (err?.response && (err.response.status === 405 || err.response.status === 404)) {
            await axios.post(url || `/comments/${id}`, new URLSearchParams({ _method: 'DELETE' }));
          } else { throw err; }
        });
        removeCommentFromList(id);
      } catch (e) {
        console.error('فشل حذف التعليق', e?.response?.status, e?.response?.data || e);
        alert('تعذّر حذف التعليق');
      }
    }

    list.addEventListener('click', (e) => {
      const btn = e.target.closest('.delete-btn');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation();
      const id  = btn.getAttribute('data-id');
      const url = btn.getAttribute('data-url');
      if (!id) return;
      removeComment(id, url);
    });
  }
});
</script>



<style>
/* ===== Profile Page ===== */
:root{

  --muted: #8a8f98;
  --text: #e8eaf0;
  --accent: #6aa9ff;
  --accent-2: #7ee787;
  --border: #dee0e3;
}
.profile-page{ max-width: 980px; margin: 0px auto; padding: 0 16px; }

.profile-header{
  
  
  padding: 12px;
  margin-bottom: 18px;
}

.title-wrap{
  display: grid;
  align-items:flex-start;
  grid-template-columns: 64px 1fr auto;
  align-items: center;
  gap: 14px;
  background: var(--card);
  border-radius: 16px;
  box-shadow: var(--shadow);
}
.avatar{
  width:64px; height:64px; border-radius:18px;
  display:grid; place-items:center; font-weight:800; font-size:28px;
  color:#fff; background-color: #113fe7;
}
.title-side{ display:flex; flex-direction:column; gap:6px; min-width:0; }
.profile-name{ margin:0; font-size:22px; font-weight:800; }
.profile-meta{ display:flex; align-items:center; gap:8px; color:var(--muted); font-size:13px; }

.follow-form{ margin-inline-start: auto; }
.btn-follow{
  display:inline-flex; align-items:center; gap:8px;
  padding:10px 14px; border-radius:12px; border:1px solid var(--border);
  background: var(--card); cursor:pointer; transition:.2s ease; font-weight:700;
}
.btn-follow:hover{ transform: translateY(-1px); background: var(--hover); }
.btn-follow.is-following{
  background: rgba(136, 126, 231, 0.12); border-color: rgba(131, 96, 226, 0.4);
}

.stats-grid{
  display:grid; grid-template-columns: repeat(4, 1fr); gap:12px; margin-bottom: 16px;
}
.stat-card{
  background: var(--card); border:1px solid var(--border); border-radius:16px;
  padding:14px; box-shadow: var(--shadow);
}
.stat-top{ display:flex; align-items:center; justify-content:space-between; color:var(--muted); }
.stat-top .label{ font-size:12px; }
.stat-top i{ font-size:18px; }
.stat-card .value{ font-size:22px; font-weight:800; margin-top:6px; }

.section-head{ display:flex; align-items:center; gap:10px; margin: 8px 2px 12px; }
.section-head h3{ margin:0; font-size:18px; font-weight:800; display:flex; align-items:center; gap:8px; }

.reply-list{ list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:10px; }
.reply-item{
  background: var(--card); border:1px solid var(--border); border-radius:16px;
  padding:14px; box-shadow: var(--shadow); display:flex; flex-direction:column; gap:8px;
}
.reply-time{ color:var(--muted); font-size:12px; display:flex; align-items:center; gap:6px; }
.reply-body{ font-size:15px; line-height:1.8; word-wrap:break-word; }

.profile-pagination{ margin-top:18px; display:flex; justify-content:center; }

.empty-box{
  background: var(--card); border:1px solid var(--border); border-radius:16px;
  padding:40px 20px; text-align:center; color: var(--muted); box-shadow: var(--shadow);
}
.empty-box i{ font-size:44px; display:block; margin-bottom:10px; color: var(--accent); }


/* تخطيط الجوال */
@media (max-width: 720px){
  .profile-header{
  
  
    padding: 1px;
  }
  .title-wrap{
    display: grid !important;
    grid-template-columns: auto 1fr !important; /* أول عمود للأفاتار، الثاني للاسم */
    grid-template-rows: auto auto !important;
    grid-template-areas:
      "follow follow"
      "avatar name" !important; /* الأفاتار أول ثم الاسم */
    align-items: start !important;
    gap: 10px !important;
  }

  .follow-form{
    grid-area: follow !important;
    justify-self: end !important;
    align-self: start !important;
    margin-bottom: 8px !important;
  }

  .avatar{
    grid-area: avatar !important;
    justify-self: start !important; /* في RTL = يمين */
    align-self: start !important;
  }

  .title-side{
    grid-area: name !important;
    align-self: center !important;
  }

  
}

.notif-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.notif-item {
    display: flex;
    align-items: center;
    gap: 14px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 14px 16px;
    text-decoration: none;
    color: inherit;
    transition: transform .12s ease, background .2s ease, border-color .2s ease;
    box-shadow: var(--shadow);
}
.notif-item:hover {
    background: var(--hover);
    transform: translateY(-1px);
    border-color: transparent;
}
.notif-icon {
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: rgba(106,169,255,.12);
    flex: 0 0 42px;
}
.notif-icon i {
    font-size: 22px;
    color: var(--accent);
}
.notif-content {
    display: flex;
    flex-direction: column;
    gap: 6px;
    flex: 1 1 auto;
    min-width: 0;
}
.notif-label {
    font-weight: 700;
    font-size: 15px;
    line-height: 1.4;
}
.notif-meta {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--muted);
    font-size: 12px;
}
.notif-chevron {
    color: var(--muted);
}
.delete-btn{
  background: transparent;
  border: none;
  color: #ef4444;
  cursor: pointer;
  font-size: 13px;
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 0;
}
.delete-btn:hover{ text-decoration: underline; }

/* لا تترك .modal = display:block فقط */
.modal{ 
  position: fixed;        /* مهم */
  inset: 0;               /* يملأ الشاشة */
  z-index: 10000;         /* أعلى من الهيدر وغيره */
  display: grid; 
  place-items: center;    /* تمركز اللوحة */
}
.modal.hidden{ display:none; }

.modal-backdrop{ 
  position:absolute; 
  inset:0; 
  background: rgba(0,0,0,.55); 
  z-index: 0;             /* تحت اللوحة */
}

.modal-panel{
  position: relative;
  z-index: 1;             /* فوق الخلفية */
  width: min(560px, calc(100vw - 32px));
  max-height: min(80vh, calc(100dvh - 64px));
  overflow: auto;
  background:  #fff;
  color: #000;
  border: 1px solid  #2b2f3a;
  border-radius: 16px;
  padding: 16px;
  box-shadow: 0 10px 40px rgba(0,0,0,.35);
}

.modal-head{ display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
.modal-close{ background:transparent; border:none; font-size:22px; cursor:pointer; }
.users-list{ display:flex; flex-direction:column; gap:10px; max-height:60vh; overflow:auto; }
.user-row{ display:flex; align-items:center; justify-content:space-between; border:1px solid var(--border); border-radius:12px; padding:10px 12px; }
.user-name{ font-weight:700; }
.user-actions button{
  padding:6px 10px; border-radius:10px; border:1px solid var(--border); background:#ffffff; cursor:pointer;
}
.user-actions .danger{ color:#ef4444; border-color:#fca5a5; }
.followings-card{ cursor:pointer; }
.load-more{ margin-top:10px; width:100%; padding:10px; border-radius:10px; border:1px solid var(--border); background:#f7f7f7; cursor:pointer; }

</style>