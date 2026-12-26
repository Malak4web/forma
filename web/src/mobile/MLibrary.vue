<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MAppBar from './MAppBar.vue'
import { videos, categories, fmt, isLatin } from '../data.js'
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
  <div class="m-screen with-tabs">
    <MAppBar title="المكتبة" :subtitle="`${list.length} فيديو`" :back="false">
      <button type="button" class="home-tgl" :class="{ on: homeOnly }" :aria-pressed="homeOnly" @click="homeOnly = !homeOnly">
        من البيت
      </button>
    </MAppBar>

    <div class="m-pad search-w">
      <label class="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
        <input v-model="q" class="m-input" type="search" placeholder="دوّر: Squat، كرش، ضهر، كشري…" aria-label="دوّر على تمرين" />
        <button v-if="q" type="button" class="clr" aria-label="امسح البحث" @click="q = ''">✕</button>
      </label>
    </div>

    <div class="m-chips cats" role="group" aria-label="تصفية حسب العضلة">
      <button v-for="c in categories" :key="c.id" :aria-pressed="cat === c.id" :class="{ on: cat === c.id }" @click="cat = c.id">{{ c.label }}</button>
    </div>

    <div v-if="list.length" class="m-pad vgrid">
      <RouterLink v-for="v in list" :key="v.id" :to="`/library/${v.id}`" class="m-reel">
        <img :src="v.img" alt="" loading="lazy" referrerpolicy="no-referrer" />
        <span class="d">{{ fmt(v.sec) }}</span>
        <span class="t">
          <b :class="{ ar: !isLatin(v.title) }">{{ v.title }}</b>
          <small v-if="v.ar && v.ar !== v.title">{{ v.ar }}</small>
        </span>
      </RouterLink>
    </div>

    <div v-else class="m-empty">
      <p>مفيش فيديو بالبحث ده.</p>
      <button class="btn btn-ghost btn-sm" @click="q = ''; cat = 'all'; homeOnly = false">اعرض الكل</button>
    </div>
  </div>
</template>

<style scoped>
.home-tgl { height: 34px; padding: 0 12px; border-radius: 999px; font-size: .76rem; font-weight: 800; background: var(--m-card-2); border: 1px solid var(--m-hair); color: var(--muted); }
.home-tgl.on { background: rgba(255, 106, 0, .16); border-color: var(--orange); color: var(--orange); }
.search-w { padding-top: 8px; }
.search { position: relative; display: block; }
.search svg { position: absolute; inset-inline-start: 14px; top: 50%; translate: 0 -50%; width: 19px; height: 19px; fill: none; stroke: var(--muted); stroke-width: 2.2; pointer-events: none; }
.search .m-input { padding-inline: 42px 38px; }
.clr { position: absolute; inset-inline-end: 8px; top: 50%; translate: 0 -50%; width: 30px; height: 30px; border-radius: 50%; color: var(--muted); font-weight: 900; display: grid; place-items: center; }
.cats { margin-top: 10px; }
.vgrid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; padding-top: 14px; padding-bottom: 16px; }
.vgrid .m-reel { width: 100%; }
</style>
