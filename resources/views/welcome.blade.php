<x-marketing-layout>
    {{-- Hero --}}
    <section class="relative overflow-hidden pt-28 pb-20 lg:pt-36 lg:pb-28">
        <div class="absolute inset-0 -z-10 bg-[radial-gradient(60rem_40rem_at_80%_-10%,rgba(16,185,129,0.14),transparent),radial-gradient(40rem_30rem_at_0%_20%,rgba(14,165,233,0.10),transparent)]"></div>
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(to_right,rgba(15,23,42,0.04)_1px,transparent_1px),linear-gradient(to_bottom,rgba(15,23,42,0.04)_1px,transparent_1px)] bg-[size:56px_56px] [mask-image:radial-gradient(ellipse_at_top,black_30%,transparent_70%)]"></div>

        <div class="mx-auto grid max-w-7xl items-center gap-16 px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 ring-1 ring-brand-600/15">
                    <span class="size-1.5 rounded-full bg-brand-500"></span> GHG Protocol · ISO 14064 · SKDM'ye hazır
                </span>
                <h1 class="mt-6 text-4xl leading-[1.1] font-semibold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                    Karbon ayak izinizi <span class="bg-gradient-to-r from-brand-600 to-sky-600 bg-clip-text text-transparent">ölçün, doğrulayın</span> ve raporlayın.
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-slate-600">
                    {{ $siteName }}; KOBİ'lerden holdinglere, belediyelerden kamu kurumlarına kadar her ölçekte kurumun sera gazı envanterini tek platformda yönetmesini, bağımsız doğrulatmasını ve QR kodlu resmî raporlar üretmesini sağlar.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Ücretsiz Başlayın <x-icon name="arrow-right" class="size-4" /></a>
                    <a href="#demo" class="btn btn-secondary btn-lg"><x-icon name="calendar-days" class="size-4" /> Demo Planlayın</a>
                </div>
                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-600">
                    @foreach (['Kurulum gerektirmez', 'Türkçe ve İngilizce rapor', 'KVKK uyumlu altyapı'] as $item)
                        <li class="flex items-center gap-2"><x-icon name="circle-check" class="size-4 text-brand-600" /> {{ $item }}</li>
                    @endforeach
                </ul>
            </div>

            {{-- Product preview --}}
            <div class="relative">
                <div class="absolute -inset-6 -z-10 rounded-[2rem] bg-gradient-to-tr from-brand-200/50 via-sky-100/40 to-transparent blur-2xl"></div>
                <div class="rounded-2xl bg-white p-2 shadow-2xl ring-1 ring-slate-200">
                    <div class="flex items-center gap-1.5 px-3 py-2">
                        <span class="size-2.5 rounded-full bg-slate-200"></span><span class="size-2.5 rounded-full bg-slate-200"></span><span class="size-2.5 rounded-full bg-slate-200"></span>
                        <span class="ml-3 text-xs text-slate-400">Genel Bakış · 2026</span>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4 sm:p-5">
                        <div class="grid grid-cols-3 gap-3">
                            @foreach ([['Toplam', '1.284', 'tCO₂e', 'text-slate-900'], ['Kapsam 1', '412', 'tCO₂e', 'text-orange-600'], ['Kapsam 2', '596', 'tCO₂e', 'text-sky-600']] as [$l, $v, $u, $c])
                                <div class="rounded-lg bg-white p-3 ring-1 ring-slate-200/70">
                                    <p class="text-[11px] text-slate-500">{{ $l }}</p>
                                    <p class="mt-1 text-lg font-semibold {{ $c }}">{{ $v }} <span class="text-[10px] font-medium text-slate-400">{{ $u }}</span></p>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-3 grid grid-cols-5 gap-3">
                            <div class="col-span-3 rounded-lg bg-white p-3 ring-1 ring-slate-200/70">
                                <p class="text-[11px] font-medium text-slate-500">Yıllık emisyon trendi</p>
                                <div class="mt-3 flex h-28 items-end gap-2">
                                    @foreach ([88, 80, 74, 66, 58, 52] as $i => $h)
                                        <div class="flex flex-1 flex-col justify-end gap-0.5" style="height: {{ $h }}%">
                                            <div class="rounded-sm bg-violet-400" style="height: 25%"></div>
                                            <div class="rounded-sm bg-sky-400" style="height: 45%"></div>
                                            <div class="rounded-sm bg-orange-400" style="height: 30%"></div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-span-2 rounded-lg bg-white p-3 ring-1 ring-slate-200/70">
                                <p class="text-[11px] font-medium text-slate-500">Azaltım hedefi</p>
                                <div class="mt-3 flex items-center justify-center">
                                    <div class="relative size-24 rounded-full" style="background: conic-gradient(var(--color-brand-500) 0 68%, #e2e8f0 68% 100%)">
                                        <div class="absolute inset-2.5 flex flex-col items-center justify-center rounded-full bg-white">
                                            <span class="text-lg font-semibold">%68</span>
                                            <span class="text-[10px] text-slate-400">2030</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center justify-between rounded-lg bg-white p-3 ring-1 ring-slate-200/70">
                            <div class="flex items-center gap-3">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="badge-check" class="size-4" /></span>
                                <div>
                                    <p class="text-xs font-semibold">CFP-2026-7KX2M9QA</p>
                                    <p class="text-[11px] text-slate-500">Yıllık rapor · bağımsız doğrulandı</p>
                                </div>
                            </div>
                            <span class="badge badge-green">Doğrulandı</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Segments --}}
    <section class="border-y border-slate-200 bg-slate-50/60">
        <div class="mx-auto max-w-7xl px-6 py-8 lg:px-8">
            <p class="text-center text-xs font-semibold tracking-wider text-slate-500 uppercase">Her ölçekte kuruma uygun</p>
            <div class="mt-5 grid grid-cols-2 gap-4 text-sm font-medium text-slate-600 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ([['store', 'KOBİ\'ler'], ['building-2', 'Kurumsal Şirketler'], ['landmark', 'Kamu Kurumları'], ['map-pinned', 'Belediyeler'], ['graduation-cap', 'Üniversiteler'], ['factory', 'Sanayi & OSB']] as [$icon, $label])
                    <div class="flex items-center justify-center gap-2"><x-icon :name="$icon" class="size-4 text-slate-400" /> {{ $label }}</div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="ozellikler" class="scroll-mt-20 py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-semibold text-brand-600">Özellikler</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Envanterden doğrulanmış rapora tek platform</h2>
                <p class="mt-4 text-lg text-slate-600">Excel tablolarını ve dağınık belgeleri geride bırakın. Tüm süreç denetlenebilir, izlenebilir ve tekrarlanabilir.</p>
            </div>

            <div class="mt-16 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['layers', 'Kapsam 1, 2 ve 3 envanteri', 'Yakıt, elektrik, ulaşım, atık ve tedarik zinciri emisyonlarını GHG Protocol sınıflandırmasıyla kaydedin.'],
                    ['database', 'Güncel emisyon faktörleri', 'IPCC, DEFRA ve ulusal kaynaklardan derlenen, yıl bazında versiyonlanan faktör kütüphanesi.'],
                    ['calendar-range', 'Aylık, çeyreklik, yıllık dönemler', 'Verileri istediğiniz dönemde girin; raporlar hiyerarşik olarak doğru dönemi otomatik toplar.'],
                    ['badge-check', 'Bağımsız doğrulama akışı', 'Atanan doğrulayıcı belgeleri inceler, ek belge talep eder, yerinde denetim planlar ve onaylar.'],
                    ['shield-alert', 'Otomatik risk skoru', 'ISO 14064-3 yaklaşımıyla belge eksikliği, tutarsızlık ve sapmalar puanlanır.'],
                    ['qr-code', 'QR kodlu resmî raporlar', 'Türkçe ve İngilizce PDF raporlar; herkesin doğrulayabileceği QR kod ve SHA-256 imza.'],
                    ['folder-lock', 'Kanıt belge yönetimi', 'Fatura, sayaç ve tutanakları her emisyon kaynağına bağlayın; rapor anında dondurulur.'],
                    ['target', 'Azaltım hedefleri', 'Baz yılı ve hedef yılı belirleyin, ilerlemeyi panelde anlık takip edin.'],
                    ['history', 'Tam denetim izi', 'Kim, neyi, ne zaman değiştirdi? Tüm işlemler aktivite kaydında saklanır.'],
                ] as [$icon, $title, $text])
                    <div class="group rounded-2xl bg-white p-6 ring-1 ring-slate-200 transition hover:-translate-y-0.5 hover:shadow-lg hover:ring-slate-300">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-600/10 transition group-hover:bg-brand-600 group-hover:text-white">
                            <x-icon :name="$icon" class="size-5" />
                        </span>
                        <h3 class="mt-5 text-base font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Solutions --}}
    <section id="cozumler" class="scroll-mt-20 bg-slate-950 py-24 text-white">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold text-brand-400">Çözümler</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Kurumunuzun yapısına göre şekillenir</h2>
                <p class="mt-4 text-lg text-slate-400">İlk karbon envanterini hazırlayan bir KOBİ ile çok lokasyonlu bir kamu kurumunun ihtiyaçları farklıdır. Platform ikisine de uyum sağlar.</p>
            </div>

            <div class="mt-14 grid gap-6 lg:grid-cols-3">
                @foreach ([
                    ['store', 'KOBİ\'ler', 'Hızlı başlangıç, rehberli veri girişi ve uygun maliyet.', ['Hazır kategori ve faktörler', 'Tedarik zinciri ve ihracat talepleri için rapor', 'SKDM/CBAM sürecine hazırlık', 'Danışmansız kullanım']],
                    ['building-2', 'Kurumsal Şirketler', 'Çoklu ekip, denetim izi ve yatırımcı raporlaması.', ['Ekip ve yetki yönetimi', 'Dönemsel (aylık/çeyreklik) raporlama', 'Risk skoru ve doğrulama akışı', 'Sürdürülebilirlik raporuna veri']],
                    ['landmark', 'Kamu & Belediyeler', 'Kamu binaları, araç filosu ve hizmet emisyonları.', ['İklim eylem planlarına veri altyapısı', 'Şeffaf ve herkese açık doğrulama', 'Birim bazlı envanter', 'Kamuya özel paket ve destek']],
                ] as [$icon, $title, $lead, $items])
                    <div class="flex flex-col rounded-2xl bg-white/5 p-7 ring-1 ring-white/10">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-brand-500/15 text-brand-300"><x-icon :name="$icon" class="size-5" /></span>
                        <h3 class="mt-5 text-xl font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-sm text-slate-400">{{ $lead }}</p>
                        <ul class="mt-6 space-y-3 text-sm text-slate-300">
                            @foreach ($items as $item)
                                <li class="flex gap-2.5"><x-icon name="check" class="mt-0.5 size-4 shrink-0 text-brand-400" /> {{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="nasil-calisir" class="scroll-mt-20 py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-semibold text-brand-600">Nasıl çalışır</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Dört adımda doğrulanmış karbon raporu</h2>
            </div>
            <ol class="mt-16 grid gap-8 md:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Kurumunuzu tanımlayın', 'Kurum tipi, ölçek, baz yılı ve azaltım hedefinizi girin.'],
                    ['Verilerinizi girin', 'Tüketim verilerini ve kanıt belgelerini kategori bazında yükleyin.'],
                    ['Raporu oluşturun', 'Sistem emisyonları hesaplar, verileri dondurur ve PDF raporu üretir.'],
                    ['Doğrulatın ve paylaşın', 'Bağımsız doğrulayıcı onaylar; QR kodla herkes raporu doğrulayabilir.'],
                ] as $i => [$title, $text])
                    <li class="relative">
                        <span class="flex size-10 items-center justify-center rounded-full bg-slate-900 text-sm font-semibold text-white">{{ $i + 1 }}</span>
                        @if ($i < 3)
                            <span class="absolute top-5 left-14 hidden h-px w-[calc(100%-3.5rem)] bg-gradient-to-r from-slate-300 to-transparent lg:block"></span>
                        @endif
                        <h3 class="mt-5 text-base font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Standards --}}
    <section class="border-y border-slate-200 bg-slate-50/60 py-14">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <p class="text-center text-sm font-semibold text-slate-900">Uluslararası standartlarla uyumlu metodoloji</p>
            <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach (['GHG Protocol', 'ISO 14064-1', 'ISO 14064-3', 'IPCC 2006', 'SKDM / CBAM', 'KVKK'] as $std)
                    <div class="flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-slate-700 ring-1 ring-slate-200">
                        <x-icon name="shield-check" class="size-4 text-brand-600" /> {{ $std }}
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Plans --}}
    <section id="paketler" class="scroll-mt-20 py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-semibold text-brand-600">Paketler</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Kurumunuza uygun paketi seçin</h2>
                <p class="mt-4 text-lg text-slate-600">Tüm paketler bulut tabanlıdır, kurulum gerektirmez ve güncellemeler dahildir.</p>
            </div>

            <div class="mt-16 grid gap-6 lg:grid-cols-4">
                @foreach ([
                    ['Başlangıç', 'İlk envanterini hazırlayan KOBİ\'ler için', 'Ücretsiz deneyin', ['1 kurum, 2 kullanıcı', 'Kapsam 1 ve 2 envanteri', 'Yıllık rapor (TR/EN)', 'E-posta desteği'], false, route('register'), 'Ücretsiz Başla'],
                    ['Profesyonel', 'Büyüyen ve ihracat yapan işletmeler', 'Yıllık abonelik', ['5 kullanıcı', 'Kapsam 1, 2 ve 3', 'Aylık / çeyreklik raporlar', 'Bağımsız doğrulama akışı', 'Risk skoru'], true, '#demo', 'Teklif Alın'],
                    ['Kurumsal', 'Holdingler ve çok lokasyonlu şirketler', 'Kuruma özel', ['Sınırsız kullanıcı', 'Öncelikli doğrulama', 'Denetim izi ve raporlama', 'Özel hesap yöneticisi'], false, '#demo', 'Satışla Görüşün'],
                    ['Kamu', 'Bakanlıklar, belediyeler, üniversiteler', 'Kamu mevzuatına uygun', ['Birim bazlı envanter', 'Herkese açık doğrulama', 'Eğitim ve yerinde destek', 'Doğrudan temin / ihale uyumu'], false, '#demo', 'Kamu Teklifi İsteyin'],
                ] as [$name, $for, $price, $features, $featured, $href, $cta])
                    <div @class([
                        'relative flex flex-col rounded-2xl p-7',
                        'bg-slate-950 text-white shadow-xl ring-1 ring-slate-900' => $featured,
                        'bg-white ring-1 ring-slate-200' => ! $featured,
                    ])>
                        @if ($featured)
                            <span class="absolute -top-3 left-7 rounded-full bg-brand-500 px-3 py-1 text-xs font-semibold text-white">En çok tercih edilen</span>
                        @endif
                        <h3 class="text-lg font-semibold">{{ $name }}</h3>
                        <p @class(['mt-1 text-sm', 'text-slate-400' => $featured, 'text-slate-500' => ! $featured])>{{ $for }}</p>
                        <p class="mt-6 text-2xl font-semibold tracking-tight">{{ $price }}</p>
                        <ul class="mt-6 flex-1 space-y-3 text-sm">
                            @foreach ($features as $f)
                                <li class="flex gap-2.5"><x-icon name="check" @class(['mt-0.5 size-4 shrink-0', 'text-brand-400' => $featured, 'text-brand-600' => ! $featured]) /> {{ $f }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ $href }}" @class(['btn mt-8 w-full', 'btn-primary' => $featured, 'btn-secondary' => ! $featured])>{{ $cta }}</a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="bg-slate-50/60 py-24">
        <div class="mx-auto grid max-w-7xl gap-12 px-6 lg:grid-cols-3 lg:px-8">
            <div>
                <p class="text-sm font-semibold text-brand-600">SSS</p>
                <h2 class="mt-2 text-3xl font-semibold tracking-tight">Sık sorulan sorular</h2>
                <p class="mt-4 text-slate-600">Aradığınızı bulamadınız mı? <a href="#demo" class="link">Bize yazın</a>.</p>
            </div>
            <div class="divide-y divide-slate-200 rounded-2xl bg-white ring-1 ring-slate-200 lg:col-span-2" x-data="{ open: 0 }">
                @foreach ([
                    ['Karbon ayak izi hesaplaması için uzman olmam gerekiyor mu?', 'Hayır. Kategoriler ve emisyon faktörleri hazır gelir; siz yalnızca tüketim miktarlarını girersiniz. Sistem hesaplamayı ve kapsam sınıflandırmasını otomatik yapar.'],
                    ['Raporlar resmî olarak kabul görüyor mu?', 'Raporlar GHG Protocol ve ISO 14064-1 metodolojisine göre hazırlanır, bağımsız doğrulayıcı tarafından incelenir ve QR kod ile herkes tarafından doğrulanabilir.'],
                    ['Kamu kurumları platformu kullanabilir mi?', 'Evet. Bakanlıklar, belediyeler ve üniversiteler için birim bazlı envanter, herkese açık doğrulama ve kamu satın alma süreçlerine uygun paket sunuyoruz.'],
                    ['SKDM / CBAM sürecinde nasıl yardımcı olur?', 'Ürün ve tesis bazlı emisyon verilerinizi düzenli, belgeli ve doğrulanmış şekilde tutmanızı sağlar; bu da AB alıcılarınıza ve beyan süreçlerine veri hazırlığını kolaylaştırır.'],
                    ['Verilerim nerede saklanıyor?', 'Verileriniz şifreli bağlantı üzerinden aktarılır, KVKK\'ya uygun şekilde saklanır ve yalnızca yetkilendirdiğiniz kullanıcılar ile atanan doğrulayıcı tarafından görüntülenebilir.'],
                ] as $i => [$q, $a])
                    <div class="px-6">
                        <button type="button" class="flex w-full items-center justify-between gap-4 py-5 text-left" @click="open = open === {{ $i }} ? null : {{ $i }}">
                            <span class="text-sm font-semibold text-slate-900">{{ $q }}</span>
                            <span class="shrink-0 text-slate-400 transition" :class="open === {{ $i }} && 'rotate-45'"><x-icon name="plus" class="size-5" /></span>
                        </button>
                        <div x-show="open === {{ $i }}" x-collapse @if ($i !== 0) x-cloak @endif>
                            <p class="pb-5 text-sm leading-relaxed text-slate-600">{{ $a }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Demo / Lead form --}}
    <section id="demo" class="scroll-mt-20 py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="grid overflow-hidden rounded-3xl bg-slate-950 lg:grid-cols-2">
                <div class="relative p-10 text-white lg:p-14">
                    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,rgba(16,185,129,0.3),transparent_60%)]"></div>
                    <div class="relative">
                        <h2 class="text-3xl font-semibold tracking-tight">Kurumunuza özel demo planlayalım</h2>
                        <p class="mt-4 text-slate-300">Uzman ekibimiz kurumunuzun yapısını dinlesin, platformu sizin verilerinizle göstersin ve en uygun paketi birlikte belirleyelim.</p>
                        <ul class="mt-8 space-y-4 text-sm text-slate-300">
                            @foreach (['30 dakikalık canlı demo', 'Kurumunuza özel fiyat teklifi', 'Kamu kurumları için mevzuat danışmanlığı', 'Kurulum ve veri aktarım desteği'] as $item)
                                <li class="flex items-center gap-3"><span class="flex size-6 items-center justify-center rounded-full bg-brand-500/20 text-brand-300"><x-icon name="check" class="size-3.5" /></span> {{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="bg-white p-8 lg:p-12">
                    @if (session('lead_submitted'))
                        <div class="flex h-full flex-col items-center justify-center text-center">
                            <span class="flex size-14 items-center justify-center rounded-full bg-brand-50 text-brand-600"><x-icon name="circle-check" class="size-7" /></span>
                            <h3 class="mt-5 text-xl font-semibold">Talebiniz alındı</h3>
                            <p class="mt-2 max-w-sm text-sm text-slate-600">Ekibimiz en geç 1 iş günü içinde sizinle iletişime geçecek.</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('leads.store') }}#demo" class="grid gap-4 sm:grid-cols-2">
                            @csrf
                            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
                            <x-form.input name="name" label="Ad Soyad" required autocomplete="name" />
                            <x-form.input name="email" type="email" label="Kurumsal e-posta" required autocomplete="email" />
                            <x-form.input name="organization" label="Kurum adı" required class="sm:col-span-2" />
                            <x-form.select name="organization_type" label="Kurum tipi" :options="\App\Enums\OrganizationType::options()" placeholder="Seçiniz" required />
                            <x-form.select name="size_segment" label="Ölçek" :options="\App\Enums\OrganizationSize::options()" placeholder="Seçiniz" />
                            <x-form.input name="phone" type="tel" label="Telefon" autocomplete="tel" />
                            <x-form.select name="interest" label="Talebiniz" :options="\App\Models\Lead::INTERESTS" value="demo" />
                            <x-form.textarea name="message" label="Mesajınız" rows="3" class="sm:col-span-2" placeholder="Kurumunuz ve ihtiyaçlarınız hakkında kısaca bilgi verin" />
                            <label class="flex items-start gap-2.5 text-xs text-slate-600 sm:col-span-2">
                                <input type="checkbox" name="consent" value="1" class="checkbox mt-0.5" required>
                                <span>Kişisel verilerimin talebimin yanıtlanması amacıyla KVKK kapsamında işlenmesini kabul ediyorum.</span>
                            </label>
                            @error('consent') <p class="field-error sm:col-span-2">{{ $message }}</p> @enderror
                            <button type="submit" class="btn btn-primary btn-lg sm:col-span-2">Demo Talebi Gönder <x-icon name="send" class="size-4" /></button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-marketing-layout>
