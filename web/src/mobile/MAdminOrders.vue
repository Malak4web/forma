<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import BottomSheet from '../components/BottomSheet.vue'
import { api } from '../api.js'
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
const inspecting = ref(null)
const quickRejects = ['الإيصال مش واضح، ابعته تاني', 'المبلغ المحوّل أقل من الباقة', 'التحويل لسه موصلش']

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
  return orders.value.filter((o) => normalizeArabic(`${o.id} ${o.user?.name || ''} ${o.user?.phone || ''} ${o.payer_phone || ''}`).includes(s))
})

async function act(o, action) {
  if (action === 'reject' && !notes[o.id]?.trim()) return toast('اكتب سبب الرفض الأول', 'err')
  if (action === 'approve' && !confirm(`تفعيل اشتراك ${o.user.name} (${egp(o.amount)} ج.م)؟`)) return
  busy[o.id] = true
  try {
    await api(`/admin/orders/${o.id}/${action}`, { method: 'POST', body: { note: notes[o.id] || null } })
    toast(action === 'approve' ? `اتفعّل اشتراك ${o.user.name} ✓` : 'اترفض')
    if (inspecting.value?.id === o.id) inspecting.value = null
    orders.value = orders.value.filter((x) => x.id !== o.id || status.value === 'all')
    if (status.value === 'all') load()
  } catch (e) { toast(e.message, 'err') }
  finally { busy[o.id] = false }
}
const when = (iso) => new Date(iso).toLocaleString('ar-EG', { dateStyle: 'short', timeStyle: 'short' })
</script>

<template>
  <div class="m-screen with-tabs">
    <MAppBar title="الطلبات" :subtitle="`${filtered.length} طلب`" :back="false">
      <button type="button" class="mib" aria-label="تحديث" :disabled="loading" @click="load">↻</button>
    </MAppBar>

    <div class="m-pad m-stack top">
      <MSeg v-model="status" :options="tabs" />
      <input v-model="q" class="m-input" type="search" placeholder="دوّر برقم الطلب، الاسم، أو الموبايل…" />
    </div>

    <div v-if="loading" class="m-spin"></div>
    <p v-else-if="!filtered.length" class="m-empty">مفيش طلبات هنا.</p>

    <div v-else class="m-pad m-stack list">
      <article v-for="o in filtered" :key="o.id" class="m-card oc" :class="o.status" @click="inspecting = o">
        <img v-if="o.has_receipt" :src="`/api/admin/orders/${o.id}/receipt`" alt="" class="oth" loading="lazy" />
        <div class="ob">
          <div class="oh">
            <b class="en">{{ o.id }}</b>
            <span class="ost">{{ tabs.find((t) => t.id === o.status)?.label || o.status }}</span>
          </div>
          <p class="oname">{{ o.user.name }}</p>
          <p class="oprice"><b class="num amber">{{ egp(o.amount) }}</b> ج.م · {{ o.plan_name }}</p>
          <small class="muted">{{ methodById(o.method)?.label || o.method }} · {{ when(o.created_at) }}</small>
        </div>
      </article>
    </div>

    <!-- Native Receipt Review Bottom Sheet -->
    <BottomSheet :open="!!inspecting" :title="inspecting ? `طلب ${inspecting.id}` : ''" @close="inspecting = null">
      <div v-if="inspecting" class="rv">
        <a v-if="inspecting.has_receipt" :href="`/api/admin/orders/${inspecting.id}/receipt`" target="_blank" rel="noopener" class="rv-img">
          <img :src="`/api/admin/orders/${inspecting.id}/receipt`" alt="إيصال التحويل" />
        </a>

        <div class="rv-meta">
          <div><b>{{ inspecting.user.name }}</b><small class="muted">{{ inspecting.plan_name }} · <span class="num amber">{{ egp(inspecting.amount) }}</span> ج.م</small></div>
          <a :href="waUrl(inspecting.user.phone)" target="_blank" rel="noopener" class="wa-b">واتساب</a>
        </div>
        <small v-if="inspecting.payer_phone" class="muted">حوّل من: <b class="en" style="color: #fff">{{ inspecting.payer_phone }}</b></small>

        <template v-if="inspecting.status === 'pending'">
          <div class="qchips">
            <button v-for="r in quickRejects" :key="r" type="button" @click="notes[inspecting.id] = r">{{ r }}</button>
          </div>
          <input v-model="notes[inspecting.id]" class="m-input" placeholder="ملاحظة أو سبب الرفض" />
          <div class="rv-acts">
            <button type="button" class="btn btn-primary" :disabled="busy[inspecting.id]" @click="act(inspecting, 'approve')">✓ فعّل الاشتراك</button>
            <button type="button" class="btn btn-ghost slim" :disabled="busy[inspecting.id]" @click="act(inspecting, 'reject')">ارفض</button>
          </div>
        </template>
        <p v-else-if="inspecting.admin_note" class="muted">ملاحظة: {{ inspecting.admin_note }}</p>
      </div>
    </BottomSheet>
  </div>
</template>

<style scoped>
.top { padding-top: 8px; }
.list { padding-top: 12px; padding-bottom: 20px; }
.oc { display: flex; gap: 12px; padding: 11px; align-items: center; cursor: pointer; transition: transform .12s; }
.oc:active { transform: scale(.98); }
.oc.pending { border-color: rgba(255, 176, 0, .4); }
.oth { width: 66px; height: 88px; border-radius: 13px; object-fit: cover; flex: none; background: #000; }
.ob { flex: 1; min-width: 0; display: grid; gap: 2px; }
.oh { display: flex; justify-content: space-between; align-items: center; }
.oh .en { font-size: 1.15rem; }
.ost { font-size: .72rem; font-weight: 800; }
.pending .ost { color: var(--amber); }
.paid .ost { color: var(--ok); }
.rejected .ost { color: var(--danger); }
.oname { font-weight: 800; font-size: .95rem; }
.oprice { font-size: .84rem; }
.oprice .num { font-size: 1.15rem; }

.rv { display: grid; gap: 10px; padding: 4px 0 8px; }
.rv-img { display: block; border-radius: 16px; overflow: hidden; background: #000; max-height: 44svh; }
.rv-img img { width: 100%; max-height: 44svh; object-fit: contain; margin: 0 auto; }
.rv-meta { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.rv-meta > div { display: grid; }
.wa-b { padding: 7px 14px; border-radius: 99px; background: rgba(61, 220, 132, .14); border: 1px solid rgba(61, 220, 132, .4); color: var(--ok); font-weight: 800; font-size: .8rem; }
.qchips { display: flex; flex-wrap: wrap; gap: 6px; }
.qchips button { font-size: .72rem; font-weight: 800; padding: 5px 10px; border-radius: 99px; background: var(--m-card-2); border: 1px solid var(--m-hair); color: var(--muted); }
.rv-acts { display: flex; gap: 8px; }
.rv-acts .btn { flex: 1; min-height: 48px; }
.rv-acts .btn.slim { flex: none; padding-inline: 20px; color: var(--danger); border-color: rgba(255, 77, 77, .35); }
</style>
