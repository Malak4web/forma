import { createRouter, createWebHistory } from 'vue-router'
import { store, ui } from './stores/app.js'
import { MOBILE } from './mobile/device.js'
import { applySeo } from './seo.js'

const p = (name) => () => import(`./pages/${name}.vue`)
// phones get the app screen when one exists (meta.m), otherwise the website page inside the app shell
const pick = (desk, mob) => (MOBILE && mob ? () => import(`./mobile/${mob}.vue`) : p(desk))

const routes = [
  { path: '/', component: pick('Home', 'MHome'), meta: { m: true, title: 'اتمرن صح من البيت — برامج تمرين وأنظمة أكل وحاسبة سعرات', short: 'فورمة', overlay: true, tab: true } },
  { path: '/library', component: pick('Library', 'MLibrary'), meta: { m: true, title: 'مكتبة التمارين بالفيديو', short: 'المكتبة', desc: 'مكتبة تمارين فورمة بفيديوهات قصيرة وشرح مبسّط للكرش، الرجل، الصدر، الكتف، الكارديو، وإطالة الضهر والرقبة من البيت.', tab: true } },
  { path: '/library/:id', component: pick('Exercise', 'MExercise'), meta: { m: true, title: 'تمرين' } },
  { path: '/programs', component: pick('Programs', 'MPrograms'), meta: { m: true, title: 'برامج التمرين من البيت', short: 'البرامج', desc: 'برامج تمرين جاهزة من البيت بدون أدوات مع مؤقّت يوم بيوم ومتابعة تقدّم: تحدّي 30 يوم، 10 دقايق في اليوم، من غير نط، وضهر ورقبة من غير وجع.', tab: true } },
  { path: '/programs/:id', component: pick('Program', 'MProgram'), meta: { m: true, title: 'برنامج' } },
  { path: '/calculator', component: pick('CalculatorPage', 'MCalculator'), meta: { m: true, title: 'حاسبة السعرات الحرارية ونظام أكل ببلاش', short: 'الحاسبة', desc: 'احسب سعراتك اليومية والماكروز ببلاش واختر نظامك الغذائي لتحصل على خطة أكل مبدئية متظبطة على وزنك وهدفك.' } },
  { path: '/free-plan', component: pick('FreePlan', 'MFreePlan'), meta: { m: true, title: 'نظامك المبدئي', noindex: true } },
  { path: '/pricing', component: pick('Pricing', 'MPricing'), meta: { m: true, title: 'باقات الاشتراك والأسعار', short: 'الباقات', desc: 'اشترك في تحدّي 30 يوم أو فورمة PRO واحصل على كل البرامج كاملة، نظام أكل مفصّل، ومتابعة الوزن والكوتش. الدفع بفودافون كاش أو InstaPay.' } },
  { path: '/register', component: pick('Register', 'MAuth'), meta: { m: true, title: 'حساب جديد', guest: true, bare: true, noindex: true } },
  { path: '/login', component: pick('Login', 'MAuth'), meta: { m: true, title: 'دخول', guest: true, bare: true, noindex: true } },
  { path: '/checkout/:plan', component: pick('Checkout', 'MCheckout'), meta: { m: true, title: 'الدفع', auth: true, bare: true, noindex: true } },
  { path: '/checkout/result/:order', component: pick('CheckoutResult', 'MOrder'), meta: { m: true, title: 'حالة الطلب', auth: true, bare: true, noindex: true } },
  { path: '/account', component: pick('Account', 'MAccount'), meta: { m: true, title: 'حسابي', auth: true, tab: true, noindex: true } },
  { path: '/coach', component: p('Coach'), meta: { m: true, title: 'الكوتش', auth: true, tab: true, noindex: true } },
  { path: '/progress', component: p('Progress'), meta: { m: true, title: 'تقدّمي', auth: true, tab: true, noindex: true } },
  { path: '/diets', component: pick('Diets', 'MDiets'), meta: { m: true, title: '11 نظام أكل للتخسيس والتنشيف والعضل', short: 'أنظمة الأكل', desc: 'دليل 11 نظام غذائي بخطط 30 يوم متظبطة على سعراتك: الكيتو، الصيام المتقطع 16:8، اللو كارب، هاي بروتين، المتوسطي، النباتي، داش، الباليو، الكارب سايكلنج، الكارنيفور، والطيبات.' } },
  { path: '/diets/:slug', component: pick('Diet', 'MDiet'), meta: { m: true, title: 'نظام أكل' } },
  { path: '/training', component: pick('Trainings', 'MTrainings'), meta: { m: true, title: '11 نظام تدريب للجيم والبيت بالفيديو', short: 'أنظمة التدريب', desc: '11 نظام تدريب مشهور ببرامج 4 أسابيع وفيديوهات لكل تمرين: فول بادي، أبر/لوور، بوش بول ليجز، برو سبليت، 5×5، جيرمان فوليوم، HIIT، تاباتا، كاليسثنكس، فانكشنال، ومرونة.' } },
  { path: '/training/:slug', component: pick('Training', 'MTraining'), meta: { m: true, title: 'نظام تدريب' } },
  { path: '/calories', component: pick('Calories', 'MCalories'), meta: { m: true, title: 'دليل سعرات الأكل المصري وحاسبة الوجبات', short: 'سعرات الأكل', desc: 'ابحث عن سعرات أي أكلة مصرية أو عادية (كشري، حواوشي، فول، طعمية، عيش بلدي، فراخ، كنافة...) واحسب مجموع وجبتك (سعرات، بروتين، كارب، دهون) في ثانية.' } },
  { path: '/calories/:slug', component: pick('FoodDetail', 'MFoodDetail'), meta: { m: true, title: 'سعرات الأكلة', short: 'سعرات الأكل' } },
  { path: '/tools', component: pick('Tools', 'MTools'), meta: { m: true, title: 'حاسبات اللياقة المجانية (بروتين، نسبة دهون، BMI، مية)', short: 'الحاسبات', desc: 'حاسبات مجانية سريعة من فورمة: احتياج البروتين اليومي، نسبة الدهون في الجسم (US Navy)، الوزن المثالي والـ BMI، واحتياج المية.' } },
  { path: '/tools/:slug', component: pick('Tools', 'MTools'), meta: { m: true, title: 'حاسبة لياقة', short: 'الحاسبات' } },
  { path: '/about', component: p('About'), meta: { m: true, title: 'عن فورمة ومنهجية الحسابات', short: 'عن فورمة', desc: 'مين فورمة والكوتش المقنّع؟ منهجية حساب السعرات والماكروز ونسبة الدهون وإخلاء المسؤولية الطبي.' } },
  { path: '/workout/:program/:day', component: p('Workout'), meta: { m: true, title: 'تمرين اليوم', bare: true, noindex: true } },
  { path: '/admin/claim', component: p('AdminClaim'), meta: { title: 'تفعيل الأدمن', auth: true, noindex: true } },
  { path: '/admin', component: pick('AdminDashboard', 'MAdminDashboard'), meta: { m: true, title: 'لوحة التحكم (أدمن)', short: 'الإدارة', auth: true, admin: true, noindex: true } },
  { path: '/admin/exercises', component: p('AdminExercises'), meta: { title: 'الفيديوهات والتمارين (أدمن)', short: 'الفيديوهات', auth: true, admin: true, noindex: true } },
  { path: '/admin/programs', component: p('AdminPrograms'), meta: { title: 'البرامج (أدمن)', short: 'البرامج', auth: true, admin: true, noindex: true } },
  { path: '/admin/members', component: p('AdminMembers'), meta: { title: 'الأعضاء (أدمن)', short: 'الأعضاء', auth: true, admin: true, noindex: true } },
  { path: '/admin/subscriptions', component: p('AdminSubscriptions'), meta: { title: 'الاشتراكات (أدمن)', short: 'الاشتراكات', auth: true, admin: true, noindex: true } },
  { path: '/admin/followups', component: p('AdminFollowUps'), meta: { title: 'المتابعات (أدمن)', short: 'المتابعات', auth: true, admin: true, noindex: true } },
  { path: '/admin/inbox', component: p('AdminInbox'), meta: { title: 'رسايل المشتركين (أدمن)', short: 'الرسايل', auth: true, admin: true, noindex: true } },
  { path: '/admin/orders', component: pick('AdminOrders', 'MAdminOrders'), meta: { m: true, title: 'الطلبات (أدمن)', short: 'الطلبات', auth: true, admin: true, noindex: true } },
  { path: '/admin/settings', component: p('AdminSettings'), meta: { title: 'الأسعار والدفع (أدمن)', short: 'الأسعار والدفع', auth: true, admin: true, noindex: true } },
  { path: '/admin/transformations', component: p('AdminTransformations'), meta: { title: 'التحولات (أدمن)', short: 'التحولات', auth: true, admin: true, noindex: true } },
  { path: '/:pathMatch(.*)*', component: p('NotFound'), meta: { title: 'الصفحة مش موجودة', noindex: true } },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash, top: 80 }
    return { top: 0 }
  },
})

router.beforeEach((to) => {
  if (to.meta.auth && !store.user) return { path: to.meta.admin ? '/login' : '/register', query: { next: to.fullPath } }
  if (to.meta.admin && !store.user?.is_admin) return '/account'
  if (to.meta.guest && store.user) return to.query.next || '/account'
})

// history depth lets the app header decide between "back" and a sensible parent link
let depth = 0
router.afterEach((to, from, failure) => {
  if (!failure) depth = window.history.state?.position ?? depth
  applySeo({
    title: to.meta.title,
    description: to.meta.desc,
    path: to.path,
    noindex: Boolean(to.meta.noindex),
  })
  ui.title = to.meta.short || to.meta.title
})
export const canGoBack = () => depth > 0

export default router
