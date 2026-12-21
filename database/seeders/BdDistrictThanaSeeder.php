<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BdDistrictThanaSeeder extends Seeder
{
    public function run()
    {
        // Data extracted from 514_Upozila_Election_Office.pdf
        $data = [
            // (01) Dhaka Division
            'Dhaka' => [
                'division' => 'Dhaka',
                'is_dhaka' => true,
                'thanas' => ['Kotwali','Mohammadpur','Lalbagh','Sutrapur','Motijheel','Demra','Sabujbagh','Mirpur','Gulshan','Uttara','Pallabi','Cantonment','Dhanmondi','Tejgaon','Ramna','Keraniganj','Dohar','Nawabganj','Savar','Dhamrai'],
            ],
            'Narayanganj' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Bandar','Sonargaon','Araihazar','Rupganj'],
            ],
            'Narsingdi' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Monohardi','Shibpur','Palash','Belabo','Raipura'],
            ],
            'Munshiganj' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Tungibari','Louhajang','Sreenagar','Sirajdikhan','Gazaria'],
            ],
            'Gazipur' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Tongi','Kaliganj','Kaliakair','Kapasia','Sreepur'],
            ],
            'Manikganj' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Singair','Daulatpur','Harirampur','Gheor','Shibaloy','Saturia'],
            ],
            // (02) Faridpur Division/Region
            'Faridpur' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Boalmari','Sadarpur','Char Bhadrasan','Bhanga','Nagarkanda','Madhukhali','Alfadanga','Saltha'],
            ],
            'Rajbari' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Pangsha','Goalondo','Kalukhali','Baliakandi'],
            ],
            'Gopalganj' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Kashiani','Tongipara','Muksudpur','Kotalipara'],
            ],
            'Madaripur' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Kalkini','Rajoir','Shibchar'],
            ],
            'Shariatpur' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Damudya','Naria','Jajira','Bhedarganj','Gosairhat'],
            ],
            'Kishoreganj' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Hossainpur','Karimganj','Pakundia','Nikli','Bajitpur','Kuliarchar','Bhairab','Mithamoin','Itna','Katiadi','Austagram','Tarail'],
            ],
            'Tangail' => [
                'division' => 'Dhaka',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Delduar','Mirzapur','Bhuapur','Ghatail','Basail','Nagarpur','Kalihati','Sakhipur','Gopalpur','Dhanbari','Madhupur'],
            ],
            // (03) Barishal Division
            'Barishal' => [
                'division' => 'Barishal',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Muladi','Gournadi','Agailjhara','Hijla','Ujirpur','Mehendiganj','Babuganj','Bakerganj','Banaripara'],
            ],
            'Barguna' => [
                'division' => 'Barishal',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Amtoli','Betagi','Taltoli','Patharghata','Bamna'],
            ],
            'Bhola' => [
                'division' => 'Barishal',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Daulatkhan','Lalmohan','Manpura','Charfassion','Tajumuddin','Borhanuddin'],
            ],
            'Jhalokati' => [
                'division' => 'Barishal',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Nalchity','Rajapur','Kathalia'],
            ],
            'Patuakhali' => [
                'division' => 'Barishal',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Golachipa','Kalapara','Dashmina','Bauphal','Rangabali','Dumki','Mirzaganj'],
            ],
            'Pirojpur' => [
                'division' => 'Barishal',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Mathbaria','Nazirpur','Nesarabad','Zianagar','Kawkhali','Bhandaria'],
            ],
            // (04) Khulna Division
            'Khulna' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Sonadanga','Daulatpur','Phultala','Dumuria','Terokhada','Dighulia','Rupsha','Batiaghata','Dakop','Koyra'],
            ],
            'Narail' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Kalia','Lohagara'],
            ],
            'Magura' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Sreepur','Salikha','Mohammadpur'],
            ],
            'Satkhira' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Shyamnagar','Assasuni','Tala','Kaliganj','Kolaroa','Debhata'],
            ],
            'Bagerhat' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Kachua','Rampal','Sarankhola','Morrelganj','Mollahat','Chitalmari','Fakirhat','Mongla'],
            ],
            'Jhenaidah' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Kaliganj','Kotchandpur','Harinakunda','Shailkupa','Maheshpur'],
            ],
            'Jessore' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Keshabpur','Jhikargachha','Manirampur','Bagherpara','Chaugachha','Sharsha','Abhaynagar'],
            ],
            'Meherpur' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Gangni','Mujibnagar'],
            ],
            'Chuadanga' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Jibannagar','Damurhuda','Alamdanga'],
            ],
            'Kushtia' => [
                'division' => 'Khulna',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Kumarkhali','Daulatpur','Bheramara','Khoksa','Mirpur'],
            ],
            // (05) Sylhet Division
            'Sylhet' => [
                'division' => 'Sylhet',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Golapganj','Beanibazar','Jokiganj','Companiganj','Jaintapur','Dakshin Surma','Fenchuganj','Bishwanath','Balaganj','Gowainghat','Kanaighat'],
            ],
            'Sunamganj' => [
                'division' => 'Sylhet',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Jamalganj','Jagannathpur','Sulla','Dharampasha','Bishwamvarpur','Dakshin Sunamganj','Chhatak','Doarabazar','Derai','Tahirpur'],
            ],
            'Moulvibazar' => [
                'division' => 'Sylhet',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Rajnagar','Kulaura','Juri','Barlekha','Kamalganj','Sreemangal'],
            ],
            'Habiganj' => [
                'division' => 'Sylhet',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Bahubal','Lakhai','Nabiganj','Chunarughat','Madhabpur','Baniachong','Ajmiriganj'],
            ],
            // (06) Mymensingh Division
            'Mymensingh' => [
                'division' => 'Mymensingh',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Muktagachha','Fulbaria','Bhaluka','Trishal','Gauripur','Nandail','Ishwarganj','Dhobaura','Gafargaon','Phulpur','Haluaghat','Tarakanda'],
            ],
            'Netrokona' => [
                'division' => 'Mymensingh',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Atpara','Barhatta','Mohanganj','Kalmakanda','Durgapur','Madan','Kendua','Purbadhala','Khaliajuri'],
            ],
            'Jamalpur' => [
                'division' => 'Mymensingh',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Islampur','Dewanganj','Sarishabari','Madarganj','Bakshiganj','Melandaha'],
            ],
            'Sherpur' => [
                'division' => 'Mymensingh',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Nakla','Nalitabari','Jhenaigati','Sreebardi'],
            ],
            // (07) Chattogram Division (Comilla Region)
            'Comilla' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar Adarsha','Sadar Dakshin','Brahmanpara','Daudkandi','Burichang','Chauddagram','Laksham','Monoharganj','Meghna','Homna','Titas','Nangalkot','Muradnagar','Barura','Chandina','Debidwar'],
            ],
            'Noakhali' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Begumganj','Companiganj','Subarnachar','Sonaimuri','Chatkhil','Senbagh','Kabirhat','Hatia'],
            ],
            'Feni' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Daganbhuiyan','Fulgazi','Parshuram','Sonagazi','Chhagalnaiya'],
            ],
            'Lakshmipur' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Raipur','Ramgati','Ramganj','Kamalnagar'],
            ],
            'Chandpur' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Matlab Dakshin','Faridganj','Hajiganj','Haimchar','Matlab Uttar','Kachua','Shahrasti'],
            ],
            'Brahmanbaria' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Sarail','Kasba','Bancharampur','Nabinagar','Bijoynagar','Ashuganj','Akhaura','Nasirnagar'],
            ],
            // (08) Chattogram Division (Chittagong Region)
            'Chattogram' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Kotwali','Panchlaish','Chandgaon','Bandar','Pahartali','Double Mooring','Anwara','Patiya','Boalkhali','Satkania','Chandanaish','Banshkhali','Lohagara','Sandwip','Hathazari','Mirsharai','Fatikchhari','Rangunia','Sitakunda','Raozan'],
            ],
            "Cox's Bazar" => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Moheshkhali','Kutubdia','Teknaf','Ramu','Ukhia','Chakaria','Pekua'],
            ],
            'Khagrachhari' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Panchhari','Mahalchhari','Dighinala','Matiranga','Laxmichhari','Manikchhari','Ramgarh'],
            ],
            'Bandarban' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Thanchi','Ruma','Rowangchhari','Alikadam','Lama','Naikhongchhari'],
            ],
            'Rangamati' => [
                'division' => 'Chattogram',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Barkal','Langadu','Baghaichhari','Naniarchar','Kaukhali','Rajasthali','Belaichhari','Juraichhari','Kaptai'],
            ],
            // (09) Rajshahi Division
            'Rajshahi' => [
                'division' => 'Rajshahi',
                'is_dhaka' => false,
                'thanas' => ['Poba','Putia','Charghat','Tanore','Bagmara','Bagha','Mohanpur','Godagari','Durgapur','Boalia','Rajpara'],
            ],
            'Bogura' => [
                'division' => 'Rajshahi',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Shajahanpur','Sariakandi','Shibganj','Gabtali','Dhunot','Sonatala','Dupchanchia','Adamdighi','Nandigram','Sherpur','Kahalu'],
            ],
            'Pabna' => [
                'division' => 'Rajshahi',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Atgharia','Ishwardi','Bera','Santhia','Sujanagar','Chatmohar','Bhangura','Faridpur'],
            ],
            'Natore' => [
                'division' => 'Rajshahi',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Singra','Bagatipara','Baraigram','Gurudaspur','Lalpur','Naldanga'],
            ],
            'Chapainawabganj' => [
                'division' => 'Rajshahi',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Shibganj','Gomastapur','Nachole','Bholahat'],
            ],
            'Naogaon' => [
                'division' => 'Rajshahi',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Raninagar','Atrai','Niamatpur','Porsha','Sapahar','Manda','Dhamoirhat','Badalgachhi','Patnitala','Mohadevpur'],
            ],
            'Joypurhat' => [
                'division' => 'Rajshahi',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Akkelpur','Kalai','Panchbibi','Khetlal'],
            ],
            'Sirajganj' => [
                'division' => 'Rajshahi',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Kamarkhand','Belkuchi','Kazipur','Chauhali','Shahzadpur','Tarash','Ullapara','Raiganj'],
            ],
            // (10) Rangpur Division
            'Rangpur' => [
                'division' => 'Rangpur',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Gangachara','Badarganj','Taraganj','Kaunia','Pirgachha','Mithapukur','Pirganj'],
            ],
            'Nilphamari' => [
                'division' => 'Rangpur',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Dimla','Jaldhaka','Domar','Kishoreganj','Saidpur'],
            ],
            'Thakurgaon' => [
                'division' => 'Rangpur',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Baliadangi','Pirganj','Horipur','Ranisankail'],
            ],
            'Gaibandha' => [
                'division' => 'Rangpur',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Gobindaganj','Phulchhari','Shaghata','Sundarganj','Palashbari','Sadullapur'],
            ],
            'Lalmonirhat' => [
                'division' => 'Rangpur',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Aditmari','Hatibandha','Kaliganj','Patgram'],
            ],
            'Kurigram' => [
                'division' => 'Rangpur',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Rowmari','Rajibpur','Chilmari','Ulipur','Rajarhat','Phulbari','Nageshwari','Bhurungamari'],
            ],
            'Dinajpur' => [
                'division' => 'Rangpur',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Parbatipur','Phulbari','Birampur','Hakimpur','Nawabganj','Ghoraghat','Bochaganj','Birol','Kaharole','Birganj','Khansama','Chirirbandar'],
            ],
            'Panchagarh' => [
                'division' => 'Rangpur',
                'is_dhaka' => false,
                'thanas' => ['Sadar','Atwari','Boda','Debiganj','Tetulia'],
            ],
        ];

        DB::transaction(function () use ($data) {
            $sortOrder = 0;

            foreach ($data as $districtName => $info) {
                $sortOrder++;

                $district = DB::table('bd_districts')->insertGetId([
                    'name' => $districtName,
                    'division' => $info['division'],
                    'is_dhaka' => $info['is_dhaka'],
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $thanaSortOrder = 0;

                foreach ($info['thanas'] as $thanaName) {
                    $thanaSortOrder++;

                    DB::table('bd_thanas')->insert([
                        'district_id' => $district,
                        'name' => $thanaName,
                        'is_active' => true,
                        'sort_order' => $thanaSortOrder,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
