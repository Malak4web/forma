<script setup>
import { ref, onMounted } from 'vue'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import { api } from '../api.js'
import { egp } from '../data.js'
import { toast } from '../stores/app.js'
import { waUrl } from '../utils.js'

const data = ref(null)
const loading = ref(true)
const err = ref(false)
const feed = ref('orders')
const statusLabels = { needs_attention: 'محتاج متابعة', delayed: 'متأخر', on_track: 'ماشي تمام', completed: 'تمت' }

async function load() {
  loading.value = true
  err.value = false
  try { data.value = await api('/admin/dashboard') }
  catch (e) { err.value = true; toast(e.message, 'err') }
  finally { loading.value = false }
}
onMounted(load)
</script>

<template>
  <div class="m-screen with-tabs">
    <MAppBar title="إدارة فورمة" subtitle="ملخص اليوم" :back="false">
      <button type="button" class="mib" aria-label="تحديث" :disabled="loading" @click="load">↻</button>
      <RouterLink to="/" class="mib" aria-label="الموقع">🏠</RouterLink>
    </MAppBar>

    <div v-if="loading && !data" class="m-pad m-stack" style="padding-top: 12px">
      <div class="m-skel" style="height: 88px"></div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px">
        <div class="m-skel" style="height: 92px"></div>
        <div class="m-skel" style="height: 92px"></div>
        <div class="m-skel" style="height: 92px"></div>
        <div class="m-skel" style="height: 92px"></div>
      </div>
    </div>

    <div v-else-if="err || !data" class="m-empty">
      <p>معرفناش نحمّل بيانات الإدارة.</p>
      <button class="btn btn-primary btn-sm" @click="load">جرّب تاني</button>
    </div>

    <div v-else class="m-pad m-stack body">
      <!-- Attention Banner -->
      <RouterLink v-if="data.kpis.orders_pending > 0" to="/admin/orders" class="att">
        <span class="att-ic">🧾</span>
        <span class="att-t">
          <b><span class="num">{{ data.kpis.orders_pending }}</span> طلب مستني تفعيل</b>
          <small>اضغط لفحص الإيصالات وتفعيل الاشتراكات</small>
        </span>
        <i>←</i>
      </RouterLink>

      <!-- 2x2 Native KPI Cards -->
      <section class="kgrid">
        <RouterLink to="/admin/orders?status=paid" class="m-card kpi">
          <small>الإيرادات</small>
          <b class="num amber">{{ egp(data.kpis.revenue_total) }}</b>
          <span>الشهر ده: <b class="num">{{ egp(data.kpis.revenue_month) }}</b> ج.م</span>
        </RouterLink>
        <RouterLink to="/admin/subscriptions" class="m-card kpi">
          <small>اشتراكات نشطة</small>
          <b class="num ok">{{ data.kpis.subscriptions_active }}</b>
          <span :class="{ amber: data.kpis.subscriptions_expiring }">{{ data.kpis.subscriptions_expiring ? `${data.kpis.subscriptions_expiring} قربت تخلص` : 'كله مستقر' }}</span>
        </RouterLink>
        <RouterLink to="/admin/members" class="m-card kpi">
          <small>الأعضاء</small>
          <b class="num">{{ data.kpis.members_total }}</b>
          <span>+<b class="num">{{ data.kpis.members_new_week }}</b> آخر 7 أيام</span>
        </RouterLink>
        <RouterLink to="/admin/followups?tab=leads" class="m-card kpi">
          <small>Leads جداد</small>
          <b class="num hl">{{ data.kpis.leads_new }}</b>
          <span>من إجمالي <b class="num">{{ data.kpis.leads_total }}</b></span>
        </RouterLink>
      </section>

      <!-- Segmented Live Action Feed -->
      <MSeg
        v-model="feed"
        :options="[
          { id: 'orders', label: 'الطلبات', badge: data.pending_orders.length || undefined },
          { id: 'followups', label: 'المتابعات', badge: data.due_followups.length || undefined },
          { id: 'leads', label: 'Leads' },
        ]"
      />

      <div v-if="feed === 'orders'" class="m-stack">
        <p v-if="!data.pending_orders.length" class="m-card em">مفيش طلبات معلّقة دلوقتي ✓</p>
        <RouterLink v-for="o in data.pending_orders" :key="o.id" to="/admin/orders" class="m-li">
          <span class="x">
            <b>{{ o.user?.name }}</b>
            <small>{{ o.plan_name }} · <span class="en">{{ o.id }}</span></small>
          </span>
          <b class="num amber" style="font-size: 1.25rem">{{ egp(o.amount) }} ج.م</b>
        </RouterLink>
      </div>

      <div v-else-if="feed === 'followups'" class="m-stack">
        <p v-if="!data.due_followups.length" class="m-card em">كل المتابعات تمام دلوقتي ✓</p>
        <div v-for="f in data.due_followups" :key="f.id" class="m-li">
          <span class="x">
            <b>{{ f.user?.name }}</b>
            <small>{{ statusLabels[f.status] || f.status }}<template v-if="f.next_followup_date"> · {{ f.next_followup_date }}</template></small>
          </span>
          <a v-if="f.user?.phone" :href="waUrl(f.user.phone)" target="_blank" rel="noopener" class="wa-pill">واتساب</a>
        </div>
      </div>

      <div v-else class="m-stack">
        <p v-if="!data.recent_leads?.length" class="m-card em">مفيش Leads جداد.</p>
        <div v-for="l in data.recent_leads" :key="l.id" class="m-li">
          <span class="x">
            <b>{{ l.name }}</b>
            <small><span class="num">{{ l.kcal }}</span> سعرة · {{ l.diet || 'متوازن' }}</small>
          </span>
          <a :href="waUrl(l.phone)" target="_blank" rel="noopener" class="wa-pill">واتساب</a>
        </div>
      </div>

      <!-- Quick Access Tiles -->
      <section class="q4">
        <RouterLink to="/admin/inbox" class="m-card qt"><span>💬</span><b>الرسايل</b></RouterLink>
        <RouterLink to="/admin/exercises" class="m-card qt"><span>🎬</span><b>الفيديوهات ({{ data.kpis.exercises_total }})</b></RouterLink>
        <RouterLink to="/admin/programs" class="m-card qt"><span>📅</span><b>البرامج ({{ data.kpis.programs_active }})</b></RouterLink>
        <RouterLink to="/admin/settings" class="m-card qt"><span>⚙️</span><b>الأسعار والدفع</b></RouterLink>
      </section>
    </div>
  </div>
