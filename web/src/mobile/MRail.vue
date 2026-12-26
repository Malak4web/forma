<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'

const props = defineProps({
  title: String,
  total: Number,
  all: [String, Object],
  allLabel: { type: String, default: 'الكل' },
  arrows: Boolean,
  dots: Boolean,
  counter: { type: Boolean, default: true },
  gap: { type: Number, default: 10 },
})
const emit = defineEmits(['change'])
const el = ref(null)
const idx = ref(0)
const count = ref(0)

function measure() {
  const r = el.value
  if (!r) return
  const kids = r.children
  count.value = kids.length
  if (!kids.length) return
  const step = kids[0].getBoundingClientRect().width + props.gap
  const i = Math.round(Math.abs(r.scrollLeft) / step)
  const atEnd = Math.abs(r.scrollLeft) + r.clientWidth >= r.scrollWidth - 4
  idx.value = atEnd ? kids.length - 1 : Math.min(kids.length - 1, i)
  emit('change', idx.value)
}
function go(dir) {
  const r = el.value
  const kid = r?.children[0]
  if (!kid) return
  r.scrollBy({ left: -dir * (kid.getBoundingClientRect().width + props.gap), behavior: 'smooth' })
}
function to(i) {
  const kid = el.value?.children[i]
  kid?.scrollIntoView({ behavior: 'smooth', inline: 'start', block: 'nearest' })
}
defineExpose({ go, to })

let ro
onMounted(() => {
  measure()
  el.value.addEventListener('scroll', measure, { passive: true })
  ro = new ResizeObserver(measure)
  ro.observe(el.value)
})
onBeforeUnmount(() => ro?.disconnect())
watch(() => props.total, () => nextTick(() => { el.value?.scrollTo({ left: 0 }); measure() }))
</script>

<template>
  <section class="mrail">
    <header v-if="title" class="mrail-h">
      <h2>{{ title }}</h2>
      <span v-if="counter && (total ?? count) > 1" class="num cnt">{{ idx + 1 }}/{{ total ?? count }}</span>
      <div v-if="arrows" class="arr">
        <button aria-label="اللي فات" :disabled="idx === 0" @click="go(-1)">›</button>
        <button aria-label="اللي بعده" :disabled="idx >= count - 1" @click="go(1)">‹</button>
      </div>
      <RouterLink v-if="all" :to="all" class="all">{{ allLabel }} ←</RouterLink>
    </header>
    <div ref="el" class="mrail-r" :style="{ gap: gap + 'px' }"><slot /></div>
    <div v-if="dots && count > 1" class="mdots" aria-hidden="true">
      <i v-for="i in count" :key="i" :class="{ on: i - 1 === idx }" @click="to(i - 1)"></i>
    </div>
  </section>
</template>

<style scoped>
.mrail-h { display: flex; align-items: center; gap: 8px; padding: 18px 16px 10px; }
.mrail-h h2 { font-family: var(--f-body); font-weight: 900; font-size: 1.06rem; flex: 1; }
.cnt { color: var(--muted); font-size: .92rem; }
.arr { display: flex; gap: 6px; }
.arr button { width: 36px; height: 36px; border-radius: 11px; background: var(--m-card-2); border: 1px solid var(--m-hair); font-weight: 900; font-size: 1.15rem; display: grid; place-items: center; }
.arr button:disabled { opacity: .28; }
.arr button:active { transform: scale(.92); }
.all { font-size: .8rem; font-weight: 800; color: var(--orange); white-space: nowrap; }
.mrail-r { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; padding-inline: 16px; scroll-padding-inline: 16px; overscroll-behavior-x: contain; }
.mrail-r::-webkit-scrollbar { display: none; }
.mrail-r > :deep(*) { flex: none; scroll-snap-align: start; }
.mdots { display: flex; justify-content: center; gap: 5px; padding-top: 10px; }
.mdots i { width: 6px; height: 6px; border-radius: 9px; background: #2c2c38; transition: width .22s, background .22s; cursor: pointer; }
.mdots i.on { width: 20px; background: var(--orange); }
</style>
