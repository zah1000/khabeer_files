<x-web.layout>
    <div class="notif-page" dir="rtl">
      <header class="notif-header">
        <div class="title-wrap" style="margin-top: 100px">
          <i class='bx bxs-bell-ring'></i>
          <h2>الإشعارات</h2>
          <span class="badge">{{ $notifications->total() }}</span>
        </div>
  
        @if($notifications->count())
          <div class="bulk-actions">
            
        {{-- في الهيدر: أعطِ كلاسات للأزرار الجماعية --}}
        <form method="POST" action="{{ route('notifications.markAllRead') }}" class="js-mark-all">
            @csrf
            <button type="submit" class="btn btn-markall"><i class='bx bx-check-double'></i> وضع علامة مقروء للكل</button>
        </form>
        
        <form method="POST" action="{{ route('notifications.deleteAll') }}" class="js-delete-all">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger"><i class='bx bx-trash'></i> حذف الكل</button>
          </form>
          
        
          </div>
  
          <small class="hint">اضغط على الإشعار لفتحه ووضع علامة كمقروء</small>
        @endif
      </header>
  
      @if($notifications->count())
      <ul class="notif-list">
        @foreach ($notifications as $notification)
          @php
            $isUnread = is_null($notification->read_at);
            $isReplyOnYourComment = $notification->type === \App\Notifications\RepliedToYourComment::class;
            $isFollowedUserReplied = $notification->type === \App\Notifications\FollowedUserReplied::class;
      
            $icon  = $isReplyOnYourComment ? 'bxs-message-dots' : ($isFollowedUserReplied ? 'bxs-user-voice' : 'bxs-bell');
            $label = $isReplyOnYourComment
                      ? ($notification->data['by_user_name'] ?? 'مستخدم').' رد على تعليقك'
                      : ($isFollowedUserReplied
                          ? ($notification->data['by_user_name'] ?? 'مستخدم').' أضاف ردًا جديدًا'
                          : 'إشعار');
            $excerpt = $notification->data['excerpt'] ?? '';
          @endphp
      
          <li>
            <a href="{{ route('notifications.read', $notification->id) }}"
               class="notif-item-link" data-id="{{ $notification->id }}">
              <div class="notif-item {{ $isUnread ? 'is-unread' : '' }}">
                <div class="notif-icon">
                  <i class='bx {{ $icon }}'></i>
                  @if($isUnread) <span class="dot"></span> @endif
                </div>
      
                <div class="notif-content">
                  <div class="notif-line">
                    <span class="notif-label">{{ $label }}</span>
      
                    {{-- حذف داخل الكارد --}}
                    <form method="POST"
                          action="{{ route('notifications.destroy', $notification->id) }}"
                          class="inline-delete js-delete-one"
                          onsubmit="return confirm('حذف هذا الإشعار؟');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="delete-text">حذف</button>
                    </form>
                  </div>
      
                  @if($excerpt)
                    <div class="notif-excerpt">"{{ \Illuminate\Support\Str::limit(strip_tags($excerpt), 140) }}"</div>
                  @endif
      
                  <div class="notif-meta">
                    <i class='bx bx-time-five'></i>
                    <time>{{ $notification->created_at->diffForHumans() }}</time>
                  </div>
                </div>
      
                <div class="notif-chevron"><i class='bx bx-chevron-left'></i></div>
              </div>
            </a>
          </li>
        @endforeach
      </ul>

        <div class="notif-pagination">
          {{ $notifications->links() }}
        </div>
      @else
        <div class="notif-empty">
          <i class='bx bxs-inbox'></i>
          <p>لا توجد إشعارات حالياً</p>
        </div>
      @endif
    </div>
  </x-web.layout>
  
  <script>
    (function () {
      const badgeEl = document.querySelector('.badge');
      const listEl  = document.querySelector('.notif-list');
      const emptyEl = document.querySelector('.notif-empty');
      const hintEl  = document.querySelector('.hint');
      const bulkBar = document.querySelector('.bulk-actions');
    
      function getCount() {
        return badgeEl ? parseInt(badgeEl.textContent.trim(), 10) || 0 : 0;
      }
      function setCount(n) {
        if (badgeEl) badgeEl.textContent = n;
      }
      function removeItem(li) {
        if (!li) return;
        li.parentNode.removeChild(li);
        const left = listEl?.querySelectorAll('li').length || 0;
        setCount(left);
        if (left === 0) {
          if (listEl) listEl.innerHTML = '';
          if (bulkBar) bulkBar.style.display = 'none';
          if (hintEl) hintEl.style.display = 'none';
          if (emptyEl) emptyEl.style.display = '';
        }
      }
    
      // وضع علامة مقروء للكل (بدون تحديث)
      const formMarkAll = document.querySelector('form.js-mark-all');
      if (formMarkAll) {
        formMarkAll.addEventListener('submit', async (e) => {
          e.preventDefault();
          const res = await fetch(formMarkAll.action, {
            method: 'POST',
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': formMarkAll.querySelector('input[name=_token]').value
            },
            body: new FormData() // حفاظًا على التوافق
          });
          if (!res.ok) return formMarkAll.submit(); // fallback
          const data = await res.json();
    
          // تحديث مظهري: إزالة "غير مقروء" والنقطة الحمراء
          document.querySelectorAll('.notif-item.is-unread').forEach(el => {
            el.classList.remove('is-unread');
            const dot = el.querySelector('.dot');
            if (dot) dot.remove();
          });
        });
      }
    
    // حذف الكل (بدون تحديث)
    const formDeleteAll = document.querySelector('form.js-delete-all');
    if (formDeleteAll) {
    formDeleteAll.addEventListener('submit', async (e) => {
        e.preventDefault();

        // التأكيد هنا فقط (واحذف أي onsubmit من HTML لتجنب تكرار التنبيه)
        if (!confirm('متأكد من حذف جميع الإشعارات؟')) return;

        const fd = new FormData(formDeleteAll); // يحتوي _token و _method=DELETE
        const res = await fetch(formDeleteAll.action, {
        method: 'POST', // نرسل POST ومعه _method=DELETE
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': formDeleteAll.querySelector('input[name=_token]').value
        },
        body: fd
        });

        // فشل السيرفر؟ نفذ fallback submit عادي
        if (!res.ok) return formDeleteAll.submit();

        const data = await res.json();
        // تحقق أن الباك إند فعلاً حذف
        if (!data.ok) return formDeleteAll.submit();

        // نجاح: نظّف الواجهة
        if (listEl) listEl.innerHTML = '';
        setCount(0);
        if (bulkBar) bulkBar.style.display = 'none';
        if (hintEl) hintEl.style.display = 'none';
        if (emptyEl) emptyEl.style.display = '';
    });
    }

    
      // حذف فردي داخل الكارد (بدون تحديث)
      document.querySelectorAll('form.js-delete-one').forEach((form) => {
        form.addEventListener('submit', async (e) => {
          e.preventDefault();

    
          const li = form.closest('li');
          const res = await fetch(form.action, {
            method: 'POST',
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': form.querySelector('input[name=_token]').value
            },
            body: new FormData(form)
          });
          if (!res.ok) return form.submit(); // fallback
          removeItem(li);
        });
      });
    
      // إخفِ حالة فارغة مبدئيًا (إن وُجدت إشعارات)
      if (emptyEl) {
        const hasItems = document.querySelectorAll('.notif-list li').length > 0;
        emptyEl.style.display = hasItems ? 'none' : '';
      }
    })();
    </script>
    
