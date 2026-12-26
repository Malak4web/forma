<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
import MAppBar from './MAppBar.vue'
import NotFound from '../pages/NotFound.vue'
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
const steps = computed(() => {
  const s = o.value?.status
  return [
    { t: 'اتبعت', d: `${methodById(o.value?.method)?.label || ''} · ${egp(o.value?.amount || 0)} ج.م`, st: 'ok' },
    { t: s === 'rejected' ? 'متقبلش' : 'بيتراجع', d: s === 'rejected' ? o.value?.note || 'راجع التحويل وابعت تاني' : 'بنشوف التحويل', st: s === 'pending' ? 'now' : s === 'rejected' ? 'bad' : 'ok' },
    { t: 'اتفعّل', d: s === 'paid' ? 'يلا نتمرن 👊' : 'هيوصلك واتساب', st: s === 'paid' ? 'ok' : 'wait' },
  ]
})
</script>

<template>
  <NotFound v-if="missing" />
  <div v-else class="m-screen with-cta">
    <MAppBar title="طلبك" close fallback="/account">
      <button v-if="o" type="button" class="en muted ref" @click="copyId">{{ o.id }} ⧉</button>
    </MAppBar>
    <div v-if="!o" class="m-spin"></div>
    <section v-else class="m-pad body">
      <div class="ic" :class="o.status">{{ o.status === 'paid' ? '✓' : o.status === 'rejected' ? '!' : '🧾' }}</div>
      <h1 v-if="o.status === 'paid'">عاش! <span class="hl">اشتراكك اتفعّل</span></h1>
      <h1 v-else-if="o.status === 'rejected'">الإيصال <span class="hl">متقبلش</span></h1>
      <h1 v-else>الإيصال <span class="hl">وصلنا</span></h1>
      <p class="muted">{{ o.status === 'pending' ? `بنراجعه ونفعّل ${o.plan_name} خلال ${methodById(o.method)?.review_hours || 24} ساعة بالكتير.` : o.plan_name }}</p>

      <ol class="tl m-card">
        <li v-for="s in steps" :key="s.t" :class="s.st">
          <span class="dot">{{ s.st === 'ok' ? '✓' : s.st === 'bad' ? '!' : '' }}</span>
          <span><b>{{ s.t }}</b><small>{{ s.d }}</small></span>
        </li>
      </ol>

      <div v-if="o.status !== 'paid'" class="sub-acts">
        <button v-if="o.status === 'pending'" type="button" class="btn btn-ghost btn-sm" :disabled="refreshing" @click="refresh(true)">{{ refreshing ? 'بنحدّث…' : '↻ حدّث الحالة' }}</button>
        <a :href="waHelp" target="_blank" rel="noopener" class="btn btn-ghost btn-sm wa-b">كلّمنا واتساب</a>
      </div>
    </section>

    <div v-if="o" class="m-cta">
      <RouterLink v-if="o.status === 'paid' && startProgram" :to="`/programs/${startProgram.id}`" class="btn btn-primary">▶ ابدأ {{ startProgram.title }}</RouterLink>
      <RouterLink v-else-if="o.status === 'rejected'" :to="`/checkout/${o.plan}`" class="btn btn-primary">ابعت إيصال تاني</RouterLink>
      <RouterLink v-else-if="next" :to="`/workout/${next.program.id}/${next.day}`" class="btn btn-primary">جرّب الأيام المجانية لحد ما يتفعّل</RouterLink>
      <RouterLink v-else to="/account" class="btn btn-ghost">حسابي</RouterLink>
    </div>
  </div>
</template>

<style scoped>
.ref { font-size: .95rem; padding: 4px 8px; border-radius: 8px; background: var(--m-card-2); }
.body { padding-top: 22px; display: grid; gap: 14px; justify-items: center; text-align: center; }
.ic { width: 92px; height: 92px; border-radius: 28px; display: grid; place-items: center; font-size: 2.5rem; background: var(--m-card-2); border: 1px solid var(--m-hair-2); }
.ic.paid { background: var(--orange); color: #09090b; border: 0; font-weight: 900; box-shadow: 0 14px 32px -10px var(--m-glow); }
.ic.rejected { background: rgba(255, 77, 77, .12); border-color: var(--danger); color: var(--danger); font-weight: 900; }
.body h1 { font-size: 2.1rem; }
.tl { width: 100%; list-style: none; margin: 4px 0 0; padding: 16px; display: grid; text-align: start; }
.tl li { display: flex; gap: 12px; padding-bottom: 16px; position: relative; }
.tl li:last-child { padding-bottom: 0; }
.tl li:not(:last-child)::before { content: ''; position: absolute; inset-inline-start: 12px; top: 28px; bottom: 2px; width: 2px; background: #262632; }
.tl li > span:last-child { display: grid; }
.tl small { color: var(--muted); font-size: .8rem; }
.dot { width: 26px; height: 26px; flex: none; border-radius: 50%; display: grid; place-items: center; font-size: .8rem; font-weight: 900; background: #22222c; }
.ok .dot { background: var(--ok); color: #09090b; }
.now .dot { background: transparent; border: 3px solid var(--amber); }
.now b { color: var(--amber); }
.bad .dot { background: var(--danger); color: #fff; }
.bad b { color: var(--danger); }
.wait b { color: var(--muted); }
.sub-acts { display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; }
.wa-b { color: var(--ok); border-color: rgba(61, 220, 132, .35); }
</style>
