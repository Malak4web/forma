<script setup>
import MAppBar from '../mobile/MAppBar.vue'
import { MOBILE } from '../mobile/device.js'
import SocialLinks from '../components/SocialLinks.vue'
import { DIETS } from '../diets/data.js'
import { applySeo } from '../seo.js'

applySeo({
  title: 'عن فورمة (FORMA) ومنهجية الحسابات | فورمة',
  description: 'مين فورمة والكوتش المقنّع؟ منصة تدريب وتغذية أونلاين مصرية بالعامية المصرية — منهجية حساب السعرات والماكروز والتمارين وإخلاء المسؤولية الطبي.',
  path: '/about',
  image: '/img/cover-1640.webp',
})
</script>

<template>
  <article class="sx" :class="{ mob: MOBILE }">
    <MAppBar v-if="MOBILE" title="عن فورمة" fallback="/" />

    <header class="sx-hero">
      <picture>
        <source media="(min-width: 700px)" srcset="/img/banners/pro-960.webp" />
        <img class="sx-hero-img" src="/img/banners/pro-640.webp" alt="" fetchpriority="high" />
      </picture>
      <div class="wrap sx-hero-in">
        <span class="sx-en">ABOUT FORMA</span>
        <h1>مين <span class="hl">فورمة</span>؟</h1>
        <p class="sx-lead">منصة تدريب وتغذية أونلاين مصرية مع الكوتش المقنّع — هدفنا نخلّي التمرين الصح والأكل المظبوط سهلين، عمليين، وبالعامية المصرية من غير تعقيد ولا وعود وهمية.</p>
      </div>
    </header>

    <section class="wrap ab-sec">
      <div class="ab-card">
        <h2>إحنا بنقدّم إيه؟</h2>
        <ul>
          <li><b>برامج تمرين من البيت والجيم:</b> جداول يوم بيوم، ومكتبة فيديوهات قصيرة واضحة لكل تمرين (أسماء التمارين بالإنجليزية الأصلية عشان تتعلّم الصح).</li>
          <li><b>{{ DIETS.length }} نظام أكل بخطة 30 يوم:</b> من الكيتو والصيام المتقطع للو كارب والطيبات، مع كميات متظبطة على سعراتك.</li>
          <li><b>دليل سعرات الأكل المصري وحاسبات مجانية:</b> تعرف سعرات الأكل اللي بتاكله فعلاً (كشري، فول، طعمية، عيش بلدي، فراخ…) وتحسب وجبتك في ثانية.</li>
        </ul>
      </div>

      <div class="ab-card">
        <h2>منهجية الحسابات (شفافية كاملة)</h2>
        <ul>
          <li><b>السعرات الحرارية (TDEE):</b> بنستخدم معادلة <b>Mifflin-St Jeor</b> المعتمدة عالميًا لحساب معدل الحرق الأساسي (BMR) مضروبًا في معامل النشاط، مع عجز/فائض معتدل حسب هدفك.</li>
          <li><b>نسبة الدهون:</b> بنستخدم معادلة <b>US Navy</b> المعتمدة على قياسات الطول والوسط والرقبة (والورك للسيدات).</li>
          <li><b>سعرات الأكل المصري:</b> أرقام تقريبية مبنية على قواعد بيانات التغذية (USDA) ومتوسط وصفات الطبخ المصري، وبتتغيّر حسب كمية الزيت أو السمنة.</li>
        </ul>
      </div>

      <div class="sx-warn" style="margin: 0">
        <b>إخلاء مسؤولية طبي</b>
        <p>كل البرامج والأنظمة والحاسبات على فورمة إرشادية وتعليمية للأصحاء فقط، ومش بديل عن استشارة طبيب أو أخصائي تغذية. لو عندك حالة طبية مزمنة أو وجع شديد أو مستمر أثناء التمرين، وقّف واكشف عند دكتور فورًا. مفيش عندنا وعود طبية أو «خس 10 كيلو في أسبوع».</p>
      </div>

      <div class="ab-cta">
        <div>
          <h2>جاهز تبدأ <span class="hl">معانا؟</span></h2>
          <p class="muted">احسب سعراتك وخد نظامك ببلاش، أو جرّب أول 3 أيام من تحدي 30 يوم من البيت.</p>
        </div>
        <div class="ab-btns">
          <RouterLink to="/calculator" class="btn btn-primary">احسب سعراتك ببلاش</RouterLink>
          <RouterLink to="/programs/30" class="btn btn-ghost">ابدأ تحدّي 30 يوم</RouterLink>
        </div>
      </div>

      <div class="ab-card">
        <h2>تابع فورمة على المنصات الرسمية</h2>
        <SocialLinks />
      </div>
    </section>
  </article>
</template>

<style scoped>
.ab-sec { padding-top: 28px; display: grid; gap: 18px; max-width: 820px; }
.ab-card { border: 2px solid #262626; border-radius: 6px; background: #0f0f0f; padding: 20px; display: grid; gap: 12px; }
.ab-card h2 { font-size: 1.6rem; color: var(--orange); }
.ab-card ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 10px; }
.ab-card li { line-height: 1.8; color: rgba(255,255,255,.86); font-size: .95rem; }
.ab-card li b { color: #fff; }
.ab-cta { display: grid; gap: 14px; padding: 22px; border-radius: 14px; background: #121212; border: 2px solid var(--orange); box-shadow: 6px 6px 0 var(--orange); }
.ab-cta h2 { font-size: 1.8rem; }
.ab-btns { display: flex; flex-wrap: wrap; gap: 10px; }
</style>