<style>
    :root{
  --bg: #0f0f12;           /* داكن أنيق */
  --card: #14161a;
  --muted: #8a8f98;
  --text: #e8eaf0;
  --accent: #6aa9ff;
  --accent-2: #7ee787;
  --border: #1f232b;
  --hover: #191c22;
  --shadow: 0 8px 28px rgba(0,0,0,.25);
}

@media (prefers-color-scheme: light){
  :root{
    --bg:#f6f8fb; --card:#fff; --muted:#6b7280; --text:#131722;
    --accent:#2563eb; --accent-2:#16a34a; --border:#e5e7eb; --hover:#f9fafb;
    --shadow:0 8px 24px rgba(2,6,23,.06);
  }
}

body{ background: var(--bg); color: var(--text); }

.notif-page{ max-width: 900px; margin: 0px auto; padding: 0 16px; }
.notif-header{ display:flex; flex-direction:column; gap:8px; margin-bottom:16px; }
.title-wrap{ display:flex; align-items:center; gap:12px; }
.title-wrap i{ font-size:28px; color: var(--accent); }
.notif-header h2{ margin:0; font-size: 24px; font-weight:700; }
.badge{
  background: linear-gradient(135deg, var(--accent), var(--accent-2));
  color:#fff; font-weight:700; font-size:12px; border-radius:999px; padding:4px 10px;
}
.hint{ color: var(--muted); }

