<script setup>
import { ref, onMounted } from 'vue'
import { api } from '../api.js'
import { MOBILE } from '../mobile/device.js'

const counts = ref({ orders: 0, followups: 0 })
onMounted(async () => {
  if (MOBILE) return
  try {
    const d = await api('/admin/dashboard')
    counts.value = {
      orders: d.kpis?.orders_pending || 0,
      followups: d.kpis?.followups_due || 0,
    }
  } catch { /* non-blocking */ }
})
</script>

<template>
  <nav v-if="!MOBILE" class="anav no-scrollbar" aria-label="لوحة الأدمن">
    <RouterLink to="/admin" exact-active-class="router-link-active">نظرة عامة</RouterLink>
    <RouterLink to="/admin/orders">الطلبات<i v-if="counts.orders" class="bdg num">{{ counts.orders }}</i></RouterLink>
    <RouterLink to="/admin/inbox">رسايل المشتركين</RouterLink>
    <RouterLink to="/admin/followups">المتابعات<i v-if="counts.followups" class="bdg num">{{ counts.followups }}</i></RouterLink>
    <RouterLink to="/admin/subscriptions">الاشتراكات</RouterLink>
    <RouterLink to="/admin/members">الأعضاء</RouterLink>
    <span class="sep" aria-hidden="true"></span>
    <RouterLink to="/admin/exercises">الفيديوهات</RouterLink>
    <RouterLink to="/admin/programs">البرامج</RouterLink>
    <RouterLink to="/admin/transformations">التحولات</RouterLink>
    <RouterLink to="/admin/settings">الأسعار والدفع</RouterLink>
  </nav>
</template>

<style scoped>
.anav {
  position: sticky;
  top: calc(var(--header) + 8px);
  z-index: 25;
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px;
  border-radius: 14px;
  background: rgba(20, 20, 20, .92);
  backdrop-filter: blur(12px);
  border: 1px solid #262626;
  overflow-x: auto;
  max-width: 100%;
}
.anav a {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 13px;
  border-radius: 10px;
  font-weight: 800;
  font-size: .86rem;
  color: var(--muted);
  white-space: nowrap;
  flex-shrink: 0;
  transition: background .15s, color .15s;
}
.anav a:hover { color: #fff; background: #1e1e1e; }
.anav a.router-link-active { background: var(--orange); color: #0a0a0a; }
.bdg {
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 99px;
  background: var(--amber);
  color: #0a0a0a;
  font-style: normal;
  font-size: .78rem;
  line-height: 18px;
  text-align: center;
}
.anav a.router-link-active .bdg { background: #0a0a0a; color: var(--orange); }
.sep { width: 1px; height: 22px; background: #2c2c2c; flex: none; margin-inline: 2px; }
</style>
