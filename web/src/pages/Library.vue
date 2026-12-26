<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ReelCard from '../components/ReelCard.vue'
import { videos, categories } from '../data.js'
import { normalizeArabic } from '../utils.js'

const route = useRoute()
const router = useRouter()
const cat = ref(typeof route.query.cat === 'string' ? route.query.cat : 'all')
const q = ref(typeof route.query.q === 'string' ? route.query.q : '')
const homeOnly = ref(false)

let qTimer
watch([cat, q], ([c, query]) => {
  clearTimeout(qTimer)
  qTimer = setTimeout(() => {
    const next = {}
    if (c && c !== 'all') next.cat = c
    if (query.trim()) next.q = query.trim()
    router.replace({ query: next })
  }, 150)
})

const list = computed(() => {
  const s = normalizeArabic(q.value)
  return videos.filter((v) =>
    (cat.value === 'all' || v.cat === cat.value) &&
    (!homeOnly.value || v.home) &&
    (!s || normalizeArabic(`${v.title} ${v.ar || ''} ${v.muscles || ''}`).includes(s)),
  )
})
</script>

<template>
  <div>
    <header class="page-head">
      <div class="wrap">
        <nav class="crumbs"><RouterLink to="/">الرئيسية</RouterLink><span>/</span><span>المكتبة</span></nav>
        <h1>مكتبة <span class="hl">الكوتش</span></h1>
        <p>كل تمرين في فيديو أقل من دقيقة. اختار العضلة، دوس، واتمرن.</p>
        <div class="search-row">
          <label class="search">
            <span class="sr-only">دوّر على تمرين</span>
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
            <input v-model="q" class="input" type="search" placeholder="دوّر: Squat، كرش، ضهر، كشري…" />
            <button v-if="q" type="button" class="clr" aria-label="امسح البحث" @click="q = ''">✕</button>
          </label>
          <button type="button" class="home-pill" :class="{ on: homeOnly }" :aria-pressed="homeOnly" @click="homeOnly = !homeOnly">
            من البيت بس
          </button>
        </div>
      </div>
    </header>

    <section class="wrap body">
      <div class="filters no-scrollbar" role="group" aria-label="تصفية حسب العضلة">
        <button v-for="c in categories" :key="c.id" :aria-pressed="cat === c.id" :class="{ on: cat === c.id }" @click="cat = c.id"><span>{{ c.label }}</span></button>
      </div>
      <p class="count muted" aria-live="polite"><span class="num">{{ list.length }}</span> فيديو</p>
      <div v-if="list.length" class="lib">
        <ReelCard v-for="v in list" :key="v.id" :v="v" />
      </div>
      <div v-else class="empty surface">
        <h3>مفيش حاجة بالاسم ده</h3>
        <p class="muted">جرّب كلمة تانية، أو شوف الكل.</p>
        <button class="btn btn-ghost btn-sm" @click="q = ''; cat = 'all'; homeOnly = false">اعرض الكل</button>
      </div>
    </section>
  </div>
</template>

<style scoped>
.search-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-top: 10px; }
.search { position: relative; display: block; flex: 1 1 280px; max-width: 460px; }
.search svg { position: absolute; inset-inline-start: 14px; top: 50%; translate: 0 -50%; color: var(--muted); pointer-events: none; }
.search .input { padding-inline: 44px 40px; }
.clr { position: absolute; inset-inline-end: 8px; top: 50%; translate: 0 -50%; width: 32px; height: 32px; border-radius: 50%; color: var(--muted); font-weight: 900; display: grid; place-items: center; }
.clr:hover { color: #fff; background: #262626; }
.home-pill { min-height: 52px; padding: 0 16px; border-radius: 12px; border: 1.5px solid #2e2e2e; background: var(--surface-2); font-weight: 800; font-size: .9rem; color: rgba(255,255,255,.85); }
.home-pill.on { border-color: var(--orange); background: rgba(255,106,0,.14); color: var(--orange); }
.body { padding-top: 22px; }
.count { font-size: .85rem; margin-bottom: 12px; }
.lib { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
@media (min-width: 700px) { .lib { grid-template-columns: repeat(3, 1fr); gap: 14px; } }
@media (min-width: 1000px) { .lib { grid-template-columns: repeat(5, 1fr); } }
.empty { padding: 32px; display: grid; gap: 8px; justify-items: start; }
</style>
