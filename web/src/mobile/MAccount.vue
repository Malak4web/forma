<script setup>
import SocialLinks from '../components/SocialLinks.vue'
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import { programs, planById, egp, methodById } from '../data.js'
import { store, hasAccess, doneDays, logWeight, logout, toast } from '../stores/app.js'
import { isGoalPositive, supportWaUrl } from '../utils.js'

const router = useRouter()
const sub = computed(() => store.subscription && planById(store.subscription.plan))
const pendingOrders = computed(() => store.orders.filter((o) => o.status === 'pending'))
const mine = computed(() => programs.filter((p) => hasAccess(p.id) || doneDays(p.id).length))
const totalDone = computed(() => Object.values(store.completed).reduce((n, d) => n + d.length, 0))
const lastKg = computed(() => store.weights.at(-1)?.kg)
const diff = computed(() => (store.weights.length > 1 ? +(store.weights.at(-1).kg - store.weights[0].kg).toFixed(1) : null))
const userGoal = computed(() => store.user?.goal || store.calc?.input?.goal)
const tab = ref('progs')
const tabs = computed(() => [
  { id: 'progs', label: 'برامجي' },
  { id: 'weight', label: 'وزني' },
  { id: 'orders', label: 'طلباتي', badge: pendingOrders.value.length || undefined },
])

const kg = ref('')
const saving = ref(false)
async function saveWeight() {
  const v = Number(kg.value)
  if (!v || v < 30 || v > 300) return toast('اكتب وزن مظبوط', 'err')
  saving.value = true
  try { await logWeight(v); kg.value = ''; toast('اتسجّل ✓') } catch (e) { toast(e.message, 'err') } finally { saving.value = false }
}
const W = 300, H = 90
const chart = computed(() => {
  const ws = store.weights.slice(-12)
  if (ws.length < 2) return null
  const vals = ws.map((w) => w.kg), min = Math.min(...vals) - 1, max = Math.max(...vals) + 1
  const pts = ws.map((w, i) => [(i / (ws.length - 1)) * W, H - ((w.kg - min) / (max - min)) * H])
  return { d: pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1)).join(' '), last: pts.at(-1) }
})
const statusLabel = { paid: 'مدفوع', pending: 'بيتراجع', rejected: 'متقبلش', cancelled: 'اتلغى' }
const wa = supportWaUrl('أهلاً، محتاج مساعدة في حسابي على فورمة')
const askOut = ref(false)
async function out() { await logout().catch(() => {}); toast('اتسجّل خروجك'); router.push('/') }
</script>

