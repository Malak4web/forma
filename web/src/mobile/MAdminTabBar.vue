<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import BottomSheet from '../components/BottomSheet.vue'
import { api } from '../api.js'

const route = useRoute()
const more = ref(false)
const counts = ref({ orders: 0, followups: 0 })
const is = (p) => (p === '/admin' ? route.path === '/admin' : route.path.startsWith(p))
const isMore = computed(() => ['/admin/members', '/admin/subscriptions', '/admin/exercises', '/admin/programs', '/admin/transformations', '/admin/settings'].some((p) => route.path.startsWith(p)))

onMounted(async () => {
  try {
    const d = await api('/admin/dashboard')
    counts.value = {
      orders: d.kpis?.orders_pending || 0,
      followups: d.kpis?.followups_due || 0,
    }
  } catch { /* ignore */ }
})
</script>

<template>
  <nav class="adock" aria-label="تنقّل لوحة الإدارة">
    <div class="abar">
      <RouterLink to="/admin" class="at" :class="{ on: is('/admin') }">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7.5" height="8" rx="2" /><rect x="13.5" y="3" width="7.5" height="5" rx="2" /><rect x="13.5" y="11" width="7.5" height="10" rx="2" /><rect x="3" y="14" width="7.5" height="7" rx="2" /></svg>
        <span>الإدارة</span>
      </RouterLink>

      <RouterLink to="/admin/orders" class="at" :class="{ on: is('/admin/orders') }">
        <svg viewBox="0 0 24 24"><path d="M6 4h12v16l-3-2-3 2-3-2-3 2z" /><path d="M9 9h6M9 13h4" /></svg>
        <span>الطلبات</span>
        <i v-if="counts.orders" class="bdg num">{{ counts.orders }}</i>
      </RouterLink>

      <RouterLink to="/admin/inbox" class="at" :class="{ on: is('/admin/inbox') }">
        <svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z" /><path d="M8 10h8M8 13h5" /></svg>
        <span>الرسايل</span>
      </RouterLink>

      <RouterLink to="/admin/followups" class="at" :class="{ on: is('/admin/followups') }">
        <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4" /><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" /></svg>
        <span>المتابعات</span>
        <i v-if="counts.followups" class="bdg num">{{ counts.followups }}</i>
      </RouterLink>

      <button type="button" class="at" :class="{ on: isMore || more }" @click="more = true">
        <svg viewBox="0 0 24 24"><circle cx="5" cy="12" r="2" fill="currentColor" stroke="none" /><circle cx="12" cy="12" r="2" fill="currentColor" stroke="none" /><circle cx="19" cy="12" r="2" fill="currentColor" stroke="none" /></svg>
        <span>المزيد</span>
      </button>
    </div>
  </nav>

  <BottomSheet :open="more" title="أقسام الإدارة" @close="more = false">
    <div class="mgrid" @click="more = false">
      <RouterLink to="/admin/subscriptions" class="mi"><span>⭐</span><b>الاشتراكات</b></RouterLink>
      <RouterLink to="/admin/members" class="mi"><span>👥</span><b>الأعضاء</b></RouterLink>
      <RouterLink to="/admin/exercises" class="mi"><span>🎬</span><b>الفيديوهات</b></RouterLink>
      <RouterLink to="/admin/programs" class="mi"><span>📅</span><b>البرامج</b></RouterLink>
      <RouterLink to="/admin/transformations" class="mi"><span>🔥</span><b>التحولات</b></RouterLink>
      <RouterLink to="/admin/settings" class="mi"><span>⚙️</span><b>الأسعار والدفع</b></RouterLink>
      <RouterLink to="/" class="mi back"><span>🏠</span><b>الرجوع لتطبيق فورمة</b></RouterLink>
    </div>
  </BottomSheet>
</template>

<style scoped>
.adock { position: fixed; z-index: 65; inset-inline: 0; bottom: 0; padding: 0 12px max(10px, env(safe-area-inset-bottom)); pointer-events: none; }
.abar {
  pointer-events: auto;
  display: grid; grid-template-columns: repeat(5, 1fr); align-items: center;
  padding: 7px 4px;
  border-radius: 24px;
  background: rgba(16, 16, 22, .92);
  backdrop-filter: blur(22px);
  -webkit-backdrop-filter: blur(22px);
  border: 1px solid rgba(255, 255, 255, .1);
  box-shadow: 0 18px 40px -12px rgba(0, 0, 0, .85), inset 0 1px 0 rgba(255, 255, 255, .07);
}
.at { position: relative; display: grid; justify-items: center; gap: 3px; padding: 5px 0; font-size: .66rem; font-weight: 800; color: rgba(255, 255, 255, .5); transition: color .15s; }
.at svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.at.on { color: #fff; }
.at.on svg { stroke: var(--orange); }
.at.on::after { content: ''; width: 16px; height: 3px; border-radius: 99px; background: var(--orange); }
.bdg { position: absolute; top: 0; inset-inline-start: calc(50% + 6px); min-width: 17px; height: 17px; padding: 0 4px; border-radius: 99px; background: var(--orange); color: #09090b; font-style: normal; font-size: .76rem; line-height: 17px; text-align: center; }

.mgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 4px 0 8px; }
.mi { display: flex; align-items: center; gap: 10px; padding: 13px 12px; border-radius: 16px; background: var(--m-card-2); border: 1px solid var(--m-hair); font-weight: 800; font-size: .88rem; }
.mi:active { transform: scale(.97); }
.mi span { font-size: 1.15rem; }
.mi.back { grid-column: 1 / -1; border-color: rgba(255, 106, 0, .35); background: rgba(255, 106, 0, .1); color: var(--amber); }
</style>
