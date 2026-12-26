<script setup>
import { ref, computed } from 'vue'
import MAppBar from './MAppBar.vue'
import MRail from './MRail.vue'
import BottomSheet from '../components/BottomSheet.vue'
import TransformationsMarquee from '../components/TransformationsMarquee.vue'
import SocialLinks from '../components/SocialLinks.vue'
import MemberToday from '../components/MemberToday.vue'
import { videos, programs, programDay, plans, meta } from '../data.js'
import { store, nextWorkout, hasAccess, greeting } from '../stores/app.js'
import { DIETS, dietBySlug } from '../diets/data.js'
import { TRAININGS } from '../training/data.js'

const menuOpen = ref(false)
const next = computed(() => nextWorkout())
const nextDay = computed(() => (next.value ? programDay(next.value.program, next.value.day) : null))
const p = computed(() => next.value?.program)
const firstName = computed(() => store.user?.name?.split(' ')[0])
const nextEstMin = computed(() => {
  const d = nextDay.value
  if (!d) return 10
  if (d.rest) return 6
  return Math.max(5, Math.round(d.items.reduce((s, i) => s + (i.work || 40) + (i.rest || 20), 0) * (d.rounds || 3) / 60))
})
const nextFree = computed(() => p.value && next.value && (hasAccess(p.value.id) || next.value.day <= meta.freeDays))

const library = computed(() => videos.filter((v) => v.home).slice(0, 8))
const tay = dietBySlug('tayyibat')
const dietsSorted = [tay, ...DIETS.filter((x) => x.slug !== 'tayyibat')]
const pro = computed(() => plans.find((x) => x.highlight) || plans.at(-1))

const goals = [
  { cat: 'belly', label: 'الكرش', img: 'climbers' },
  { cat: 'legs', label: 'الرجل', img: 'squat' },
  { cat: 'back', label: 'الضهر', img: 'bridge' },
  { cat: 'upper', label: 'الصدر', img: 'pushups' },
  { cat: 'pain', label: 'إطالة', img: 'toetouch' },
  { cat: 'cardio', label: 'كارديو', img: 'jacks' },
  { cat: 'food', label: 'الأكل', img: 'koshari' },
]

const shortcuts = [
  { to: '/calculator', ic: '🔥', t: 'حاسبة السعرات', s: 'نظام أكل ببلاش' },
  { to: '/calories', ic: '🍽️', t: 'سعرات الأكل', s: 'أكل مصري + طبقك' },
  { to: '/diets', ic: '🥗', t: 'أنظمة الأكل', s: `${DIETS.length} خطة 30 يوم` },
  { to: '/tools', ic: '🧮', t: 'حاسبات اللياقة', s: 'بروتين · دهون · BMI' },
]
</script>

