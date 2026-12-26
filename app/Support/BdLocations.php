<?php

namespace FleetCart\Support;

use Illuminate\Support\Facades\DB;

/**
 * Every district of Bangladesh with its upazilas and city police thanas, for the checkout address form.
 *
 * 503 upazilas: the 495 of 2021 plus the eight approved in May and July 2026.
 * `Sadar` is stored as "<District> Sadar".
 */
class BdLocations
{
    /** division => district => upazilas */
    private const UPAZILAS = [
        'Dhaka' => [
            'Dhaka' => 'Dhamrai|Dohar|Keraniganj|Nawabganj|Savar',
            'Faridpur' => 'Sadar|Alfadanga|Bhanga|Boalmari|Char Bhadrasan|Madhukhali|Nagarkanda|Sadarpur|Saltha',
            'Gazipur' => 'Sadar|Kaliakair|Kaliganj|Kapasia|Sreepur',
            'Gopalganj' => 'Sadar|Kashiani|Kotalipara|Muksudpur|Tungipara',
            'Kishoreganj' => 'Sadar|Austagram|Bajitpur|Bhairab|Hossainpur|Itna|Karimganj|Katiadi|Kuliarchar|Mithamoin|Nikli|Pakundia|Tarail',
            'Madaripur' => 'Sadar|Dasar|Kalkini|Rajoir|Shibchar',
            'Manikganj' => 'Sadar|Daulatpur|Ghior|Harirampur|Saturia|Shibalaya|Singair',
            'Munshiganj' => 'Sadar|Gazaria|Louhajang|Sirajdikhan|Sreenagar|Tongibari',
            'Narayanganj' => 'Sadar|Araihazar|Bandar|Rupganj|Sonargaon',
            'Narsingdi' => 'Sadar|Belabo|Monohardi|Palash|Raipura|Shibpur',
            'Rajbari' => 'Sadar|Baliakandi|Goalanda|Kalukhali|Pangsha',
            'Shariatpur' => 'Sadar|Bhedarganj|Damudya|Gosairhat|Naria|Zajira',
            'Tangail' => 'Sadar|Basail|Bhuapur|Delduar|Dhanbari|Ghatail|Gopalpur|Kalihati|Madhupur|Mirzapur|Nagarpur|Sakhipur',
        ],
        'Chattogram' => [
            'Bandarban' => 'Sadar|Alikadam|Lama|Naikhongchhari|Rowangchhari|Ruma|Thanchi',
            'Brahmanbaria' => 'Sadar|Akhaura|Ashuganj|Bancharampur|Bijoynagar|Kasba|Nabinagar|Nasirnagar|Sarail',
            'Chandpur' => 'Sadar|Faridganj|Haimchar|Hajiganj|Kachua|Matlab Dakshin|Matlab Uttar|Shahrasti',
            'Chattogram' => 'Anwara|Banshkhali|Boalkhali|Chandanaish|Fatikchhari|Fatikchhari Uttar|Hathazari|Karnaphuli|Lohagara|Mirsharai|Patiya|Rangunia|Raozan|Sandwip|Satkania|Sitakunda',
            "Cox's Bazar" => 'Sadar|Chakaria|Eidgaon|Kutubdia|Maheshkhali|Matamuhuri|Pekua|Ramu|Teknaf|Ukhia',
            'Cumilla' => 'Adarsha Sadar|Bangra|Barura|Brahmanpara|Burichang|Chandina|Chauddagram|Daudkandi|Debidwar|Homna|Laksam|Lalmai|Meghna|Monohargonj|Muradnagar|Nangalkot|Sadar Dakshin|Titas',
            'Feni' => 'Sadar|Chhagalnaiya|Daganbhuiyan|Fulgazi|Parshuram|Sonagazi',
            'Khagrachhari' => 'Sadar|Dighinala|Guimara|Lakshmichhari|Mahalchhari|Manikchhari|Matiranga|Panchhari|Ramgarh',
            'Lakshmipur' => 'Sadar|Chandraganj|Kamalnagar|Raipur|Ramganj|Ramgati',
            'Noakhali' => 'Sadar|Begumganj|Chatkhil|Companiganj|Hatiya|Kabirhat|Senbagh|Sonaimuri|Subarnachar',
            'Rangamati' => 'Sadar|Baghaichhari|Barkal|Belaichhari|Juraichhari|Kaptai|Kawkhali|Langadu|Naniarchar|Rajasthali',
        ],
        'Rajshahi' => [
            'Bogura' => 'Sadar|Adamdighi|Dhunat|Dhupchanchia|Gabtali|Kahaloo|Mokamtola|Nandigram|Sariakandi|Shajahanpur|Sherpur|Shibganj|Sonatala',
            'Chapainawabganj' => 'Sadar|Bholahat|Gomastapur|Nachole|Shibganj',
            'Joypurhat' => 'Sadar|Akkelpur|Kalai|Khetlal|Panchbibi',
            'Naogaon' => 'Sadar|Atrai|Badalgachhi|Dhamoirhat|Manda|Mohadevpur|Niamatpur|Patnitala|Porsha|Raninagar|Sapahar',
            'Natore' => 'Sadar|Bagatipara|Baraigram|Gurudaspur|Lalpur|Naldanga|Singra',
            'Pabna' => 'Sadar|Atgharia|Bera|Bhangura|Chatmohar|Faridpur|Ishwardi|Santhia|Sujanagar',
            'Rajshahi' => 'Bagha|Bagmara|Charghat|Durgapur|Godagari|Mohanpur|Paba|Puthia|Tanore',
            'Sirajganj' => 'Sadar|Belkuchi|Chauhali|Kamarkhanda|Kazipur|Raiganj|Shahjadpur|Tarash|Ullapara',
        ],
        'Khulna' => [
            'Bagerhat' => 'Sadar|Chitalmari|Fakirhat|Kachua|Mollahat|Mongla|Morrelganj|Rampal|Sarankhola',
            'Chuadanga' => 'Sadar|Alamdanga|Damurhuda|Jibannagar',
            'Jashore' => 'Sadar|Abhaynagar|Bagherpara|Chaugachha|Jhikargachha|Keshabpur|Manirampur|Sharsha',
            'Jhenaidah' => 'Sadar|Harinakunda|Kaliganj|Kotchandpur|Maheshpur|Shailkupa',
            'Khulna' => 'Batiaghata|Dacope|Dighalia|Dumuria|Koyra|Paikgachha|Phultala|Rupsha|Terokhada',
            'Kushtia' => 'Sadar|Bheramara|Daulatpur|Khoksa|Kumarkhali|Mirpur',
            'Magura' => 'Sadar|Mohammadpur|Shalikha|Sreepur',
            'Meherpur' => 'Sadar|Gangni|Mujibnagar',
            'Narail' => 'Sadar|Kalia|Lohagara',
            'Satkhira' => 'Sadar|Assasuni|Debhata|Kalaroa|Kaliganj|Shyamnagar|Tala',
        ],
        'Barishal' => [
            'Barguna' => 'Sadar|Amtali|Bamna|Betagi|Patharghata|Taltali',
            'Barishal' => 'Sadar|Agailjhara|Babuganj|Bakerganj|Banaripara|Gournadi|Hizla|Mehendiganj|Muladi|Wazirpur',
            'Bhola' => 'Sadar|Borhanuddin|Char Fasson|Daulatkhan|Lalmohan|Manpura|Tazumuddin',
            'Jhalokati' => 'Sadar|Kathalia|Nalchity|Rajapur',
            'Patuakhali' => 'Sadar|Bauphal|Dashmina|Dumki|Galachipa|Kalapara|Mirzaganj|Rangabali',
            'Pirojpur' => 'Sadar|Bhandaria|Indurkani (Zianagar)|Kawkhali|Mathbaria|Nazirpur|Nesarabad (Swarupkathi)',
        ],
        'Sylhet' => [
            'Habiganj' => 'Sadar|Ajmiriganj|Bahubal|Baniachong|Chunarughat|Lakhai|Madhabpur|Nabiganj|Shayestaganj',
            'Moulvibazar' => 'Sadar|Barlekha|Juri|Kamalganj|Kulaura|Rajnagar|Sreemangal',
            'Sunamganj' => 'Sadar|Bishwamvarpur|Chhatak|Derai|Dharampasha|Dowarabazar|Jagannathpur|Jamalganj|Madhyanagar|Shalla|Shantiganj|Tahirpur',
            'Sylhet' => 'Sadar|Balaganj|Beanibazar|Bishwanath|Companiganj|Dakshin Surma|Fenchuganj|Golapganj|Gowainghat|Jaintapur|Kanaighat|Osmani Nagar|Zakiganj',
        ],
        'Rangpur' => [
            'Dinajpur' => 'Sadar|Birampur|Birganj|Birol|Bochaganj|Chirirbandar|Ghoraghat|Hakimpur|Kaharole|Khansama|Nawabganj|Parbatipur|Phulbari',
            'Gaibandha' => 'Sadar|Gobindaganj|Palashbari|Phulchhari|Sadullapur|Saghata|Sundarganj',
            'Kurigram' => 'Sadar|Bhurungamari|Char Rajibpur|Chilmari|Nageshwari|Phulbari|Rajarhat|Raomari|Ulipur',
            'Lalmonirhat' => 'Sadar|Aditmari|Hatibandha|Kaliganj|Patgram',
            'Nilphamari' => 'Sadar|Dimla|Domar|Jaldhaka|Kishoreganj|Saidpur',
            'Panchagarh' => 'Sadar|Atwari|Boda|Debiganj|Tetulia',
            'Rangpur' => 'Sadar|Badarganj|Gangachara|Kaunia|Mithapukur|Pirgachha|Pirganj|Taraganj',
            'Thakurgaon' => 'Sadar|Baliadangi|Bhulli|Haripur|Pirganj|Ranisankail|Ruhia',
        ],
        'Mymensingh' => [
            'Jamalpur' => 'Sadar|Bakshiganj|Dewanganj|Islampur|Madarganj|Melandaha|Sarishabari',
            'Mymensingh' => 'Sadar|Bhaluka|Dakshin Gafargaon|Dhobaura|Fulbaria|Gafargaon|Gauripur|Haluaghat|Ishwarganj|Muktagachha|Nandail|Phulpur|Tarakanda|Trishal',
            'Netrokona' => 'Sadar|Atpara|Barhatta|Durgapur|Kalmakanda|Kendua|Khaliajuri|Madan|Mohanganj|Purbadhala',
            'Sherpur' => 'Sadar|Jhenaigati|Nakla|Nalitabari|Sreebardi',
        ],
    ];

