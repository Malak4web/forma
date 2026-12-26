<script setup>
import MAppBar from '../mobile/MAppBar.vue'
import { MOBILE } from '../mobile/device.js'
</script>

<template>
  <div :class="{ 'm-screen': MOBILE }">
    <MAppBar v-if="MOBILE" title="404" fallback="/" />
    <section class="wrap nf">
      <span class="num big">404</span>
      <h1>الصفحة دي مش موجودة</h1>
      <p class="muted">يمكن اللينك اتغيّر أو اتمسح. ارجع للرئيسية أو كمّل من هنا:</p>
      <div class="btns">
        <RouterLink to="/" class="btn btn-primary">الرئيسية</RouterLink>
        <RouterLink to="/calculator" class="btn btn-ghost">حاسبة السعرات</RouterLink>
        <RouterLink to="/programs/30" class="btn btn-ghost">تحدّي 30 يوم</RouterLink>
        <RouterLink to="/library" class="btn btn-ghost">المكتبة</RouterLink>
      </div>
    </section>
  </div>
</template>

<style scoped>
.nf { min-height: 60svh; align-content: center; padding-block: 48px; display: grid; gap: 12px; justify-items: start; }
.big { font-size: clamp(7rem, 30vw, 12rem); line-height: .8; color: transparent; -webkit-text-stroke: 3px var(--orange); }
h1 { font-size: clamp(2rem, 7vw, 3rem); }
.btns { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 6px; }
</style>