<template>
  <div class="m-screen with-tabs home">
    <!-- Native App Bar -->
    <MAppBar :back="false">
      <template #start>
        <div v-if="store.user" class="hi">
          <small>{{ greeting() }}{{ firstName ? ` يا ${firstName}` : '' }} 👊</small>
          <b>يومك النهارده</b>
        </div>
        <RouterLink v-else to="/" class="logo">
          <img src="/img/logo-icon.webp" alt="" />
          <span><b>فورمة</b><i class="en">FORMA APP</i></span>
        </RouterLink>
      </template>

      <RouterLink to="/library" class="mib" aria-label="بحث في المكتبة">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
      </RouterLink>
      <button type="button" class="mib" aria-label="الأدوات والمزيد" @click="menuOpen = true">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2" /><rect x="14" y="3" width="7" height="7" rx="2" /><rect x="3" y="14" width="7" height="7" rx="2" /><rect x="14" y="14" width="7" height="7" rx="2" /></svg>
      </button>
    </MAppBar>

    <!-- ========== SIGNED-IN MEMBER APP HOME ========== -->
    <template v-if="store.user">
      <div class="m-pad"><MemberToday mobile /></div>
      <div v-if="!store.subscription" class="m-pad blk">
        <RouterLink to="/pricing" class="pro-strip">
          <span class="ps-ic">⭐</span>
          <span class="ps-t"><b>افتح كل البرامج والكوتش</b><small>تحدي 30 يوم + متابعة أسبوعية</small></span>
          <span class="ps-go">الباقات ←</span>
        </RouterLink>
      </div>
    </template>

    <!-- ========== GUEST NATIVE APP HOME ========== -->
    <template v-else>
      <MRail :dots="true" :gap="10" class="banners">
        <RouterLink to="/programs/30" class="ban">
          <img src="/img/banners/challenge-640.webp" srcset="/img/banners/challenge-640.webp 640w, /img/banners/challenge-960.webp 960w" sizes="340px" alt="" class="bg" fetchpriority="high" />
          <span class="m-tag">الأكتر طلبًا</span>
          <h3>تحدّي الـ <span class="num hl">30</span> يوم</h3>
          <small>من البيت · أول 3 أيام ببلاش</small>
          <span class="mini">ابدأ اليوم 1</span>
        </RouterLink>
        <RouterLink to="/calculator" class="ban org">
          <img src="/img/banners/calculator-640.webp" srcset="/img/banners/calculator-640.webp 640w, /img/banners/calculator-960.webp 960w" sizes="340px" alt="" class="bg" loading="lazy" />
          <h3>اكتب «نظام»… واحسب سعراتك</h3>
          <small>نظام أكل مبدئي في دقيقة</small>
          <span class="mini">احسب ببلاش</span>
        </RouterLink>
        <RouterLink to="/pricing" class="ban">
          <img src="/img/banners/pro-640.webp" srcset="/img/banners/pro-640.webp 640w, /img/banners/pro-960.webp 960w" sizes="340px" alt="" class="bg" loading="lazy" />
          <h3>{{ pro?.name || 'فورمة PRO' }}</h3>
          <small v-if="pro">كل البرامج كاملة · <span class="num">{{ pro.price }}</span> ج.م {{ pro.period }}</small>
          <span class="mini">شوف الباقات</span>
        </RouterLink>
      </MRail>

      <!-- Quick Native Tools Grid -->
      <section class="m-pad blk">
        <div class="qgrid">
          <RouterLink v-for="s in shortcuts" :key="s.to" :to="s.to" class="qtile">
            <span class="qic">{{ s.ic }}</span>
            <div><b>{{ s.t }}</b><small>{{ s.s }}</small></div>
          </RouterLink>
        </div>
      </section>

      <MRail title="اتمرن حسب هدفك" :counter="false" :gap="12">
        <RouterLink v-for="g in goals" :key="g.cat" :to="{ path: '/library', query: { cat: g.cat } }" class="goal">
          <span><img :src="`/img/thumbs/${g.img}.webp`" alt="" /></span>{{ g.label }}
        </RouterLink>
      </MRail>

      <section v-if="p && nextDay" class="m-pad blk">
        <header class="bh"><h2>تمرين النهارده</h2><span class="num cnt">DAY {{ next.day }}</span></header>
        <RouterLink :to="`/workout/${p.id}/${next.day}`" class="m-li">
          <img :src="nextDay.items[0]?.img || p.img" alt="" />
          <span class="x">
            <b>{{ p.title }} · اليوم {{ next.day }}</b>
            <small class="en">{{ nextDay.items.map((i) => i.title).join(' · ') }}</small>
            <small>{{ nextDay.rest ? 'راحة نشيطة' : `حوالي ${nextEstMin} دقايق` }} · {{ nextFree ? 'متاح ببلاش' : 'للمشتركين' }}</small>
          </span>
          <span class="go">▶</span>
        </RouterLink>
      </section>
    </template>

    <!-- ========== DISCOVERY RAILS ========== -->
    <MRail title="مكتبة التمارين" :total="library.length" arrows all="/library">
      <RouterLink v-for="v in library" :key="v.id" :to="`/library/${v.id}`" class="m-reel">
        <img :src="v.img" alt="" loading="lazy" referrerpolicy="no-referrer" />
        <span class="d">0:{{ String(v.sec).padStart(2, '0') }}</span>
        <span class="t"><b>{{ v.title }}</b><small v-if="v.ar && v.ar !== v.title">{{ v.ar }}</small></span>
      </RouterLink>
    </MRail>

    <!-- Featured: Al-Tayyibat -->
    <div class="m-pad blk">
      <RouterLink to="/diets/tayyibat" class="tay">
        <span class="tay-b">
          <span class="tay-k">نظام مميّز</span>
          <b>نظام الطيبات</b>
          <small>كُل لما تجوع، قايمة مسموح وممنوع واضحة، وخطة 30 يوم جاهزة.</small>
        </span>
        <svg class="tay-go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg>
      </RouterLink>
    </div>

    <MRail title="أنظمة الأكل" :total="dietsSorted.length" all="/diets" all-label="الكل">
      <RouterLink v-for="dt in dietsSorted" :key="dt.slug" :to="`/diets/${dt.slug}`" class="dcard">
        <small class="en">{{ dt.en }}</small>
        <b>{{ dt.name }}</b>
        <span class="d30">{{ dt.macros ? `كارب ${dt.macros.c}%` : 'من غير سعرات' }} · {{ dt.level }}</span>
      </RouterLink>
    </MRail>

    <MRail title="أنظمة التدريب" :total="TRAININGS.length" all="/training" all-label="الكل">
      <RouterLink v-for="tr in TRAININGS" :key="tr.slug" :to="`/training/${tr.slug}`" class="dcard">
        <small class="en">{{ tr.en }}</small>
        <b>{{ tr.name }}</b>
        <span class="wkc" aria-hidden="true"><i v-for="(k, i) in tr.split" :key="i" :class="{ on: k !== 'rest' }"></i></span>
        <span class="d30">{{ tr.daysPerWeek }} أيام · {{ tr.level }}</span>
      </RouterLink>
    </MRail>

    <!-- Transformations (kept intact) -->
    <TransformationsMarquee v-if="!store.user" />

    <MRail title="البرامج" :total="programs.length" all="/programs">
      <RouterLink v-for="pr in programs" :key="pr.id" :to="`/programs/${pr.id}`" class="prog m-card">
        <img :src="pr.img" alt="" loading="lazy" />
        <div>
          <b>{{ pr.title }}</b>
          <small><span class="num amber">{{ pr.days }}</span> يوم · <span class="num amber">{{ pr.mins }}</span> د</small>
        </div>
      </RouterLink>
    </MRail>

    <section class="m-pad blk">
      <SocialLinks title="تابع الكوتش المقنّع — ريلز جديدة كل يوم" />
    </section>
    <div style="height: 16px"></div>

    <!-- Native App Explore / Tools Drawer -->
    <BottomSheet :open="menuOpen" title="كل أدوات فورمة" @close="menuOpen = false">
      <div class="drawer-grid" @click="menuOpen = false">
        <RouterLink to="/calculator" class="dr-item"><span>🔥</span><b>حاسبة السعرات</b></RouterLink>
        <RouterLink to="/calories" class="dr-item"><span>🍽️</span><b>سعرات الأكل</b></RouterLink>
        <RouterLink to="/tools" class="dr-item"><span>🧮</span><b>حاسبات اللياقة</b></RouterLink>
        <RouterLink to="/diets" class="dr-item"><span>🥗</span><b>أنظمة الأكل</b></RouterLink>
        <RouterLink to="/training" class="dr-item"><span>🏋️</span><b>أنظمة التدريب</b></RouterLink>
        <RouterLink to="/programs" class="dr-item"><span>📅</span><b>البرامج</b></RouterLink>
        <RouterLink to="/library" class="dr-item"><span>🎬</span><b>المكتبة</b></RouterLink>
        <RouterLink to="/pricing" class="dr-item"><span>⭐</span><b>الباقات</b></RouterLink>
        <RouterLink to="/about" class="dr-item"><span>ℹ️</span><b>عن فورمة</b></RouterLink>
        <RouterLink v-if="store.user?.is_admin" to="/admin" class="dr-item adm"><span>🛠️</span><b>لوحة الأدمن</b></RouterLink>
      </div>
    </BottomSheet>
  </div>