<template>
  <div v-if="store.user" class="m-screen with-tabs">
    <MAppBar title="حسابي" :back="false">
      <RouterLink v-if="store.user?.is_admin" to="/admin" class="mib adm-btn" aria-label="لوحة الأدمن">
        <svg viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z" /></svg>
      </RouterLink>
    </MAppBar>

    <div class="m-pad prof">
      <span class="ava">{{ store.user?.name?.charAt(0) }}</span>
      <span class="who">
        <h2>{{ store.user?.name }}</h2>
        <small class="en muted">{{ store.user?.phone }}</small>
        <small v-if="sub" class="sub-exp">
          {{ sub.name }} · {{ store.subscription?.ends_at ? `لحد ${store.subscription.ends_at.slice(0, 10)}` : 'مدى الحياة' }}
        </small>
      </span>
      <RouterLink to="/pricing" class="m-tag" :class="{ free: !sub }">{{ sub ? 'نشط ✓' : 'مجاني' }}</RouterLink>
    </div>

    <div v-if="pendingOrders.length" class="m-pad" style="padding-top: 10px">
      <RouterLink v-for="o in pendingOrders" :key="o.id" :to="`/checkout/result/${o.id}`" class="pend-bar">
        <span>🧾 طلب {{ o.plan_name }} بيتراجع</span>
        <b>التفاصيل ←</b>
      </RouterLink>
    </div>

    <div class="m-pad">
      <div class="m-card stats">
        <div><b class="num">{{ totalDone }}</b><span>يوم</span></div>
        <div><b class="num">{{ lastKg ?? '—' }}</b><span>وزنك</span></div>
        <div><b class="num" :class="{ ok: isGoalPositive(diff, userGoal) === true }">{{ diff === null ? '—' : (diff > 0 ? '+' : '') + diff }}</b><span>التغيير</span></div>
      </div>
    </div>

    <div class="m-pad seg"><MSeg v-model="tab" :options="tabs" /></div>

    <div class="m-pad pane">
      <!-- programs -->
      <template v-if="tab === 'progs'">
        <div v-if="mine.length" class="m-stack">
          <RouterLink v-for="p in mine" :key="p.id" :to="`/programs/${p.id}`" class="m-li">
            <img :src="p.img" alt="" />
            <span class="x">
              <b>{{ p.title }}</b>
              <span class="bar"><i :style="{ width: (doneDays(p.id).length / p.days) * 100 + '%' }"></i></span>
              <small><span class="num">{{ doneDays(p.id).length }}/{{ p.days }}</span> يوم {{ hasAccess(p.id) ? '' : '· تجربة' }}</small>
            </span>
            <span class="go">▶</span>
          </RouterLink>
        </div>
        <div v-else class="m-empty"><p>لسه مبدأتش أي برنامج.</p><RouterLink to="/programs" class="btn btn-primary btn-sm">اختار برنامج</RouterLink></div>
      </template>

      <!-- weight -->
      <template v-else-if="tab === 'weight'">
        <svg v-if="chart" :viewBox="`-6 -6 ${W + 12} ${H + 12}`" class="spark" role="img" :aria-label="`تغيّر الوزن ${diff} كجم`">
          <path :d="chart.d" /><circle :cx="chart.last[0]" :cy="chart.last[1]" r="5" />
        </svg>
        <p v-else class="muted hint">سجّل وزنك كل أسبوع وهتشوف الخط هنا.</p>
        <form class="kg" @submit.prevent="saveWeight">
          <input v-model="kg" class="m-input ltr" type="number" inputmode="decimal" step="0.1" :placeholder="lastKg ?? store.calc?.weight ?? '80'" aria-label="الوزن بالكيلو" />
          <span class="muted">كجم</span>
          <button class="btn btn-primary btn-sm" :disabled="saving">{{ saving ? '…' : 'سجّل' }}</button>
        </form>
      </template>

      <!-- orders -->
      <template v-else>
        <div v-if="store.orders.length" class="m-stack">
          <RouterLink v-for="o in store.orders" :key="o.id" :to="`/checkout/result/${o.id}`" class="m-li">
            <span class="x">
              <b class="en">{{ o.id }}</b>
              <small>{{ o.plan_name }} · <span class="num">{{ egp(o.amount) }}</span> ج.م · {{ methodById(o.method)?.label || o.method }}</small>
            </span>
            <span class="st" :class="o.status">{{ statusLabel[o.status] }}</span>
          </RouterLink>
        </div>
        <div v-else class="m-empty"><p>مفيش طلبات لسه.</p><RouterLink to="/pricing" class="btn btn-primary btn-sm">شوف الباقات</RouterLink></div>
      </template>
    </div>

    <div class="m-pad">
      <nav class="m-card menu">
        <RouterLink :to="store.calc?.kcal ? '/free-plan' : '/calculator'"><span>🔥</span><b>{{ store.calc?.kcal ? `نظامي (${store.calc.kcal} سعرة)` : 'احسب سعراتك' }}</b><i>‹</i></RouterLink>
        <RouterLink to="/calories"><span>🍽️</span><b>دليل سعرات الأكل المصري</b><i>‹</i></RouterLink>
        <RouterLink to="/tools"><span>🧮</span><b>حاسبات البروتين والدهون</b><i>‹</i></RouterLink>
        <RouterLink v-if="!sub" to="/pricing"><span>⭐</span><b>الباقات والاشتراك</b><i>‹</i></RouterLink>
        <a :href="wa" target="_blank" rel="noopener"><span>🟢</span><b>دعم واتساب</b><i>‹</i></a>
        <RouterLink v-if="store.user?.is_admin" to="/admin"><span>🛠️</span><b>لوحة الأدمن (تطبيق الإدارة)</b><i>‹</i></RouterLink>
        <button v-if="!askOut" @click="askOut = true"><span>🚪</span><b class="bad">تسجيل خروج</b></button>
        <div v-else class="out-cf">
          <span>متأكد تخرج؟</span>
          <button type="button" class="btn btn-primary btn-sm" @click="out">اخرج</button>
          <button type="button" class="btn btn-ghost btn-sm" @click="askOut = false">إلغاء</button>
        </div>
      </nav>
      <SocialLinks title="تابعنا" class="acc-soc" />
    </div>
  </div>