.notif-list{ list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:10px; }
.notif-item{
  display:flex; align-items:center; gap:14px;
  background: var(--card); border:1px solid var(--border);
  border-radius:14px; padding:14px 16px; text-decoration:none; color:inherit;
  transition: transform .12s ease, background .2s ease, border-color .2s ease;
  box-shadow: var(--shadow);
}
.notif-item:hover{ background: var(--hover); transform: translateY(-1px); border-color: transparent; }

.notif-item.is-unread{ border-color: rgba(122, 180, 255, .5); }

.notif-icon{ position:relative; display:grid; place-items:center; width:42px; height:42px;
  border-radius:12px; background: rgba(106,169,255,.12); flex: 0 0 42px; }
.notif-icon i{ font-size:22px; color: var(--accent); }
.notif-icon .dot{
  position:absolute; top:-3px; right:-3px; width:10px; height:10px; border-radius:50%;
  background: #ef4444; box-shadow:0 0 0 3px var(--card);
}

.notif-content{ display:flex; flex-direction:column; gap:6px; flex:1 1 auto; min-width:0; }
.notif-line{ display:flex; align-items:center; gap:8px; }
.notif-label{ font-weight:700; font-size:15px; line-height:1.4; }
.notif-excerpt{ color: var(--muted); font-size:14px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.notif-meta{ display:flex; align-items:center; gap:6px; color: var(--muted); font-size:12px; }
.notif-meta i{ font-size:16px; }

.notif-chevron{ color: var(--muted); }
.notif-chevron i{ font-size:22px; }

.notif-empty{
  background: var(--card); border:1px solid var(--border); border-radius:16px;
  padding:40px 20px; text-align:center; color: var(--muted); box-shadow: var(--shadow);
}
.notif-empty i{ font-size:44px; display:block; margin-bottom:10px; color: var(--accent); }

.notif-pagination{ margin-top:18px; display:flex; justify-content:center; }

/* تحسين تنسيق روابط Laravel Pagination الافتراضية */
.notif-pagination nav{ display:inline-flex; gap:6px; background: var(--card);
  border:1px solid var(--border); padding:6px; border-radius:12px; }
.notif-pagination a, .notif-pagination span{
  display:inline-flex; align-items:center; justify-content:center;
  min-width:36px; height:36px; padding:0 10px; border-radius:10px;
  color: var(--text); text-decoration:none; border:1px solid transparent; font-size:14px;
}
.notif-pagination a:hover{ background: var(--hover); }
.notif-pagination .active span{
  background: linear-gradient(135deg, var(--accent), var(--accent-2)); color:#fff;
}
.notif-pagination .disabled span{ color: var(--muted); opacity:.7; }


.bulk-actions{
  display:flex; gap:10px; margin-top:6px; flex-wrap:wrap;
}
.btn{
  display:inline-flex; align-items:center; gap:8px;
  padding:8px 12px; border-radius:10px; border:1px solid var(--border);
  background: var(--card); color: var(--text); cursor:pointer;
}
.btn:hover{ background: var(--hover); }
.btn-markall{ border-color: rgba(126,231,135,.35); }
.btn-danger{ border-color: rgba(239,68,68,.35); }

.notif-row{
  position: relative; display:flex; align-items:center; gap:10px;
}
.single-delete-form{
  margin-inline-start: auto;
}
.icon-btn{
  display:inline-flex; align-items:center; justify-content:center;
  width:38px; height:38px; border-radius:10px; border:1px solid var(--border);
  background: var(--card); cursor:pointer; color: var(--muted);
}
.icon-btn:hover{ background: var(--hover); color: #e11d48; }

.inline-delete {
  margin-inline-start: auto;
}

.delete-text {
  background: none;
  border: none;
  color: #ef4444;
  font-size: 14px;
  cursor: pointer;
  padding: 0;
}
.delete-text:hover {
  text-decoration: underline;
}

    </style> 