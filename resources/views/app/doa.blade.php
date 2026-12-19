@extends('layouts.app-mobile')

@section('title', 'Doa & Dzikir Harian: DKM HUB')
@section('header_title', 'Doa & Dzikir Harian')

@section('content')
    <div class="px-4 pb-28" x-data="doaApp()">

        <!-- Sticky Search Bar & Category Filter Rail -->
        <div class="sticky top-0 z-20 bg-surface/95 backdrop-blur-md pt-2 pb-2 -mx-4 px-4 border-b border-outline-variant/30 shadow-xs">
            {{-- Search Input --}}
            <div class="relative mb-2">
                <input type="text" x-model="searchQuery" placeholder="Cari doa (misal: sebelum tidur, makan)..."
                    class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-2xl pl-10 pr-9 py-2 text-xs text-on-surface placeholder:text-outline focus:border-primary focus:ring-1 focus:ring-primary shadow-xs transition-all font-sans">
                <span class="material-symbols-outlined absolute left-3 top-2 text-outline text-lg">search</span>
                <button x-show="searchQuery.length > 0" @click="searchQuery = ''" type="button"
                    class="absolute right-2.5 top-1.5 text-outline hover:text-on-surface cursor-pointer min-w-[28px] min-h-[28px] flex items-center justify-center"
                    aria-label="Hapus Pencarian">
                    <span class="material-symbols-outlined text-base">close</span>
                </button>
            </div>

            {{-- MD3 Filter Chips Horizontal Scroll Rail --}}
            <div class="flex flex-nowrap overflow-x-auto gap-2 no-scrollbar scrollbar-none py-0.5 px-4 -mx-4 touch-pan-x"
                 role="tablist"
                 style="-webkit-overflow-scrolling: touch;">
                <button @click="category = 'all'"
                    type="button"
                    :class="category === 'all' ? 'bg-primary text-on-primary font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:bg-surface-container-highest border border-outline-variant/60 font-medium'"
                    class="flex-shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full text-xs font-semibold transition-all active:scale-95 cursor-pointer min-h-[44px]">
                    <span class="material-symbols-outlined text-[18px]">apps</span>
                    <span>Semua Doa</span>
                </button>
                <button @click="category = 'harian'"
                    type="button"
                    :class="category === 'harian' ? 'bg-primary text-on-primary font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:bg-surface-container-highest border border-outline-variant/60 font-medium'"
                    class="flex-shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full text-xs font-semibold transition-all active:scale-95 cursor-pointer min-h-[44px]">
                    <span class="material-symbols-outlined text-[18px]">wb_sunny</span>
                    <span>Doa Harian</span>
                </button>
                <button @click="category = 'dzikir'"
                    type="button"
                    :class="category === 'dzikir' ? 'bg-primary text-on-primary font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:bg-surface-container-highest border border-outline-variant/60 font-medium'"
                    class="flex-shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full text-xs font-semibold transition-all active:scale-95 cursor-pointer min-h-[44px]">
                    <span class="material-symbols-outlined text-[18px]">routine</span>
                    <span>Dzikir Pagi & Petang</span>
                </button>
                <button @click="category = 'sholat'"
                    type="button"
                    :class="category === 'sholat' ? 'bg-primary text-on-primary font-bold shadow-sm' : 'bg-surface-container-high text-on-surface-variant hover:bg-surface-container-highest border border-outline-variant/60 font-medium'"
                    class="flex-shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full text-xs font-semibold transition-all active:scale-95 cursor-pointer min-h-[44px]">
                    <span class="material-symbols-outlined text-[18px]">mosque</span>
                    <span>Doa Setelah Sholat</span>
                </button>
                <div class="w-1 flex-shrink-0" aria-hidden="true"></div>
            </div>
        </div>

        <!-- Doa Card List -->
        <div class="space-y-3 pt-2.5">
            <template x-for="(item, index) in filteredDoa" :key="index">
                <div
                    class="bg-surface-container-lowest rounded-3xl p-4 sm:p-5 shadow-xs border border-outline-variant/40 hover:border-primary/30 transition-all">
                    <div class="flex justify-between items-start gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <span
                                class="w-7 h-7 rounded-lg bg-primary/10 text-primary font-bold text-xs flex items-center justify-center shrink-0 font-sans"
                                x-text="index + 1"></span>
                            <h3 class="font-bold text-on-surface text-sm font-sans" x-text="item.judul"></h3>
                        </div>
                        <button @click="copyDoa(item)"
                            class="min-w-[44px] min-h-[44px] rounded-xl flex items-center justify-center text-outline hover:text-primary hover:bg-surface-container-high transition-colors cursor-pointer active:scale-95"
                            title="Salin Doa" aria-label="Salin Doa">
                            <span class="material-symbols-outlined text-lg">content_copy</span>
                        </button>
                    </div>

                    {{-- Arabic text: unclipped diacritics with generous line height --}}
                    <div class="bg-surface-container-low/70 border border-outline-variant/30 px-4 py-4 rounded-2xl mb-3 text-right">
                        <p class="text-2xl sm:text-3xl font-arabic leading-[2.4] text-on-surface select-text break-words" dir="rtl" x-text="item.arab"></p>
                    </div>

                    <p class="text-xs text-primary font-medium italic mb-2 leading-relaxed font-sans" x-text="item.latin"></p>
                    <p class="text-xs text-on-surface-variant leading-relaxed bg-surface-container-high/60 border-l-3 border-secondary-fixed p-3 rounded-r-xl font-sans"
                        x-text="`Artinya: ${item.arti}`"></p>
                </div>
            </template>

            <div x-show="filteredDoa.length === 0"
                class="text-center py-12 px-4 text-outline bg-surface-container-lowest rounded-3xl border border-dashed border-outline-variant">
                <span class="material-symbols-outlined text-4xl text-outline mb-2">search_off</span>
                <p class="text-xs font-medium font-sans">Doa tidak ditemukan</p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('doaApp', () => ({
                searchQuery: '',
                category: 'all',
                doas: [
                    {
                        cat: 'harian',
                        judul: 'Doa Sebelum Tidur',
                        arab: 'بِاسْمِكَ اللَّهُمَّ أَحْيَا وَأَمُوتُ',
                        latin: 'Bismikallāhumma aḥyā wa amūt.',
                        arti: 'Dengan nama-Mu ya Allah aku hidup dan dengan nama-Mu aku mati.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Bangun Tidur',
                        arab: 'الْحَمْدُ لِلَّهِ الَّذِي أَحْيَانَا بَعْدَ مَا أَمَاتَنَا وَإِلَيْهِ النُّشُورُ',
                        latin: 'Alḥamdu lillāhillażī aḥyānā ba‘da mā amātanā wa ilaihin-nusyūr.',
                        arti: 'Segala puji bagi Allah yang menghidupkan kami kembali setelah mematikan kami, dan kepada-Nya lah tempat kembali.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Sebelum Makan',
                        arab: 'اللَّهُمَّ بَارِكْ لَنَا فِيمَا رَزَقْتَنَا وَقِنَا عَذَابَ النَّارِ',
                        latin: 'Allāhumma bārik lanā fīmā razaqtanā wa qinā ‘ażāban-nār.',
                        arti: 'Ya Allah, berkahilah kami pada rezeki yang telah Engkau karuniakan dan peliharalah kami dari siksa neraka.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Sesudah Makan',
                        arab: 'الْحَمْدُ لِلَّهِ الَّذِي أَطْعَمَنَا وَسَقَانَا وَجَعَلَنَا مِنَ الْمُسْلِمِينَ',
                        latin: 'Alḥamdu lillāhillażī aṭ‘amanā wa saqānā wa ja‘alanā minal-muslimīn.',
                        arti: 'Segala puji bagi Allah yang telah memberi kami makan dan minum serta menjadikan kami termasuk orang-orang muslim.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Masuk Masjid',
                        arab: 'اللَّهُمَّ افْتَحْ لِي أَبْوَابَ رَحْمَتِكَ',
                        latin: 'Allāhummaftaḥ lī abwāba raḥmatik.',
                        arti: 'Ya Allah, bukakanlah untukku pintu-pintu rahmat-Mu.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Keluar Masjid',
                        arab: 'اللَّهُمَّ إِنِّي أَسْأَلُكَ مِنْ فَضْلِكَ',
                        latin: 'Allāhumma innī as\'aluka min faḍlik.',
                        arti: 'Ya Allah, sesungguhnya aku memohon keutamaan dari-Mu.'
                    },
                    {
                        cat: 'dzikir',
                        judul: 'Sayyidul Istighfar (Dzikir Utama)',
                        arab: 'اللَّهُمَّ أَنْتَ رَبِّي لَا إِلَهَ إِلَّا أَنْتَ خَلَقْتَنِي وَأَنَا عَبْدُكَ وَأَنَا عَلَى عَهْدِكَ وَوَعْدِكَ مَا اسْتَطَعْتُ',
                        latin: 'Allāhumma anta rabbī lā ilāha illā anta khalaqtanī wa anā ‘abduka wa anā ‘alā ‘ahdika wa wa‘dika mastata‘tu...',
                        arti: 'Ya Allah, Engkau adalah Tuhanku, tidak ada tuhan yang berhak disembah selain Engkau. Engkau yang menciptakanku dan aku adalah hamba-Mu...'
                    },
                    {
                        cat: 'dzikir',
                        judul: 'Ayat Kursi (Dzikir Pelindung)',
                        arab: 'اللَّهُ لَا إِلَهَ إِلَّا هُوَ الْحَيُّ الْقَيُّومُ لَا تَأْخُذُهُ سِنَةٌ وَلَا نَوْمٌ',
                        latin: 'Allāhu lā ilāha illā huwal-ḥayyul-qayyūm, lā ta\'khużuhū sinatuw wa lā naum...',
                        arti: 'Allah, tidak ada tuhan selain Dia Yang Mahahidup, Yang terus-menerus mengurus (makhluk-Nya). Tidak mengantuk dan tidak tidur...'
                    },
                    {
                        cat: 'sholat',
                        judul: 'Doa Setelah Sholat Fardhu',
                        arab: 'أَسْتَغْفِرُ اللَّهَ (٣x) اللَّهُمَّ أَنْتَ السَّلَامُ وَمِنْكَ السَّلَامُ تَبَارَكْتَ يَا ذَا الْجَلَالِ وَالْإِكْرَامِ',
                        latin: 'Astaghfirullāh (3x). Allāhumma antas-salāmu wa minkas-salāmu tabārakta yā żal-jalāli wal-ikrām.',
                        arti: 'Aku memohon ampun kepada Allah (3x). Ya Allah, Engkau Mahasejahtera dan dari-Mu kesejahteraan. Mahasuci Engkau, wahai Tuhan Pemilik Keagungan dan Kemuliaan.'
                    },

                    // ===== HARIAN TAMBAHAN =====
                    {
                        cat: 'harian',
                        judul: 'Doa Kebaikan Dunia Akhirat (Sapu Jagat)',
                        arab: 'رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الْآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ',
                        latin: 'Rabbanā ātinā fid-dunyā ḥasanataw wa fil-ākhirati ḥasanataw wa qinā \'ażāban-nār.',
                        arti: 'Ya Tuhan kami, berilah kami kebaikan di dunia dan kebaikan di akhirat, dan peliharalah kami dari siksa neraka.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Belajar / Menuntut Ilmu',
                        arab: 'رَبِّ زِدْنِي عِلْمًا وَارْزُقْنِي فَهْمًا',
                        latin: 'Rabbi zidnī \'ilmā warzuqnī fahmā.',
                        arti: 'Ya Tuhanku, tambahkanlah ilmu kepadaku, dan berilah aku karunia untuk dapat memahaminya.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Memohon Ampunan untuk Orang Tua',
                        arab: 'رَبِّ اغْفِرْ لِي وَلِوَالِدَيَّ وَارْحَمْهُمَا كَمَا رَبَّيَانِي صَغِيرًا',
                        latin: 'Rabbighfir lī wa liwālidayya warḥamhumā kamā rabbayānī ṣaghīrā.',
                        arti: 'Ya Tuhanku, ampunilah aku dan kedua orang tuaku, dan sayangilah keduanya sebagaimana mereka menyayangiku di waktu kecil.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Mohon Kemudahan (Doa Nabi Musa)',
                        arab: 'رَبِّ اشْرَحْ لِي صَدْرِي وَيَسِّرْ لِي أَمْرِي وَاحْلُلْ عُقْدَةً مِنْ لِسَانِي يَفْقَهُوا قَوْلِي',
                        latin: 'Rabbisyraḥ lī ṣadrī, wa yassir lī amrī, waḥlul \'uqdatam mil lisānī, yafqahū qaulī.',
                        arti: 'Ya Tuhanku, lapangkanlah dadaku, mudahkanlah urusanku, dan lepaskanlah kekakuan dari lidahku agar mereka mengerti perkataanku.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Memohon Rezeki Halal',
                        arab: 'اللَّهُمَّ إِنِّي أَسْأَلُكَ عِلْمًا نَافِعًا وَرِزْقًا طَيِّبًا وَعَمَلًا مُتَقَبَّلًا',
                        latin: 'Allāhumma innī as\'aluka \'ilman nāfi\'an, wa rizqan ṭayyibā, wa \'amalan mutaqabbalā.',
                        arti: 'Ya Allah, sesungguhnya aku memohon kepada-Mu ilmu yang bermanfaat, rezeki yang halal dan baik, serta amal yang diterima.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Ketika Turun Hujan',
                        arab: 'اللَّهُمَّ صَيِّبًا نَافِعًا',
                        latin: 'Allāhumma ṣayyiban nāfi\'ā.',
                        arti: 'Ya Allah, jadikanlah hujan ini bermanfaat.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Berlindung dari Penyakit',
                        arab: 'اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْبَرَصِ وَالْجُنُونِ وَالْجُذَامِ وَمِنْ سَيِّئِ الْأَسْقَامِ',
                        latin: 'Allāhumma innī a\'ūżu bika minal-baraṣi, wal-junūni, wal-jużāmi, wa min sayyi\'il-asqām.',
                        arti: 'Ya Allah, sesungguhnya aku berlindung kepada-Mu dari penyakit belang, gila, kusta, dan dari segala penyakit yang buruk.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Menjenguk Orang Sakit',
                        arab: 'لَا بَأْسَ طَهُورٌ إِنْ شَاءَ اللَّهُ',
                        latin: 'Lā ba\'sa ṭahūrun in syā\'allāh.',
                        arti: 'Tidak mengapa, semoga sakitmu ini membersihkanmu dari dosa-dosa, insya Allah.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Masuk Pasar',
                        arab: 'لَا إِلَهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ، لَهُ الْمُلْكُ وَلَهُ الْحَمْدُ يُحْيِي وَيُمِيتُ وَهُوَ حَيٌّ لَا يَمُوتُ بِيَدِهِ الْخَيْرُ وَهُوَ عَلَى كُلِّ شَيْءٍ قَدِيرٌ',
                        latin: 'Lā ilāha illallāhu waḥdahū lā syarīka lah, lahul-mulku wa lahul-ḥamdu, yuḥyī wa yumītu wa huwa ḥayyun lā yamūt, biyadihil-khair, wa huwa \'alā kulli syai\'in qadīr.',
                        arti: 'Tiada tuhan selain Allah Yang Maha Esa, tiada sekutu bagi-Nya. Bagi-Nya kerajaan dan bagi-Nya segala pujian. Dia yang menghidupkan dan mematikan, Dia Maha Hidup yang tidak mati. Di tangan-Nya kebaikan, dan Dia Mahakuasa atas segala sesuatu.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Ketika Mendengar Azan',
                        arab: 'اللَّهُمَّ رَبَّ هَذِهِ الدَّعْوَةِ التَّامَّةِ وَالصَّلَاةِ الْقَائِمَةِ آتِ مُحَمَّدًا الْوَسِيلَةَ وَالْفَضِيلَةَ',
                        latin: 'Allāhumma rabba hāżihid-da\'watit-tāmmah, waṣ-ṣalātil-qā\'imah, āti Muḥammadanil-wasīlata wal-faḍīlah.',
                        arti: 'Ya Allah, Tuhan seruan yang sempurna ini dan shalat yang akan didirikan, berilah Muhammad wasilah dan keutamaan.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Bercermin',
                        arab: 'اللَّهُمَّ كَمَا حَسَّنْتَ خَلْقِي فَحَسِّنْ خُلُقِي',
                        latin: 'Allāhumma kamā ḥassanta khalqī fa ḥassin khuluqī.',
                        arti: 'Ya Allah, sebagaimana Engkau telah membaguskan penciptaanku, maka baguskanlah pula akhlakku.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Keluar Rumah',
                        arab: 'بِسْمِ اللَّهِ تَوَكَّلْتُ عَلَى اللَّهِ لَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللَّهِ',
                        latin: 'Bismillāhi tawakkaltu \'alallāh, lā ḥaula wa lā quwwata illā billāh.',
                        arti: 'Dengan nama Allah, aku bertawakal kepada Allah. Tidak ada daya dan kekuatan kecuali dengan (pertolongan) Allah.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Masuk Rumah',
                        arab: 'اللَّهُمَّ إِنِّي أَسْأَلُكَ خَيْرَ الْمَوْلَجِ وَخَيْرَ الْمَخْرَجِ بِسْمِ اللَّهِ وَلَجْنَا وَبِسْمِ اللَّهِ خَرَجْنَا وَعَلَى اللَّهِ رَبِّنَا تَوَكَّلْنَا',
                        latin: 'Allāhumma innī as\'aluka khairal-maulaji wa khairal-makhraji, bismillāhi walajnā wa bismillāhi kharajnā wa \'alallāhi rabbinā tawakkalnā.',
                        arti: 'Ya Allah, sesungguhnya aku memohon kepada-Mu kebaikan waktu masuk dan keluar. Dengan nama Allah kami masuk, dengan nama Allah kami keluar, dan kepada Allah Tuhan kami kami bertawakal.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Masuk Kamar Mandi',
                        arab: 'اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْخُبُثِ وَالْخَبَائِثِ',
                        latin: 'Allāhumma innī a\'ūżu bika minal-khubuṡi wal-khabā\'iṡ.',
                        arti: 'Ya Allah, sesungguhnya aku berlindung kepada-Mu dari godaan setan laki-laki dan setan perempuan.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Keluar Kamar Mandi',
                        arab: 'غُفْرَانَكَ',
                        latin: 'Ghufrānaka.',
                        arti: 'Aku memohon ampunan-Mu (ya Allah).'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Naik Kendaraan',
                        arab: 'سُبْحَانَ الَّذِي سَخَّرَ لَنَا هَذَا وَمَا كُنَّا لَهُ مُقْرِنِينَ وَإِنَّا إِلَى رَبِّنَا لَمُنْقَلِبُونَ',
                        latin: 'Subḥānallażī sakhkhara lanā hāżā wa mā kunnā lahū muqrinīn, wa innā ilā rabbinā lamunqalibūn.',
                        arti: 'Mahasuci Allah yang telah menundukkan kendaraan ini bagi kami, padahal sebelumnya kami tidak mampu menguasainya, dan sesungguhnya kami akan kembali kepada Tuhan kami.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Mohon Husnul Khatimah',
                        arab: 'اللَّهُمَّ اخْتِمْ لَنَا بِالْإِيمَانِ وَاخْتِمْ لَنَا بِالْأَعْمَالِ الصَّالِحَةِ',
                        latin: 'Allāhumma khtim lanā bil-īmāni wa khtim lanā bil-a\'māliṣ-ṣāliḥah.',
                        arti: 'Ya Allah, akhirilah hidup kami dengan keimanan dan akhirilah hidup kami dengan amal-amal shalih.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Ketika Susah / Tertimpa Kesulitan',
                        arab: 'إِنَّا لِلَّهِ وَإِنَّا إِلَيْهِ رَاجِعُونَ، اللَّهُمَّ أْجُرْنِي فِي مُصِيبَتِي وَأَخْلِفْ لِي خَيْرًا مِنْهَا',
                        latin: 'Innā lillāhi wa innā ilaihi rāji\'ūn. Allāhumma\'jurnī fī muṣībatī wa akhlif lī khairam minhā.',
                        arti: 'Sesungguhnya kami adalah milik Allah dan sesungguhnya kami kembali kepada-Nya. Ya Allah, berilah aku pahala atas musibahku ini dan gantikanlah bagiku yang lebih baik darinya.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Mohon Keselamatan',
                        arab: 'اللَّهُمَّ إِنِّي أَسْأَلُكَ الْعَافِيَةَ فِي الدُّنْيَا وَالْآخِرَةِ',
                        latin: 'Allāhumma innī as\'alukal-\'āfiyata fid-dunyā wal-ākhirah.',
                        arti: 'Ya Allah, sesungguhnya aku memohon kepada-Mu keselamatan di dunia dan di akhirat.'
                    },
                    {
                        cat: 'harian',
                        judul: 'Doa Sebelum Berwudhu',
                        arab: 'بِسْمِ اللَّهِ',
                        latin: 'Bismillāh.',
                        arti: 'Dengan nama Allah.'
                    },

                    // ===== DZIKIR TAMBAHAN =====
                    {
                        cat: 'dzikir',
                        judul: 'Tasbih, Tahmid, Takbir, Tahlil',
                        arab: 'سُبْحَانَ اللَّهِ، وَالْحَمْدُ لِلَّهِ، وَلَا إِلَهَ إِلَّا اللَّهُ، وَاللَّهُ أَكْبَرُ',
                        latin: 'Subḥānallāh, walḥamdulillāh, wa lā ilāha illallāh, wallāhu akbar.',
                        arti: 'Maha Suci Allah, segala puji bagi Allah, tiada tuhan selain Allah, dan Allah Maha Besar.'
                    },
                    {
                        cat: 'dzikir',
                        judul: 'Istighfar (Memohon Ampunan)',
                        arab: 'أَسْتَغْفِرُ اللَّهَ الْعَظِيمَ الَّذِي لَا إِلَهَ إِلَّا هُوَ الْحَيُّ الْقَيُّومُ وَأَتُوبُ إِلَيْهِ',
                        latin: 'Astaghfirullāhal-\'aẓīmallażī lā ilāha illā huwal-ḥayyul-qayyūmu wa atūbu ilaih.',
                        arti: 'Aku memohon ampunan Allah Yang Maha Agung, yang tiada tuhan selain Dia, Yang Mahahidup, Yang Berdiri Sendiri, dan aku bertaubat kepada-Nya.'
                    },
                    {
                        cat: 'dzikir',
                        judul: 'Shalawat Nabi (Shalawat Ibrahimiyyah)',
                        arab: 'اللَّهُمَّ صَلِّ عَلَى مُحَمَّدٍ وَعَلَى آلِ مُحَمَّدٍ كَمَا صَلَّيْتَ عَلَى إِبْرَاهِيمَ وَعَلَى آلِ إِبْرَاهِيمَ',
                        latin: 'Allāhumma ṣalli \'alā Muḥammadin wa \'alā āli Muḥammadin kamā ṣallayta \'alā Ibrāhīma wa \'alā āli Ibrāhīm.',
                        arti: 'Ya Allah, limpahkanlah shalawat kepada Muhammad dan keluarga Muhammad, sebagaimana Engkau telah melimpahkan shalawat kepada Ibrahim dan keluarga Ibrahim.'
                    },
                    {
                        cat: 'dzikir',
                        judul: 'Hauqalah (Dzikir Kekuatan)',
                        arab: 'لَا حَوْلَ وَلَا قُوَّةَ إِلَّا بِاللَّهِ الْعَلِيِّ الْعَظِيمِ',
                        latin: 'Lā ḥaula wa lā quwwata illā billāhil-\'aliyyil-\'aẓīm.',
                        arti: 'Tidak ada daya (untuk menjauhkan diri dari maksiat) dan tidak ada kekuatan (untuk melakukan ketaatan) kecuali dengan pertolongan Allah Yang Maha Tinggi lagi Maha Agung.'
                    },
                    {
                        cat: 'dzikir',
                        judul: 'Dzikir Pagi (Al-Fatihah + 3 Qul)',
                        arab: 'بِسْمِ اللَّهِ الرَّحْمَنِ الرَّحِيمِ, قُلْ هُوَ اللَّهُ أَحَدٌ... (Al-Ikhlas, Al-Falaq, An-Nas)',
                        latin: 'Bismillāhir-raḥmānir-raḥīm: Qul huwallāhu aḥad... (dibaca masing-masing 3x pagi & petang).',
                        arti: 'Membaca Al-Ikhlas, Al-Falaq, dan An-Nas sebanyak tiga kali di pagi dan petang sebagai pelindung dari segala keburukan dan gangguan.'
                    },
                    {
                        cat: 'dzikir',
                        judul: 'Doa Perlindungan Pagi Hari',
                        arab: 'اللَّهُمَّ بِكَ أَصْبَحْنَا وَبِكَ أَمْسَيْنَا وَبِكَ نَحْيَا وَبِكَ نَمُوتُ وَإِلَيْكَ النُّشُورُ',
                        latin: 'Allāhumma bika aṣbaḥnā wa bika amsaynā wa bika naḥyā wa bika namūtu wa ilaikan-nusyūr.',
                        arti: 'Ya Allah, dengan (izin)-Mu kami memasuki pagi, dengan (izin)-Mu kami memasuki sore, dengan (izin)-Mu kami hidup, dengan (izin)-Mu kami mati, dan kepada-Mu kami kembali.'
                    },
                    {
                        cat: 'dzikir',
                        judul: 'Dzikir Petang',
                        arab: 'اللَّهُمَّ بِكَ أَمْسَيْنَا وَبِكَ أَصْبَحْنَا وَبِكَ نَحْيَا وَبِكَ نَمُوتُ وَإِلَيْكَ الْمَصِيرُ',
                        latin: 'Allāhumma bika amsaynā wa bika aṣbaḥnā wa bika naḥyā wa bika namūtu wa ilaikal-maṣīr.',
                        arti: 'Ya Allah, dengan (izin)-Mu kami memasuki sore, dengan (izin)-Mu kami memasuki pagi, dengan (izin)-Mu kami hidup, dengan (izin)-Mu kami mati, dan kepada-Mu lah tempat kembali.'
                    },

                    // ===== SHOLAT TAMBAHAN =====
                    {
                        cat: 'sholat',
                        judul: 'Doa Sesudah Wudhu',
                        arab: 'أَشْهَدُ أَنْ لَا إِلَهَ إِلَّا اللَّهُ وَحْدَهُ لَا شَرِيكَ لَهُ وَأَشْهَدُ أَنَّ مُحَمَّدًا عَبْدُهُ وَرَسُولُهُ',
                        latin: 'Asyhadu allā ilāha illallāhu waḥdahū lā syarīka lah, wa asyhadu anna Muḥammadan \'abduhū wa rasūluh.',
                        arti: 'Aku bersaksi bahwa tiada tuhan selain Allah Yang Maha Esa, tiada sekutu bagi-Nya, dan aku bersaksi bahwa Muhammad adalah hamba dan utusan-Nya.'
                    },
                    {
                        cat: 'sholat',
                        judul: 'Doa Iftitah (Pembukaan Shalat)',
                        arab: 'اللَّهُمَّ بَاعِدْ بَيْنِي وَبَيْنَ خَطَايَايَ كَمَا بَاعَدْتَ بَيْنَ الْمَشْرِقِ وَالْمَغْرِبِ',
                        latin: 'Allāhumma bā\'id baynī wa bayna khaṭāyāya kamā bā\'adta baynal-masyriqi wal-maghrib.',
                        arti: 'Ya Allah, jauhkanlah antara aku dan kesalahan-kesalahanku sebagaimana Engkau menjauhkan antara timur dan barat.'
                    },
                    {
                        cat: 'sholat',
                        judul: 'Doa Ruku\'',
                        arab: 'سُبْحَانَ رَبِّيَ الْعَظِيمِ وَبِحَمْدِهِ',
                        latin: 'Subḥāna rabbiyal-\'aẓīmi wa biḥamdih.',
                        arti: 'Maha Suci Tuhanku Yang Maha Agung dan dengan memuji-Nya.'
                    },
                    {
                        cat: 'sholat',
                        judul: 'Doa Sujud',
                        arab: 'سُبْحَانَ رَبِّيَ الْأَعْلَى وَبِحَمْدِهِ',
                        latin: 'Subḥāna rabbiyal-a\'lā wa biḥamdih.',
                        arti: 'Maha Suci Tuhanku Yang Maha Tinggi dan dengan memuji-Nya.'
                    },
                    {
                        cat: 'sholat',
                        judul: 'Doa Duduk di Antara Dua Sujud',
                        arab: 'رَبِّ اغْفِرْ لِي وَارْحَمْنِي وَاجْبُرْنِي وَارْفَعْنِي وَارْزُقْنِي وَاهْدِنِي وَعَافِنِي وَاعْفُ عَنِّي',
                        latin: 'Rabbighfir lī, warḥamnī, wajburnī, warfa\'nī, warzuqnī, wahdinī, wa\'āfinī, wa\'fu \'annī.',
                        arti: 'Ya Tuhanku, ampunilah aku, sayangilah aku, cukupkanlah kekuranganku, angkatlah derajatku, berilah aku rezeki, berilah aku petunjuk, berilah aku kesehatan, dan maafkanlah aku.'
                    },
                    {
                        cat: 'sholat',
                        judul: 'Doa Qunut Subuh',
                        arab: 'اللَّهُمَّ اهْدِنَا فِيمَنْ هَدَيْتَ وَعَافِنَا فِيمَنْ عَافَيْتَ وَتَوَلَّنَا فِيمَنْ تَوَلَّيْتَ',
                        latin: 'Allāhummahdināfīman hadayt, wa \'āfinā fīman \'āfayt, wa tawallanā fīman tawallayt.',
                        arti: 'Ya Allah, tunjukilah kami bersama orang-orang yang telah Engkau beri petunjuk, sehatkanlah kami bersama orang-orang yang telah Engkau sehatkan, dan pimpinlah kami bersama orang-orang yang telah Engkau pimpin.'
                    },
                    {
                        cat: 'sholat',
                        judul: 'Doa Tasyahud Akhir (Tahiyat)',
                        arab: 'التَّحِيَّاتُ لِلَّهِ وَالصَّلَوَاتُ وَالطَّيِّبَاتُ، السَّلَامُ عَلَيْكَ أَيُّهَا النَّبِيُّ وَرَحْمَةُ اللَّهِ وَبَرَكَاتُهُ',
                        latin: 'At-taḥiyyātu lillāhi waṣ-ṣalawātu waṭ-ṭayyibāt, as-salāmu \'alayka ayyuhan-nabiyyu wa raḥmatullāhi wa barakātuh.',
                        arti: 'Segala kehormatan, segala keberkahan, dan segala kebaikan adalah milik Allah. Semoga keselamatan, rahmat Allah, dan keberkahan-Nya terlimpah kepadamu wahai Nabi.'
                    },
                    {
                        cat: 'sholat',
                        judul: 'Doa Setelah Tasyahud (Sebelum Salam)',
                        arab: 'اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنْ عَذَابِ الْقَبْرِ وَمِنْ عَذَابِ النَّارِ وَمِنْ فِتْنَةِ الْمَحْيَا وَالْمَمَاتِ وَمِنْ فِتْنَةِ الْمَسِيحِ الدَّجَّالِ',
                        latin: 'Allāhumma innī a\'ūżu bika min \'ażābil-qabri wa min \'ażābin-nāri wa min fitnatil-maḥyā wal-mamāti wa min fitnatil-masīḥid-dajjāl.',
                        arti: 'Ya Allah, sesungguhnya aku berlindung kepada-Mu dari siksa kubur, siksa neraka, fitnah kehidupan dan kematian, serta fitnah Dajjal.'
                    }
                ],

                get filteredDoa() {
                    return this.doas.filter(item => {
                        const matchCat = this.category === 'all' || item.cat === this.category;
                        const matchSearch = item.judul.toLowerCase().includes(this.searchQuery.toLowerCase()) ||
                            item.arti.toLowerCase().includes(this.searchQuery.toLowerCase()) ||
                            item.latin.toLowerCase().includes(this.searchQuery.toLowerCase());
                        return matchCat && matchSearch;
                    });
                },

                copyDoa(item) {
                    const text = `${item.judul}\n\n${item.arab}\n\n${item.latin}\n\nArtinya: ${item.arti}`;
                    navigator.clipboard.writeText(text);
                    window.showToast('Doa berhasil disalin!', 'content_copy');
                }
            }));
        });
    </script>
@endpush