</template>

<style scoped>
.body { padding-top: 10px; padding-bottom: 20px; }
.att { display: flex; align-items: center; gap: 12px; padding: 14px; border-radius: 20px; background: linear-gradient(135deg, rgba(255, 106, 0, .24), rgba(255, 176, 0, .08)); border: 1px solid rgba(255, 176, 0, .45); }
.att-ic { width: 42px; height: 42px; border-radius: 13px; background: var(--orange); display: grid; place-items: center; font-size: 1.25rem; flex: none; }
.att-t { flex: 1; display: grid; }
.att-t b { font-size: .96rem; }
.att-t small { font-size: .74rem; color: rgba(255, 255, 255, .8); }
.att i { font-style: normal; font-weight: 900; color: var(--amber); font-size: 1.1rem; }

.kgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.kpi { padding: 14px; display: grid; gap: 3px; }
.kpi small { font-size: .74rem; font-weight: 800; color: var(--muted); }
.kpi > b { font-size: 2rem; line-height: 1; justify-self: start; }
.kpi > b.ok { color: var(--ok); }
.kpi span { font-size: .72rem; color: var(--muted); font-weight: 700; }
.kpi span b { font-size: .88rem; }

.em { padding: 20px; text-align: center; color: var(--muted); font-size: .86rem; font-weight: 700; }
.wa-pill { padding: 6px 12px; border-radius: 99px; background: rgba(61, 220, 132, .14); border: 1px solid rgba(61, 220, 132, .4); color: var(--ok); font-size: .76rem; font-weight: 800; flex: none; }

.q4 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding-top: 4px; }
.qt { display: flex; align-items: center; gap: 9px; padding: 13px; font-size: .84rem; }
.qt:active { transform: scale(.97); }
.qt span { font-size: 1.15rem; }
</style>