</template>

<style scoped>
.adm-btn { border-color: rgba(255, 106, 0, .45); color: var(--orange); }
.acc-soc { margin-top: 16px; }
.prof { display: flex; align-items: center; gap: 12px; padding-top: 10px; }
.ava { width: 58px; height: 58px; flex: none; border-radius: 19px; background: linear-gradient(135deg, var(--orange), #ff8f2b); color: #09090b; display: grid; place-items: center; font-family: var(--f-head); font-size: 1.9rem; box-shadow: 0 10px 24px -8px var(--m-glow); }
.who { flex: 1; min-width: 0; display: grid; gap: 1px; }
.who h2 { font-family: var(--f-body); font-weight: 900; font-size: 1.2rem; line-height: 1.2; }
.who small { font-size: .88rem; justify-self: start; }
.sub-exp { font-size: .74rem; color: var(--ok); font-weight: 800; }
.prof .m-tag.free { background: var(--m-card-2); color: var(--muted); border-color: var(--m-hair); }
.pend-bar { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; border-radius: 14px; background: rgba(255, 176, 0, .1); border: 1px solid rgba(255, 176, 0, .35); font-size: .82rem; font-weight: 800; color: var(--amber); }
.stats { display: grid; grid-template-columns: repeat(3, 1fr); text-align: center; margin-top: 14px; }
.stats div { display: grid; padding: 13px 4px; }
.stats div + div { border-inline-start: 1px solid var(--m-hair); }
.stats b { font-size: 1.9rem; line-height: 1; }
.stats b.ok { color: var(--ok); }
.stats span { font-size: .7rem; color: var(--muted); font-weight: 800; }
.seg { margin-top: 14px; }
.pane { padding-top: 12px; min-height: 180px; }
.bar { display: block; height: 6px; background: #262632; border-radius: 9px; margin: 6px 0; overflow: hidden; }
.bar i { display: block; height: 100%; background: var(--orange); }
.spark { width: 100%; height: 100px; overflow: visible; }
.spark path { fill: none; stroke: var(--orange); stroke-width: 3; stroke-linejoin: round; stroke-linecap: round; }
.spark circle { fill: var(--amber); }
.hint { padding: 20px 0; text-align: center; }
.kg { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
.kg .m-input { flex: 1; text-align: center; }
.st { font-weight: 800; font-size: .78rem; }
.st.paid { color: var(--ok); } .st.pending { color: var(--amber); } .st.rejected { color: var(--danger); }
.menu { overflow: hidden; margin-top: 6px; }
.menu a, .menu button { display: flex; align-items: center; gap: 12px; width: 100%; padding: 13px 14px; text-align: start; font-size: .92rem; }
.menu > * + * { border-top: 1px solid var(--m-hair); }
.menu b { flex: 1; font-weight: 800; }
.menu i { font-style: normal; color: var(--muted); font-size: 1.3rem; }
.bad { color: var(--danger); }
.out-cf { display: flex; align-items: center; gap: 8px; padding: 10px 14px; font-weight: 800; }
.out-cf span { flex: 1; font-size: .88rem; }
</style>