    /** Metropolitan police thanas (and a few busy suburban ones) that are not upazilas themselves. */
    private const THANAS = [
        'Dhaka' => 'Adabor|Airport|Ashulia|Badda|Banani|Bangshal|Bhashantek|Cantonment|Chawkbazar|Dakshinkhan|Darus Salam|Demra|Dhanmondi|Gendaria|Gulshan|Hatirjheel|Hazaribagh|Jatrabari|Kadamtali|Kafrul|Kalabagan|Kamrangirchar|Khilgaon|Khilkhet|Kotwali|Lalbagh|Mirpur|Mohammadpur|Motijheel|Mugda|New Market|Pallabi|Paltan|Ramna|Rampura|Rupnagar|Sabujbagh|Shah Ali|Shahbagh|Shahjahanpur|Sher-e-Bangla Nagar|Shyampur|Sutrapur|Tejgaon|Tejgaon Industrial Area|Turag|Uttara East|Uttara West|Uttarkhan|Vatara|Wari',
        'Narayanganj' => 'Fatullah|Siddhirganj',
        'Gazipur' => 'Basan|Gacha|Kashimpur|Konabari|Pubail|Tongi East|Tongi West',
        'Chattogram' => 'Akbarshah|Bakalia|Bandar|Bayazid Bostami|Chandgaon|Chawkbazar|Double Mooring|EPZ|Halishahar|Khulshi|Kotwali|Pahartali|Panchlaish|Patenga|Sadarghat',
        'Khulna' => 'Sadar|Aranghata|Daulatpur|Harintana|Khalishpur|Khan Jahan Ali|Labanchara|Sonadanga',
        'Rajshahi' => 'Airport|Belpukur|Boalia|Chandrima|Damkura|Karnahar|Kashiadanga|Katakhali|Motihar|Rajpara|Shah Makhdum',
        'Sylhet' => 'Airport|Jalalabad|Kotwali|Moglabazar|Shah Poran',
        'Barishal' => 'Airport|Bandar|Kawnia|Kotwali',
        'Rangpur' => 'Haragach|Hazirhat|Kotwali|Mahiganj|Parshuram|Tajhat',
    ];


