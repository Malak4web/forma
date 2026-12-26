<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../api.js'
import AdminNav from '../components/AdminNav.vue'
import { egp, methodById } from '../data.js'
import { toast } from '../stores/app.js'
import { waUrl, normalizeArabic } from '../utils.js'

const route = useRoute()
const router = useRouter()
const tabs = [
  { id: 'pending', label: 'بيتراجع' },
  { id: 'paid', label: 'مدفوع' },
  { id: 'rejected', label: 'متقبلش' },
  { id: 'all', label: 'الكل' },
]
const status = ref(tabs.some((t) => t.id === route.query.status) ? route.query.status : 'pending')
const q = ref('')
const orders = ref([])
const loading = ref(false)
const busy = reactive({})
const notes = reactive({})
const open = ref(null)
const quickRejects = ['الإيصال مش واضح، ابعته تاني', 'المبلغ المحوّل أقل من سعر الباقة', 'التحويل لسه موصلش']

async function load() {
  loading.value = true
  try { orders.value = (await api(`/admin/orders?status=${status.value}`)).data }
  catch (e) { toast(e.message, 'err') }
  finally { loading.value = false }
}
watch(status, (s) => {
  router.replace({ query: s === 'pending' ? {} : { status: s } })
  load()
}, { immediate: true })

const filtered = computed(() => {
  const s = normalizeArabic(q.value)
  if (!s) return orders.value
  return orders.value.filter((o) =>
    normalizeArabic(`${o.id} ${o.user?.name || ''} ${o.user?.phone || ''} ${o.payer_phone || ''} ${o.plan_name || ''}`).includes(s),
  )
})

async function act(o, action) {
  if (action === 'reject' && !notes[o.id]?.trim()) return toast('اكتب سبب الرفض عشان يوصل للعميل', 'err')
  if (action === 'approve' && !confirm(`تفعيل اشتراك ${o.user.name} (${o.plan_name} — ${egp(o.amount)} ج.م)؟`)) return
  busy[o.id] = true
  try {
    await api(`/admin/orders/${o.id}/${action}`, { method: 'POST', body: { note: notes[o.id] || null } })
    toast(action === 'approve' ? `اتفعّل اشتراك ${o.user.name} ✓` : 'اترفض')
    if (open.value?.id === o.id) open.value = null
    orders.value = orders.value.filter((x) => x.id !== o.id || status.value === 'all')
    if (status.value === 'all') load()
  } catch (e) {
    toast(e.message, 'err')
  } finally {
    busy[o.id] = false
  }
}

const onKey = (e) => { if (e.key === 'Escape' && open.value) open.value = null }
onMounted(() => addEventListener('keydown', onKey))
onBeforeUnmount(() => removeEventListener('keydown', onKey))

const when = (iso) => new Date(iso).toLocaleString('ar-EG', { dateStyle: 'medium', timeStyle: 'short' })
</script>

<template>
  <div class="wrap adm">
    <AdminNav />
    <header class="top">
      <h1>الطلبات</h1>
      <button class="btn btn-ghost btn-sm" :disabled="loading" @click="load">{{ loading ? 'بنحدّث…' : '↻ تحديث' }}</button>
    </header>
    <div class="bar">
      <div class="filters no-scrollbar" role="tablist">
        <button v-for="t in tabs" :key="t.id" role="tab" :aria-selected="status === t.id" :class="{ on: status === t.id }" @click="status = t.id"><span>{{ t.label }}</span></button>
      </div>
      <input v-model="q" class="input" type="search" placeholder="دوّر برقم الطلب، الاسم، أو الموبايل…" />
    </div>

    <div v-if="loading" class="loading"><span class="spin" aria-label="بنحمّل"></span></div>
    <p v-else-if="!filtered.length" class="empty muted">مفيش طلبات هنا.</p>

    <article v-for="o in filtered" v-else :key="o.id" class="ord" :class="[o.status, { 'no-thumb': !o.has_receipt }]">
      <button v-if="o.has_receipt" class="thumb" :aria-label="`إيصال ${o.id}`" @click="open = o">
        <img :src="`/api/admin/orders/${o.id}/receipt`" alt="" loading="lazy" />
        <span class="zoom">فحص</span>
      </button>
      <div class="info">
        <div class="l1">
          <b class="en ref">{{ o.id }}</b>
          <span class="st">{{ tabs.find((t) => t.id === o.status)?.label || o.status }}</span>
        </div>
        <p class="who">{{ o.user.name }} · <a :href="waUrl(o.user.phone)" target="_blank" rel="noopener" class="en">{{ o.user.phone }}</a></p>
        <p>{{ o.plan_name }} · <b class="num amber">{{ egp(o.amount) }}</b> ج.م · {{ methodById(o.method)?.label || o.method }}</p>
        <p v-if="o.payer_phone" class="muted">حوّل من: <span class="en">{{ o.payer_phone }}</span></p>
        <p class="muted small">{{ when(o.created_at) }}</p>
        <p v-if="o.admin_note" class="muted small">ملاحظة: {{ o.admin_note }}</p>

        <div v-if="o.status === 'pending'" class="acts">
          <div class="q-chips">
            <button v-for="r in quickRejects" :key="r" type="button" @click="notes[o.id] = r">{{ r }}</button>
          </div>
          <input v-model="notes[o.id]" class="input" placeholder="ملاحظة / سبب الرفض" />
          <div class="btns">
            <button class="btn btn-primary btn-sm" :disabled="busy[o.id]" @click="act(o, 'approve')">✓ فعّل الاشتراك</button>
            <button class="btn btn-ghost btn-sm" :disabled="busy[o.id]" @click="act(o, 'reject')">ارفض</button>
          </div>
        </div>
      </div>
    </article>

    <!-- Full Verification Modal -->
    <div v-if="open" class="viewer" role="dialog" aria-modal="true" aria-label="فحص الإيصال" @click.self="open = null">
      <div class="v-card">
        <button class="x" aria-label="قفل" @click="open = null">✕</button>
        <div class="v-img"><img :src="`/api/admin/orders/${open.id}/receipt`" alt="الإيصال" /></div>
        <div class="v-side">
          <b class="en ref">{{ open.id }}</b>
          <p class="who">{{ open.user.name }} · <a :href="waUrl(open.user.phone)" target="_blank" rel="noopener" class="en">{{ open.user.phone }}</a></p>
          <p class="v-amt"><b class="num amber">{{ egp(open.amount) }}</b> ج.م · {{ open.plan_name }}</p>
          <p v-if="open.payer_phone" class="muted small">حوّل من: <span class="en">{{ open.payer_phone }}</span></p>
          <template v-if="open.status === 'pending'">
            <div class="q-chips">
              <button v-for="r in quickRejects" :key="r" type="button" @click="notes[open.id] = r">{{ r }}</button>
            </div>
            <input v-model="notes[open.id]" class="input" placeholder="ملاحظة / سبب الرفض" />
            <div class="btns">
              <button class="btn btn-primary btn-sm" :disabled="busy[open.id]" @click="act(open, 'approve')">✓ فعّل الاشتراك</button>
              <button class="btn btn-ghost btn-sm" :disabled="busy[open.id]" @click="act(open, 'reject')">ارفض</button>
            </div>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.adm { padding-block: 24px 60px; display: grid; gap: 14px; max-width: 960px; }