</template>

<style scoped>
.logo { display: inline-flex; align-items: center; gap: 9px; flex: 1; }
.logo img { width: 34px; height: 34px; border-radius: 11px; }
.logo b { font-family: var(--f-head); font-weight: 400; font-size: 1.4rem; line-height: 1; display: block; }
.logo i { font-style: normal; color: var(--orange); font-size: .58rem; letter-spacing: .28em; display: block; }
.hi { flex: 1; display: grid; line-height: 1.2; }
.hi small { color: var(--muted); font-weight: 800; font-size: .74rem; }
.hi b { font-family: var(--f-body); font-weight: 900; font-size: 1.15rem; }

.blk { padding-top: 16px; }
.bh { display: flex; align-items: center; margin-bottom: 10px; }
.bh h2 { font-family: var(--f-body); font-weight: 900; font-size: 1.06rem; flex: 1; }
.cnt { color: var(--muted); font-size: .95rem; }

.pro-strip { display: flex; align-items: center; gap: 10px; padding: 14px; border-radius: 20px; background: linear-gradient(125deg, rgba(255, 106, 0, .2), rgba(18, 18, 23, .95) 65%); border: 1px solid rgba(255, 106, 0, .4); }
.ps-ic { width: 38px; height: 38px; border-radius: 12px; background: var(--orange); display: grid; place-items: center; font-size: 1.1rem; flex: none; }
.ps-t { flex: 1; display: grid; min-width: 0; }
.ps-t b { font-size: .92rem; }
.ps-t small { font-size: .74rem; color: var(--muted); }
.ps-go { font-size: .8rem; font-weight: 900; color: var(--orange); white-space: nowrap; }

