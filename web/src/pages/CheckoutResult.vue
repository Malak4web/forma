<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
import NotFound from './NotFound.vue'
import { planById, programById, methodById, egp } from '../data.js'
import { store, fetchOrder, loadMe, nextWorkout, toast } from '../stores/app.js'
import { supportWaUrl } from '../utils.js'

const route = useRoute()
const missing = ref(false)
const refreshing = ref(false)
const o = computed(() => store.orders.find((x) => x.id === route.params.order))
const plan = computed(() => o.value && planById(o.value.plan))
const startProgram = computed(() => plan.value && programById(plan.value.unlocks[0]))
const next = computed(() => nextWorkout())
const waHelp = computed(() => supportWaUrl(`أهلاً، بستفسر عن طلبي في فورمة رقم: ${o.value?.id || route.params.order}`))

let timer
async function refresh(manual = false) {
  if (manual) refreshing.value = true
  try {
    const before = o.value?.status
    const order = await fetchOrder(route.params.order)
    if (order.status === 'paid' && before !== 'paid') await loadMe()
    if (order.status !== 'pending') clearInterval(timer)
    else if (manual) toast('لسه بيتراجع — بنبص عليه دلوقتي')
  } catch (e) {
    if (e.status === 404) { missing.value = true; clearInterval(timer) }
    else if (manual) toast('مشكلة في الاتصال، جرّب تاني', 'err')
  } finally {
    refreshing.value = false
  }
}
const copyId = () => o.value && navigator.clipboard?.writeText(o.value.id).then(() => toast('رقم الطلب اتنسخ ✓'))

onMounted(() => { refresh(); timer = setInterval(() => refresh(false), 30000) })
onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <NotFound v-if="missing" />
  <section v-else-if="o" class="wrap res">
    <template v-if="o.status === 'paid'">
      <div class="icon ok" aria-hidden="true">✓</div>
      <h1>عاش! <span class="hl">اشتراكك اتفعّل</span></h1>
      <p class="muted">{{ o.plan_name }} · <span class="num">{{ egp(o.amount) }}</span> ج.م · رقم الطلب <span class="en">{{ o.id }}</span></p>
      <div class="btns">
        <RouterLink v-if="startProgram" :to="`/programs/${startProgram.id}`" class="btn btn-primary">ابدأ {{ startProgram.title }}</RouterLink>
        <RouterLink to="/" class="btn btn-ghost">صفحتي النهارده</RouterLink>
      </div>
    </template>

    <template v-else-if="o.status === 'rejected'">
      <div class="icon bad" aria-hidden="true">!</div>
      <h1>الإيصال <span class="hl">متقبلش</span></h1>
      <p v-if="o.note" class="reason">{{ o.note }}</p>
      <p class="muted">لو حوّلت فعلًا، ابعت الإيصال تاني أو كلّمنا على الواتساب برقم الطلب.</p>
      <div class="btns">
        <RouterLink :to="`/checkout/${o.plan}`" class="btn btn-primary">ابعت إيصال تاني</RouterLink>
        <a :href="waHelp" target="_blank" rel="noopener" class="btn btn-ghost">كلّمنا واتساب</a>
      </div>
    </template>

    <template v-else>
      <div class="icon wait" aria-hidden="true">🧾</div>
      <h1>الإيصال <span class="hl">وصلنا</span></h1>
      <p class="muted">بنراجع تحويل {{ methodById(o.method)?.label || o.method }} ونفعّل اشتراكك خلال <span class="num">{{ methodById(o.method)?.review_hours || 24 }}</span> ساعة بالكتير.</p>
      <div class="facts">
        <button type="button" class="fact-btn" title="انسخ رقم الطلب" @click="copyId"><small>رقم الطلب (اضغط للنسخ)</small><b class="en">{{ o.id }}</b></button>
        <div><small>الباقة</small><b>{{ o.plan_name }}</b></div>
        <div><small>المبلغ</small><b><span class="num">{{ egp(o.amount) }}</span> ج.م</b></div>
      </div>
      <p class="muted small">الصفحة دي بتتحدّث لوحدها كل 30 ثانية. تقدر تتمرّن في الأيام المجانية لحد ما يتفعّل.</p>
      <div class="btns">
        <RouterLink v-if="next" :to="`/workout/${next.program.id}/${next.day}`" class="btn btn-primary">جرّب الأيام المجانية لحد ما يتفعّل</RouterLink>
        <button type="button" class="btn btn-ghost" :disabled="refreshing" @click="refresh(true)">{{ refreshing ? 'بنحدّث…' : '↻ حدّث الحالة' }}</button>
        <a :href="waHelp" target="_blank" rel="noopener" class="btn btn-ghost">واتساب</a>
      </div>
    </template>
  </section>
  <section v-else class="wrap res"><span class="spin" aria-label="بنحمّل"></span></section>
</template>

<style scoped>
.res { padding-block: 40px 60px; display: grid; gap: 14px; justify-items: center; text-align: center; max-width: 620px; }
.icon { width: 88px; height: 88px; border-radius: 50%; display: grid; place-items: center; font-size: 2.6rem; }
.icon.ok { background: var(--orange); color: #0a0a0a; box-shadow: 0 0 0 12px rgba(255,106,0,.18); font-weight: 900; }
.icon.wait { background: #1a1a1a; border: 2px solid #333; }
.icon.bad { background: rgba(255,77,77,.15); border: 2px solid var(--danger); color: var(--danger); font-weight: 900; }
h1 { font-size: clamp(2.2rem, 8vw, 3.2rem); }
.reason { padding: 10px 16px; border-radius: 12px; background: rgba(255,77,77,.08); border: 1px solid rgba(255,77,77,.35); font-weight: 700; }
.facts { display: grid; grid-template-columns: 1fr; width: 100%; border: 1px solid #222; border-radius: 14px; background: #121212; overflow: hidden; }
.facts > * { display: grid; padding: 12px 10px; justify-items: center; }
.facts > * + * { border-top: 1px solid #222; }
@media (min-width: 520px) {
  .facts { grid-template-columns: repeat(3, 1fr); }
  .facts > * + * { border-top: 0; border-inline-start: 1px solid #222; }
}
.fact-btn:hover { background: rgba(255,106,0,.07); }
.facts small { color: var(--muted); font-size: .75rem; font-weight: 700; }
.facts b { font-size: 1rem; }
.facts .en, .facts .num { font-size: 1.3rem; }
.small { font-size: .82rem; }
.btns { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 8px; }
.spin { width: 44px; height: 44px; border-radius: 50%; border: 4px solid #333; border-top-color: var(--orange); animation: spin .8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