.top { display: flex; justify-content: space-between; align-items: center; }
.top h1 { font-size: 2.2rem; }
.bar { display: grid; gap: 8px; }
.loading { display: grid; place-items: center; padding: 40px; }
.spin { width: 34px; height: 34px; border: 3px solid #262626; border-top-color: var(--orange); border-radius: 50%; animation: sp .7s linear infinite; }
@keyframes sp { to { transform: rotate(360deg); } }
.empty { padding: 30px 0; }
.ord { display: grid; grid-template-columns: 100px 1fr; gap: 14px; padding: 12px; border-radius: 16px; background: #121212; border: 1px solid #242424; }
.ord.no-thumb { grid-template-columns: 1fr; }
.ord.pending { border-color: rgba(255,176,0,.4); }
.thumb { position: relative; width: 100px; height: 136px; border-radius: 10px; overflow: hidden; background: #000; }
.thumb img { width: 100%; height: 100%; object-fit: cover; }
.zoom { position: absolute; inset: auto 6px 6px; padding: 2px 6px; border-radius: 6px; background: rgba(0,0,0,.78); font-size: .7rem; font-weight: 800; text-align: center; }
.info { display: grid; gap: 2px; align-content: start; min-width: 0; }
.l1 { display: flex; justify-content: space-between; gap: 8px; }
.ref { font-size: 1.4rem; }
.st { font-size: .78rem; font-weight: 800; color: var(--muted); }
.pending .st { color: var(--amber); }
.paid .st { color: var(--ok); }
.rejected .st { color: var(--danger); }
.who a { color: var(--orange); }
.small { font-size: .8rem; }
.acts { display: grid; gap: 8px; margin-top: 8px; }
.q-chips { display: flex; flex-wrap: wrap; gap: 6px; }
.q-chips button { font-size: .72rem; font-weight: 800; padding: 4px 10px; border-radius: 99px; background: #1c1c1c; border: 1px solid #2e2e2e; color: var(--muted); }
.q-chips button:hover { border-color: var(--orange); color: #fff; }
.btns { display: flex; gap: 8px; flex-wrap: wrap; }

.viewer { position: fixed; inset: 0; z-index: 300; background: rgba(0,0,0,.88); backdrop-filter: blur(6px); display: grid; place-items: center; padding: 14px; }
.v-card { position: relative; width: min(860px, 100%); max-height: 92svh; overflow: auto; background: #121212; border: 1px solid #2c2c2c; border-radius: 20px; padding: 16px; display: grid; gap: 16px; }
@media (min-width: 720px) { .v-card { grid-template-columns: 1.2fr 1fr; align-items: start; } }
.v-img { background: #000; border-radius: 12px; overflow: hidden; display: grid; place-items: center; }
.v-img img { max-width: 100%; max-height: 76svh; object-fit: contain; }
.v-side { display: grid; gap: 10px; padding-top: 6px; }
.v-amt .num { font-size: 2rem; }
.x { position: absolute; top: 12px; inset-inline-end: 12px; z-index: 2; width: 38px; height: 38px; border-radius: 50%; background: rgba(0,0,0,.78); border: 1px solid #333; color: #fff; display: grid; place-items: center; }
</style>
