@php($arabic = app()->isLocale('ar'))
@extends('layouts.app')
@section('title', $arabic ? 'تصليح فوري | RELOOP' : 'Instant repair | RELOOP')
@section('content')
<main class="instant-repair-page mx-auto max-w-7xl px-4 py-8 sm:py-12 lg:px-6">
    <section class="instant-repair-hero">
        <div class="instant-repair-copy">
            <span class="instant-repair-kicker"><span class="material-symbols-outlined" aria-hidden="true">handyman</span> RELOOP CARE</span>
            <h1>{{ $arabic ? 'جهازك يحتاج عناية؟' : 'Your device needs care?' }}</h1>
            <p>{{ $arabic ? 'من تبديل البطارية إلى إصلاح الأعطال، خبراؤنا يساعدوك ويهتموا بجهازك من باب بيتك.' : 'From battery replacement to device repairs, our specialists take care of your tech at your doorstep.' }}</p>
            <div class="instant-repair-actions">
                <a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=support%40reloop.jo&amp;su={{ rawurlencode($arabic ? 'طلب صيانة جهاز' : 'Device repair request') }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $arabic ? 'كتابة بريد إلى support@reloop.jo' : 'Compose an email to support@reloop.jo' }}" class="instant-repair-primary"><span class="material-symbols-outlined" aria-hidden="true">mail</span>{{ $arabic ? 'أرسل مشكلة جهازك إلى support@reloop.jo' : 'Email support@reloop.jo' }}</a>
                <a href="{{ route('locations') }}" class="instant-repair-secondary"><span class="material-symbols-outlined" aria-hidden="true">location_on</span>{{ $arabic ? 'أقرب نقطة تسليم' : 'Find a nearby hub' }}</a>
            </div>
        </div>
        <div class="instant-repair-visual instant-repair-stage" aria-label="{{ $arabic ? 'باص الصيانة المتحرك من RELOOP' : 'RELOOP mobile repair service bus' }}">
            <img class="instant-repair-van-art" src="{{ asset('images/instant-repair/reloop-service-bus.svg') }}" alt="" width="360" height="200" fetchpriority="high" decoding="async">
        </div>
    </section>
    <section class="instant-repair-benefits" aria-label="{{ $arabic ? 'مميزات الصيانة' : 'Repair service benefits' }}">
        @foreach($arabic ? [['verified_user','صيانة موثوقة','فريق متخصص يهتم بجهازك.'],['home_repair_service','لحد باب بيتك','ننسق معك خدمة مريحة لموقعك.'],['shield','ضمان ومتابعة','نتابع الخدمة ونحفظ حقك.']] : [['verified_user','Trusted specialists','Experienced technicians care for your device.'],['home_repair_service','At your doorstep','We coordinate convenient service for your location.'],['shield','Warranty and follow-up','Support continues after the repair.']] as [$icon,$title,$text])
            <article><span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span><div><h2>{{ $title }}</h2><p>{{ $text }}</p></div></article>
        @endforeach
    </section>
    <section class="repair-explainer">
        <header><span class="instant-repair-kicker">{{ $arabic ? 'منصة واحدة لكل احتياجات جهازك' : 'ONE PLACE FOR YOUR DEVICE' }}</span><h2>{{ $arabic ? 'كيف يساعدك RELOOP؟' : 'More than a repair visit' }}</h2><p>{{ $arabic ? 'من أول فحص الجهاز لحد ما يرجع جاهز للاستخدام، بتلاقي خدمات RELOOP مترابطة وواضحة.' : 'From the first device check to its next useful life, RELOOP brings the full device-care journey together.' }}</p></header>
        <div class="repair-service-grid">
            @foreach($arabic ? [['smart_toy','فحص ذكي بالذكاء الاصطناعي','اعرف حالة جهازك ومشكلته وخذ تقديراً أولياً يساعدك تقرر الخطوة المناسبة.'],['build_circle','صيانة وإصلاح','اطلب مساعدة مختص لتبديل البطارية أو معالجة أعطال الجهاز، مع متابعة واضحة للطلب.'],['storefront','سوق للأجهزة المستعملة','إذا كان جهازك مناسباً، اعرضه في سوق RELOOP ليجد مستخدماً جديداً بدل ما يبقى بلا استخدام.'],['location_on','نقاط تسليم قريبة','لما يحتاج الجهاز فحصاً حضورياً أو ما ينفع إصلاحه، اعثر على نقطة تسليم مناسبة بالقرب منك.'],['loyalty','محفظة ومكافآت','تابع نقاطك ومكافآتك من إعادة الاستخدام والمشاركة في دورة تقنية أكثر استدامة.'],['support_agent','تواصل ومتابعة','راسل فريقنا بتفاصيل المشكلة وتابع الخطوات، وخلي بيانات طلبك محفوظة للرجوع إليها.']] : [['smart_toy','AI device check','Understand your device condition and get an initial estimate to choose the right next step.'],['build_circle','Repair and maintenance','Request a specialist for battery replacement or other device issues, with clear service follow-up.'],['storefront','Second-life marketplace','If your device is still useful, list it on RELOOP so someone else can keep it in circulation.'],['location_on','Nearby drop-off hubs','Find a convenient hub for an in-person assessment or devices that cannot be repaired.'],['loyalty','Wallet and rewards','Track points earned through reuse and community participation in one place.'],['support_agent','Support and follow-up','Send our team the device details and follow the service steps with your request history in one place.']] as [$icon,$title,$text])
                <article><span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span><h3>{{ $title }}</h3><p>{{ $text }}</p></article>
            @endforeach
        </div>
    </section>
    <section class="repair-process"><div><span class="instant-repair-kicker">{{ $arabic ? 'خطوات بسيطة وواضحة' : 'SIMPLE, CLEAR STEPS' }}</span><h2>{{ $arabic ? 'ابدأ طلب الصيانة' : 'Start a repair request' }}</h2></div><ol>
        @foreach($arabic ? ['اكتب نوع الجهاز وموديله والمشكلة التي تواجهك.','أرسل التفاصيل لفريق الصيانة أو زر أقرب نقطة تسليم.','نتواصل معك لتوضيح الخيارات والموعد والتكلفة قبل بدء العمل.','تابع الصيانة واستلم جهازك مع تفاصيل الضمان المتفق عليه.'] : ['Tell us your device type, model, and what is going wrong.','Email the repair team or visit a nearby drop-off hub.','We will confirm service options, timing, and cost before work begins.','Follow the repair and receive your device with the agreed warranty details.'] as $step)
            <li>{{ $step }}</li>
        @endforeach
    </ol><div class="instant-repair-actions"><a href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=support%40reloop.jo&amp;su={{ rawurlencode($arabic ? 'طلب صيانة جهاز' : 'Device repair request') }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $arabic ? 'كتابة بريد إلى support@reloop.jo' : 'Compose an email to support@reloop.jo' }}" class="instant-repair-primary"><span class="material-symbols-outlined" aria-hidden="true">mail</span>{{ $arabic ? 'أرسل تفاصيل جهازك' : 'Describe your device issue' }}</a><a href="{{ route('locations') }}" class="instant-repair-secondary">{{ $arabic ? 'تصفح نقاط التسليم' : 'Browse drop-off hubs' }}</a></div></section>
    <section class="instant-repair-contact" aria-label="{{ $arabic ? 'معلومات التواصل' : 'Contact information' }}">
        <a class="instant-repair-contact-card" href="mailto:{{ config('app.support_email') }}">
            <span class="material-symbols-outlined" aria-hidden="true">mail</span>
            <span><small>{{ __('ui.email') }}</small><strong>{{ config('app.support_email') }}</strong></span>
        </a>
        @if(config('app.support_phone'))
            @php($supportPhoneLink = preg_replace('/[^0-9+]/', '', config('app.support_phone')))
            <a class="instant-repair-contact-card" href="tel:{{ $supportPhoneLink }}">
                <span class="material-symbols-outlined" aria-hidden="true">call</span>
                <span><small>{{ __('ui.phone') }}</small><strong dir="ltr">{{ config('app.support_phone') }}</strong></span>
            </a>
        @endif
        <a class="instant-repair-contact-card" href="https://maps.google.com/?q=Amman%2C+Jordan" target="_blank" rel="noopener noreferrer">
            <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
            <span><small>{{ __('ui.address') }}</small><strong>{{ $arabic ? 'عمّان، الأردن' : 'Amman, Jordan' }}</strong></span>
        </a>
    </section>
</main>
@endsection
