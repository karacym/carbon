<?php

return [

    /*
    | TS EN ISO 14064-1:2018 categories (Annex B) and subcategories.
    | scope: GHG Protocol scope; scope3: default GHG Protocol Scope 3 category.
    */
    'iso_categories' => [
        '1.1' => ['scope' => 1, 'scope3' => null, 'tr' => 'Sabit yanma kaynaklı doğrudan emisyonlar', 'en' => 'Direct emissions from stationary combustion'],
        '1.2' => ['scope' => 1, 'scope3' => null, 'tr' => 'Hareketli yanma kaynaklı doğrudan emisyonlar', 'en' => 'Direct emissions from mobile combustion'],
        '1.3' => ['scope' => 1, 'scope3' => null, 'tr' => 'Endüstriyel proseslerden kaynaklanan doğrudan emisyonlar', 'en' => 'Direct process emissions from industrial processes'],
        '1.4' => ['scope' => 1, 'scope3' => null, 'tr' => 'Antropojenik sistemlerden kaçak emisyonlar', 'en' => 'Direct fugitive emissions from anthropogenic systems'],
        '1.5' => ['scope' => 1, 'scope3' => null, 'tr' => 'Arazi kullanımı, arazi kullanım değişikliği ve ormancılık (AKAKDO)', 'en' => 'Land use, land use change and forestry (LULUCF)'],
        '2.1' => ['scope' => 2, 'scope3' => null, 'tr' => 'Satın alınan elektrikten kaynaklanan dolaylı emisyonlar', 'en' => 'Indirect emissions from imported electricity'],
        '2.2' => ['scope' => 2, 'scope3' => null, 'tr' => 'Satın alınan ısı, buhar ve soğutmadan kaynaklanan dolaylı emisyonlar', 'en' => 'Indirect emissions from imported heat, steam and cooling'],
        '3.1' => ['scope' => 3, 'scope3' => 4, 'tr' => 'Yukarı akış taşımacılık ve dağıtım', 'en' => 'Upstream transport and distribution'],
        '3.2' => ['scope' => 3, 'scope3' => 9, 'tr' => 'Aşağı akış taşımacılık ve dağıtım', 'en' => 'Downstream transport and distribution'],
        '3.3' => ['scope' => 3, 'scope3' => 7, 'tr' => 'Çalışanların işe gidiş-gelişi', 'en' => 'Employee commuting'],
        '3.4' => ['scope' => 3, 'scope3' => null, 'tr' => 'Müşteri ve ziyaretçi ulaşımı', 'en' => 'Client and visitor transport'],
        '3.5' => ['scope' => 3, 'scope3' => 6, 'tr' => 'İş seyahatleri', 'en' => 'Business travel'],
        '4.1' => ['scope' => 3, 'scope3' => 1, 'tr' => 'Satın alınan mallar', 'en' => 'Purchased goods'],
        '4.2' => ['scope' => 3, 'scope3' => 2, 'tr' => 'Sermaye malları', 'en' => 'Capital goods'],
        '4.3' => ['scope' => 3, 'scope3' => 5, 'tr' => 'Katı ve sıvı atıkların bertarafı', 'en' => 'Disposal of solid and liquid waste'],
        '4.4' => ['scope' => 3, 'scope3' => 8, 'tr' => 'Kiralanan varlıkların kullanımı', 'en' => 'Use of leased assets'],
        '4.5' => ['scope' => 3, 'scope3' => 1, 'tr' => 'Hizmet alımları (danışmanlık, temizlik, bakım vb.)', 'en' => 'Purchased services (consulting, cleaning, maintenance, etc.)'],
        '4.6' => ['scope' => 3, 'scope3' => 3, 'tr' => 'Yakıt ve enerji ile ilgili faaliyetler (WTT, iletim kayıpları)', 'en' => 'Fuel- and energy-related activities (WTT, T&D losses)'],
        '5.1' => ['scope' => 3, 'scope3' => 11, 'tr' => 'Satılan ürünlerin kullanımı', 'en' => 'Use of sold products'],
        '5.2' => ['scope' => 3, 'scope3' => 13, 'tr' => 'Kiraya verilen varlıklar', 'en' => 'Downstream leased assets'],
        '5.3' => ['scope' => 3, 'scope3' => 12, 'tr' => 'Satılan ürünlerin ömür sonu işlemleri', 'en' => 'End-of-life of sold products'],
        '5.4' => ['scope' => 3, 'scope3' => 15, 'tr' => 'Yatırımlar', 'en' => 'Investments'],
        '6.1' => ['scope' => 3, 'scope3' => null, 'tr' => 'Diğer kaynaklardan dolaylı emisyonlar', 'en' => 'Indirect emissions from other sources'],
    ],

    'iso_groups' => [
        1 => ['tr' => 'Kategori 1 · Doğrudan emisyonlar ve uzaklaştırmalar', 'en' => 'Category 1 · Direct emissions and removals'],
        2 => ['tr' => 'Kategori 2 · Satın alınan enerjiden dolaylı emisyonlar', 'en' => 'Category 2 · Indirect emissions from imported energy'],
        3 => ['tr' => 'Kategori 3 · Ulaşımdan kaynaklanan dolaylı emisyonlar', 'en' => 'Category 3 · Indirect emissions from transportation'],
        4 => ['tr' => 'Kategori 4 · Kuruluşun kullandığı ürünlerden dolaylı emisyonlar', 'en' => 'Category 4 · Indirect emissions from products used by the organisation'],
        5 => ['tr' => 'Kategori 5 · Kuruluşun ürünlerinin kullanımından dolaylı emisyonlar', 'en' => 'Category 5 · Indirect emissions associated with the use of products'],
        6 => ['tr' => 'Kategori 6 · Diğer kaynaklardan dolaylı emisyonlar', 'en' => 'Category 6 · Indirect emissions from other sources'],
    ],

    /*
    | IPCC AR6 (WG1, Chapter 7 SM) GWP100 values. Blends are mass-weighted
    | from their components.
    */
    'gwp_set' => 'IPCC AR6 (GWP100)',
    'gwp' => [
        'CO2' => 1,
        'CH4_fossil' => 29.8,
        'CH4' => 27.0,
        'N2O' => 273,
        'SF6' => 25200,
        'NF3' => 17400,
    ],

    'refrigerants' => [
        'R-410A' => ['gwp' => 2255.5, 'group' => 'hfc', 'composition' => 'R-32 / R-125 (50/50)'],
        'R-407C' => ['gwp' => 1907.9, 'group' => 'hfc', 'composition' => 'R-32 / R-125 / R-134a (23/25/52)'],
        'R-404A' => ['gwp' => 4728.2, 'group' => 'hfc', 'composition' => 'R-125 / R-143a / R-134a (44/52/4)'],
        'R-507A' => ['gwp' => 4775, 'group' => 'hfc', 'composition' => 'R-125 / R-143a (50/50)'],
        'R-134a' => ['gwp' => 1530, 'group' => 'hfc', 'composition' => 'HFC-134a'],
        'R-32' => ['gwp' => 771, 'group' => 'hfc', 'composition' => 'HFC-32'],
        'R-125' => ['gwp' => 3740, 'group' => 'hfc', 'composition' => 'HFC-125'],
        'R-22' => ['gwp' => 1960, 'group' => 'hfc', 'composition' => 'HCFC-22 (Montreal Protokolü kapsamında)'],
        'R-290' => ['gwp' => 0.02, 'group' => 'other', 'composition' => 'Propan'],
        'R-600a' => ['gwp' => 0.006, 'group' => 'other', 'composition' => 'İzobütan'],
        'R-744' => ['gwp' => 1, 'group' => 'co2', 'composition' => 'CO₂'],
        'SF6' => ['gwp' => 25200, 'group' => 'sf6', 'composition' => 'Kükürt heksaflorür (şalt ekipmanı)'],
    ],

    /*
    | Default uncertainties (±%, 95% CI) following IPCC 2006 Vol.1 Ch.3 guidance.
    */
    'data_sources' => [
        'invoice' => ['tr' => 'Fatura / sayaç', 'en' => 'Invoice / meter', 'uncertainty' => 2],
        'measurement' => ['tr' => 'Doğrudan ölçüm', 'en' => 'Direct measurement', 'uncertainty' => 1.5],
        'records' => ['tr' => 'İşletme kayıtları (ERP, envanter)', 'en' => 'Operational records (ERP, inventory)', 'uncertainty' => 5],
        'supplier' => ['tr' => 'Tedarikçi verisi', 'en' => 'Supplier data', 'uncertainty' => 10],
        'estimate' => ['tr' => 'Hesaplama / mühendislik tahmini', 'en' => 'Calculation / engineering estimate', 'uncertainty' => 20],
        'survey' => ['tr' => 'Anket', 'en' => 'Survey', 'uncertainty' => 30],
        'spend' => ['tr' => 'Harcama bazlı', 'en' => 'Spend-based', 'uncertainty' => 50],
    ],

    'factor_uncertainty_by_tier' => [1 => 5, 2 => 10, 3 => 20],

    'default_materiality_threshold' => 5,

    'certificate_types' => [
        'YEK-G' => 'YEK-G (Yenilenebilir Enerji Kaynak Garanti Belgesi)',
        'I-REC' => 'I-REC (International REC)',
        'PPA' => 'Yenilenebilir enerji alım anlaşması (PPA)',
        'GO' => 'Menşe Garantisi (GO)',
    ],
];