.banners { padding-top: 8px; }
.ban {
  position: relative; width: min(338px, calc(100vw - 38px)); min-height: 192px;
  border-radius: 24px; overflow: hidden; padding: 16px;
  display: flex; flex-direction: column; justify-content: center; align-items: flex-start; gap: 5px;
  isolation: isolate; border: 1px solid var(--m-hair-2);
}
.ban .bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: left center; z-index: -2; }
.ban::after { content: ''; position: absolute; inset: 0; z-index: -1; background: linear-gradient(to left, rgba(7, 7, 9, .86) 0%, rgba(7, 7, 9, .45) 54%, transparent 72%); }
.ban > :not(.bg) { max-width: 62%; }
.ban h3 { font-size: 1.48rem; line-height: 1.12; }
.ban small { font-size: .76rem; color: rgba(255, 255, 255, .86); }
.ban .mini { align-self: flex-start; margin-top: 6px; background: var(--orange); color: #09090b; font-weight: 900; font-size: .76rem; padding: 7px 14px; border-radius: 999px; }
.ban.org { background: var(--orange); color: #09090b; border-color: transparent; }
.ban.org::after { background: linear-gradient(to left, rgba(255, 106, 0, .92) 0%, rgba(255, 106, 0, .52) 55%, transparent 74%); }
.ban.org small { color: rgba(9, 9, 11, .84); font-weight: 700; }
.ban.org .mini { background: #09090b; color: #fff; }

.qgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.qtile {
  display: flex; align-items: center; gap: 10px; padding: 12px;
  border-radius: 18px; background: var(--m-card); border: 1px solid var(--m-hair);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, .04);
  transition: transform .12s, background-color .15s;
}
.qtile:active { transform: scale(.97); background: var(--m-card-2); }
.qic { width: 38px; height: 38px; border-radius: 12px; background: var(--m-card-2); display: grid; place-items: center; font-size: 1.15rem; flex: none; }
.qtile > div { display: grid; min-width: 0; line-height: 1.25; }
.qtile b { font-size: .86rem; font-weight: 800; }
.qtile small { font-size: .7rem; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.goal { width: 70px; display: grid; justify-items: center; gap: 6px; font-size: .74rem; font-weight: 800; }
.goal > span { width: 64px; height: 64px; border-radius: 50%; padding: 2.5px; background: conic-gradient(var(--orange), var(--amber), var(--orange)); }
.goal img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; object-position: center 35%; border: 3px solid var(--m-bg); }

.dcard {
  width: 152px; min-height: 132px; padding: 14px 13px 12px; border-radius: 20px;
  background: var(--m-card); border: 1px solid var(--m-hair);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, .04);
  display: flex; flex-direction: column; gap: 4px; color: #fff;
  transition: transform .12s, border-color .15s;
}
.dcard:active { transform: scale(.97); border-color: var(--orange); }
.dcard .en { color: rgba(255, 255, 255, .62); font-size: .74rem; letter-spacing: .12em; align-self: flex-start; }
.dcard b { font-family: var(--f-body); font-weight: 900; font-size: 1rem; line-height: 1.25; flex: 1; }
.d30 { font-size: .7rem; font-weight: 700; color: rgba(255, 255, 255, .66); }
.wkc { display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; margin-bottom: 4px; }
.wkc i { height: 4px; border-radius: 2px; background: #262632; }
.wkc i.on { background: var(--orange); }

.tay {
  display: flex; align-items: center; gap: 12px; padding: 16px; border-radius: 22px;
  background: linear-gradient(135deg, rgba(255, 106, 0, .14), var(--m-card) 60%);
  border: 1px solid rgba(255, 106, 0, .35); color: #fff;
  transition: transform .12s;
}
.tay:active { transform: scale(.98); }
.tay-b { flex: 1; display: grid; gap: 3px; min-width: 0; }
.tay-k { font-size: .72rem; font-weight: 800; color: var(--amber); }
.tay-b b { font-family: var(--f-head); font-weight: 400; font-size: 1.55rem; line-height: 1.1; }
.tay-b small { font-size: .8rem; color: rgba(255, 255, 255, .72); line-height: 1.55; }
.tay-go { flex: none; width: 22px; height: 22px; color: var(--orange); }

.prog { width: 246px; overflow: hidden; }
.prog img { width: 100%; height: 122px; object-fit: cover; object-position: center 30%; }
.prog div { padding: 11px 13px; display: grid; gap: 2px; }
.prog b { font-size: .95rem; font-weight: 800; }
.prog small { color: var(--muted); font-size: .78rem; }

.drawer-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 6px 0 8px; }
.dr-item { display: flex; align-items: center; gap: 10px; padding: 12px; border-radius: 16px; background: var(--m-card-2); border: 1px solid var(--m-hair); font-weight: 800; font-size: .88rem; }
.dr-item:active { transform: scale(.97); background: #242430; }
.dr-item span { font-size: 1.2rem; }
.dr-item.adm { border-color: rgba(255, 106, 0, .4); background: rgba(255, 106, 0, .12); color: var(--amber); grid-column: 1 / -1; }
</style>