    /** @return array<string, array{division: string, upazilas: string[], thanas: string[]}> Dhaka first, then A-Z. */
    public static function all(): array
    {
        $districts = [];

        foreach (self::UPAZILAS as $division => $items) {
            foreach ($items as $district => $upazilas) {
                $districts[$district] = [
                    'division' => $division,
                    'upazilas' => self::names($district, $upazilas),
                    'thanas' => self::names($district, self::THANAS[$district] ?? ''),
                ];
            }
        }

        ksort($districts);

        return ['Dhaka' => $districts['Dhaka']] + $districts;
    }


    /**
     * Adds what is missing and refreshes the order. Safe to repeat: rows are matched by name, never deleted,
     * and a district or thana that was switched off stays off.
     */
    public static function sync(): void
    {
        DB::transaction(function () {
            $position = 0;

            foreach (self::all() as $name => $district) {
                $districtId = self::upsert('bd_districts', ['name' => $name], [
                    'division' => $district['division'],
                    'is_dhaka' => $name === 'Dhaka',
                    'sort_order' => ++$position,
                ]);

                foreach (self::options($name, $district) as $index => $thana) {
                    self::upsert('bd_thanas', ['district_id' => $districtId, 'name' => $thana], ['sort_order' => $index + 1]);
                }
            }
        });
    }


    /** The dropdown list of one district: its Sadar first, the rest A-Z. */
    public static function options(string $name, array $district): array
    {
        $options = array_merge($district['upazilas'], $district['thanas']);

        usort($options, fn ($a, $b) => [$a !== "{$name} Sadar", $a] <=> [$b !== "{$name} Sadar", $b]);

        return $options;
    }


    private static function names(string $district, string $list): array
    {
        return array_map(fn ($name) => $name === 'Sadar' ? "{$district} Sadar" : $name, $list === '' ? [] : explode('|', $list));
    }


    private static function upsert(string $table, array $key, array $values): int
    {
        $id = DB::table($table)->where($key)->value('id');

        if ($id) {
            DB::table($table)->where('id', $id)->update($values + ['updated_at' => now()]);

            return $id;
        }

        return DB::table($table)->insertGetId($key + $values + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }
}
