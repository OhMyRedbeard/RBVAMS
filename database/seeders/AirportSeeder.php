<?php

namespace Database\Seeders;

use App\Models\Airport;
use Illuminate\Database\Seeder;

class AirportSeeder extends Seeder
{
    /**
     * Seed a starter set of major airports. Administrators can add more.
     */
    public function run(): void
    {
        $airports = [
            // United States
            ['KATL', 'ATL', 'Hartsfield–Jackson Atlanta International Airport', 'Atlanta', 'United States'],
            ['KAUS', 'AUS', 'Austin-Bergstrom International Airport', 'Austin', 'United States'],
            ['KBNA', 'BNA', 'Nashville International Airport', 'Nashville', 'United States'],
            ['KBOS', 'BOS', 'Boston Logan International Airport', 'Boston', 'United States'],
            ['KCLT', 'CLT', 'Charlotte Douglas International Airport', 'Charlotte', 'United States'],
            ['KCMH', 'CMH', 'John Glenn Columbus International Airport', 'Columbus', 'United States'],
            ['KDCA', 'DCA', 'Ronald Reagan Washington National Airport', 'Arlington', 'United States'],
            ['KDEN', 'DEN', 'Denver International Airport', 'Denver', 'United States'],
            ['KDFW', 'DFW', 'Dallas/Fort Worth International Airport', 'Dallas–Fort Worth', 'United States'],
            ['KDTW', 'DTW', 'Detroit Metropolitan Wayne County Airport', 'Detroit', 'United States'],
            ['KEWR', 'EWR', 'Newark Liberty International Airport', 'Newark', 'United States'],
            ['KIAD', 'IAD', 'Washington Dulles International Airport', 'Dulles', 'United States'],
            ['KIAH', 'IAH', 'George Bush Intercontinental Airport', 'Houston', 'United States'],
            ['KIND', 'IND', 'Indianapolis International Airport', 'Indianapolis', 'United States'],
            ['KJFK', 'JFK', 'John F. Kennedy International Airport', 'New York', 'United States'],
            ['KLAS', 'LAS', 'Harry Reid International Airport', 'Las Vegas', 'United States'],
            ['KLAX', 'LAX', 'Los Angeles International Airport', 'Los Angeles', 'United States'],
            ['KMCI', 'MCI', 'Kansas City International Airport', 'Kansas City', 'United States'],
            ['KMCO', 'MCO', 'Orlando International Airport', 'Orlando', 'United States'],
            ['KMIA', 'MIA', 'Miami International Airport', 'Miami', 'United States'],
            ['KMSP', 'MSP', 'Minneapolis–Saint Paul International Airport', 'Minneapolis–Saint Paul', 'United States'],
            ['KORD', 'ORD', "O'Hare International Airport", 'Chicago', 'United States'],
            ['KPDX', 'PDX', 'Portland International Airport', 'Portland', 'United States'],
            ['KPHL', 'PHL', 'Philadelphia International Airport', 'Philadelphia', 'United States'],
            ['KPHX', 'PHX', 'Phoenix Sky Harbor International Airport', 'Phoenix', 'United States'],
            ['KRDU', 'RDU', 'Raleigh–Durham International Airport', 'Raleigh', 'United States'],
            ['KSAN', 'SAN', 'San Diego International Airport', 'San Diego', 'United States'],
            ['KSEA', 'SEA', 'Seattle–Tacoma International Airport', 'Seattle', 'United States'],
            ['KSFO', 'SFO', 'San Francisco International Airport', 'San Francisco', 'United States'],
            ['KSLC', 'SLC', 'Salt Lake City International Airport', 'Salt Lake City', 'United States'],
            ['KSTL', 'STL', 'St. Louis Lambert International Airport', 'St. Louis', 'United States'],
            ['KTPA', 'TPA', 'Tampa International Airport', 'Tampa', 'United States'],
            ['PANC', 'ANC', 'Ted Stevens Anchorage International Airport', 'Anchorage', 'United States'],
            ['PHNL', 'HNL', 'Daniel K. Inouye International Airport', 'Honolulu', 'United States'],
            ['TJSJ', 'SJU', 'Luis Muñoz Marín International Airport', 'San Juan', 'Puerto Rico'],

            // Canada, Mexico, Caribbean and Central America
            ['CYYZ', 'YYZ', 'Toronto Pearson International Airport', 'Toronto', 'Canada'],
            ['CYVR', 'YVR', 'Vancouver International Airport', 'Vancouver', 'Canada'],
            ['CYUL', 'YUL', 'Montréal–Trudeau International Airport', 'Montréal', 'Canada'],
            ['CYYC', 'YYC', 'Calgary International Airport', 'Calgary', 'Canada'],
            ['CYOW', 'YOW', 'Ottawa Macdonald–Cartier International Airport', 'Ottawa', 'Canada'],
            ['MMMX', 'MEX', 'Mexico City International Airport', 'Mexico City', 'Mexico'],
            ['MMUN', 'CUN', 'Cancún International Airport', 'Cancún', 'Mexico'],
            ['MUHA', 'HAV', 'José Martí International Airport', 'Havana', 'Cuba'],
            ['MPTO', 'PTY', 'Tocumen International Airport', 'Panama City', 'Panama'],

            // South America
            ['SBGR', 'GRU', 'São Paulo/Guarulhos International Airport', 'São Paulo', 'Brazil'],
            ['SBGL', 'GIG', 'Rio de Janeiro/Galeão International Airport', 'Rio de Janeiro', 'Brazil'],
            ['SAEZ', 'EZE', 'Ministro Pistarini International Airport', 'Buenos Aires', 'Argentina'],
            ['SCEL', 'SCL', 'Arturo Merino Benítez International Airport', 'Santiago', 'Chile'],
            ['SKBO', 'BOG', 'El Dorado International Airport', 'Bogotá', 'Colombia'],
            ['SPJC', 'LIM', 'Jorge Chávez International Airport', 'Lima', 'Peru'],

            // Europe
            ['EGLL', 'LHR', 'Heathrow Airport', 'London', 'United Kingdom'],
            ['EGKK', 'LGW', 'Gatwick Airport', 'London', 'United Kingdom'],
            ['LFPG', 'CDG', 'Charles de Gaulle Airport', 'Paris', 'France'],
            ['LFPO', 'ORY', 'Paris Orly Airport', 'Paris', 'France'],
            ['EDDF', 'FRA', 'Frankfurt Airport', 'Frankfurt', 'Germany'],
            ['EDDM', 'MUC', 'Munich Airport', 'Munich', 'Germany'],
            ['EDDB', 'BER', 'Berlin Brandenburg Airport', 'Berlin', 'Germany'],
            ['EHAM', 'AMS', 'Amsterdam Airport Schiphol', 'Amsterdam', 'Netherlands'],
            ['LEMD', 'MAD', 'Adolfo Suárez Madrid–Barajas Airport', 'Madrid', 'Spain'],
            ['LEBL', 'BCN', 'Josep Tarradellas Barcelona–El Prat Airport', 'Barcelona', 'Spain'],
            ['LIRF', 'FCO', 'Leonardo da Vinci–Fiumicino Airport', 'Rome', 'Italy'],
            ['LIMC', 'MXP', 'Milan Malpensa Airport', 'Milan', 'Italy'],
            ['LSZH', 'ZRH', 'Zurich Airport', 'Zurich', 'Switzerland'],
            ['LOWW', 'VIE', 'Vienna International Airport', 'Vienna', 'Austria'],
            ['EBBR', 'BRU', 'Brussels Airport', 'Brussels', 'Belgium'],
            ['EKCH', 'CPH', 'Copenhagen Airport', 'Copenhagen', 'Denmark'],
            ['ESSA', 'ARN', 'Stockholm Arlanda Airport', 'Stockholm', 'Sweden'],
            ['ENGM', 'OSL', 'Oslo Airport, Gardermoen', 'Oslo', 'Norway'],
            ['EFHK', 'HEL', 'Helsinki Airport', 'Helsinki', 'Finland'],
            ['EIDW', 'DUB', 'Dublin Airport', 'Dublin', 'Ireland'],
            ['LPPT', 'LIS', 'Humberto Delgado Airport', 'Lisbon', 'Portugal'],
            ['LGAV', 'ATH', 'Athens International Airport', 'Athens', 'Greece'],
            ['LTFM', 'IST', 'Istanbul Airport', 'Istanbul', 'Türkiye'],
            ['EPWA', 'WAW', 'Warsaw Chopin Airport', 'Warsaw', 'Poland'],
            ['LKPR', 'PRG', 'Václav Havel Airport Prague', 'Prague', 'Czech Republic'],

            // Middle East
            ['OMDB', 'DXB', 'Dubai International Airport', 'Dubai', 'United Arab Emirates'],
            ['OMAA', 'AUH', 'Zayed International Airport', 'Abu Dhabi', 'United Arab Emirates'],
            ['OTHH', 'DOH', 'Hamad International Airport', 'Doha', 'Qatar'],
            ['OEJN', 'JED', 'King Abdulaziz International Airport', 'Jeddah', 'Saudi Arabia'],
            ['LLBG', 'TLV', 'Ben Gurion Airport', 'Tel Aviv', 'Israel'],

            // Asia
            ['RJTT', 'HND', 'Tokyo Haneda Airport', 'Tokyo', 'Japan'],
            ['RJAA', 'NRT', 'Narita International Airport', 'Tokyo', 'Japan'],
            ['RJBB', 'KIX', 'Kansai International Airport', 'Osaka', 'Japan'],
            ['RKSI', 'ICN', 'Incheon International Airport', 'Seoul', 'South Korea'],
            ['ZBAA', 'PEK', 'Beijing Capital International Airport', 'Beijing', 'China'],
            ['ZBAD', 'PKX', 'Beijing Daxing International Airport', 'Beijing', 'China'],
            ['ZSPD', 'PVG', 'Shanghai Pudong International Airport', 'Shanghai', 'China'],
            ['ZGGG', 'CAN', 'Guangzhou Baiyun International Airport', 'Guangzhou', 'China'],
            ['VHHH', 'HKG', 'Hong Kong International Airport', 'Hong Kong', 'Hong Kong'],
            ['RCTP', 'TPE', 'Taiwan Taoyuan International Airport', 'Taipei', 'Taiwan'],
            ['WSSS', 'SIN', 'Singapore Changi Airport', 'Singapore', 'Singapore'],
            ['VTBS', 'BKK', 'Suvarnabhumi Airport', 'Bangkok', 'Thailand'],
            ['WMKK', 'KUL', 'Kuala Lumpur International Airport', 'Kuala Lumpur', 'Malaysia'],
            ['WIII', 'CGK', 'Soekarno–Hatta International Airport', 'Jakarta', 'Indonesia'],
            ['RPLL', 'MNL', 'Ninoy Aquino International Airport', 'Manila', 'Philippines'],
            ['VIDP', 'DEL', 'Indira Gandhi International Airport', 'Delhi', 'India'],
            ['VABB', 'BOM', 'Chhatrapati Shivaji Maharaj International Airport', 'Mumbai', 'India'],

            // Oceania
            ['YSSY', 'SYD', 'Sydney Kingsford Smith Airport', 'Sydney', 'Australia'],
            ['YMML', 'MEL', 'Melbourne Airport', 'Melbourne', 'Australia'],
            ['YBBN', 'BNE', 'Brisbane Airport', 'Brisbane', 'Australia'],
            ['YPPH', 'PER', 'Perth Airport', 'Perth', 'Australia'],
            ['NZAA', 'AKL', 'Auckland Airport', 'Auckland', 'New Zealand'],

            // Africa
            ['FAOR', 'JNB', 'O. R. Tambo International Airport', 'Johannesburg', 'South Africa'],
            ['FACT', 'CPT', 'Cape Town International Airport', 'Cape Town', 'South Africa'],
            ['HECA', 'CAI', 'Cairo International Airport', 'Cairo', 'Egypt'],
            ['GMMN', 'CMN', 'Mohammed V International Airport', 'Casablanca', 'Morocco'],
            ['DNMM', 'LOS', 'Murtala Muhammed International Airport', 'Lagos', 'Nigeria'],
            ['HKJK', 'NBO', 'Jomo Kenyatta International Airport', 'Nairobi', 'Kenya'],
            ['HAAB', 'ADD', 'Addis Ababa Bole International Airport', 'Addis Ababa', 'Ethiopia'],
        ];

        foreach ($airports as [$icao, $iata, $name, $city, $country]) {
            Airport::query()->updateOrCreate(
                ['icao' => $icao],
                ['iata' => $iata, 'name' => $name, 'city' => $city, 'country' => $country],
            );
        }
    }
}
