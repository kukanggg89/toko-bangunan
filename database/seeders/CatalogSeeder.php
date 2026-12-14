<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    private const NO_BRAND = 'Tanpa Merek';

    public function run(): void
    {
        $ownerId = User::where('role', 'owner')->value('id');

        foreach ($this->catalog() as $categoryName => $products) {
            $category = Category::firstOrCreate(['slug' => Str::slug($categoryName)], ['name' => $categoryName]);

            foreach ($products as [$productName, $description, $unitName, $calculator, $variants]) {
                $product = Product::updateOrCreate(['slug' => Str::slug($productName)], [
                    'category_id' => $category->id,
                    'name' => $productName,
                    'description' => $description,
                ]);

                $this->syncVariants($product, Unit::firstOrCreate(['name' => $unitName])->id, $calculator, $variants, $ownerId);
            }
        }
    }

    private function syncVariants(Product $product, int $unitId, ?array $calculator, array $variants, ?int $ownerId): void
    {
        $existing = $product->variants()->get();
        $matchByName = count(array_unique(array_column($variants, 1))) === count($variants);
        $keptIds = [];

        foreach ($variants as $row) {
            [$brandName, $variantName, $price, $stock, $minStock, $colorCode, $colorHex] = $row + [5 => null, 6 => null];
            $brandId = Brand::firstOrCreate(['name' => $brandName])->id;

            $variant = $existing->first(fn (ProductVariant $old): bool => $old->variant_name === $variantName
                && ($matchByName || $old->brand_id === $brandId)) ?? $product->variants()->make();

            $variant->fill([
                'brand_id' => $brandId,
                'unit_id' => $unitId,
                'variant_name' => $variantName,
                'color_code' => $colorCode,
                'color_hex' => $colorHex,
                'price' => $price,
                'min_stock' => $minStock,
                'calculator_basis' => $calculator[0] ?? null,
                'capacity_per_unit' => $calculator[1] ?? null,
                'waste_percent' => $calculator[2] ?? 0,
                'is_active' => true,
            ])->save();

            $keptIds[] = $variant->id;

            if ($variant->wasRecentlyCreated) {
                $variant->stockMovements()->create([
                    'created_by' => $ownerId,
                    'type' => 'stock_in',
                    'quantity' => $stock,
                    'note' => 'Stok awal',
                ]);
            }
        }

        $product->variants()->whereNotIn('id', $keptIds)->update(['is_active' => false]);
    }

    private function paints(string $brand, int $price, int $stock, int $minStock, array $colors): array
    {
        return array_map(fn (array $color): array => [$brand, $color[1], $price, $stock, $minStock, $color[0], $color[2]], $colors);
    }

    private function catalog(): array
    {
        $none = self::NO_BRAND;

        return [
            'Besi' => [
                ['Besi Beton', 'Besi beton batangan panjang 12 meter untuk tulangan kolom, balok, sloof, dan cor dak.', 'batang', ['length', 12, 10], [
                    [$none, '6 mm', 31000, 120, 30],
                    [$none, '8 mm', 46000, 90, 25],
                    [$none, '10 mm', 67000, 60, 20],
                ]],
            ],
            'Semen' => [
                ['Semen', 'Semen 50 kg untuk pasangan bata, plesteran, acian, dan pengecoran. Pilih merek sesuai kebutuhan dan anggaran.', 'sak', ['area', 8, 12], [
                    ['Gresik', '50 kg', 61000, 100, 20],
                    ['Dynamix', '50 kg', 55500, 80, 20],
                    ['Merdeka', '50 kg', 50000, 45, 15],
                ]],
            ],
            'Kayu' => [
                ['Kayu Meranti', 'Kayu meranti panjang 4 meter untuk rangka atap, kusen, dan bekisting cor.', 'batang', ['length', 4, 10], [
                    [$none, '2×4×400 cm', 17000, 150, 30],
                    [$none, '3×5×400 cm', 33000, 80, 20],
                    [$none, '4×6×400 cm', 50000, 40, 10],
                ]],
            ],
            'Galvalum' => [
                ['Hollow Galvalum', 'Hollow galvalum 2×4 cm untuk rangka plafon dan partisi. Ringan dan mudah dipotong dengan panjang 4 meter dan ketebalan 0,70mm.', 'batang', ['length', 4, 5], [
                    [$none, '2×4 cm', 18000, 120, 30],
                ]],
                ['Kanal C', 'Baja ringan profil C untuk kuda-kuda dan rangka atap dengan panjang 6 meter dan ketebalan 0,70mm.', 'batang', ['length', 6, 5], [
                    [$none, '', 97000, 60, 15],
                ]],
                ['Wall Angle', 'Profil siku untuk penahan tepi plafon gypsum di dinding dengan panjang 3 meter dan ketebalan 0,70mm.', 'batang', ['length', 3, 5], [
                    [$none, '', 11000, 200, 40],
                ]],
            ],
            'Pasir' => [
                ['Pasir Lumajang', 'Pasir hitam Lumajang untuk cor beton dan plesteran. Dijual per colt dengan volume 1,2 m³.', 'colt', ['volume', 1.2, 10], [
                    [$none, '', 460000, 8, 2],
                ]],
                ['Pasir Campur', 'Pasir campur untuk pasangan bata dan urugan. Dijual per colt dengan volume 1,2 m³.', 'colt', ['volume', 1.2, 10], [
                    [$none, '', 345000, 10, 2],
                ]],
                ['Koral', 'Batu koral untuk campuran cor beton dan lantai kerja. Dijual per colt dengan volume 1,2 m³.', 'colt', ['volume', 1.2, 10], [
                    [$none, '', 460000, 6, 2],
                ]],
            ],
            'Pintu' => [
                ['Pintu Kamar Mandi', 'Pintu kamar mandi, tersedia model polos bermerk Windsor dan model dengan kaca bulat bermerk Sun Door berbahan PVC.', 'buah', null, [
                    [$none, 'Polos', 250000, 12, 3],
                    [$none, 'Kaca Bulat', 300000, 8, 3],
                ]],
                ['Pintu Kamar', 'Pintu untuk kamar tidur dan ruangan di dalam rumah dengan panjang 2 meter dan lebar 70cm.', 'buah', null, [
                    [$none, '', 250000, 10, 3],
                ]],
            ],
            'Lem' => [
                ['Lem Rajawali', 'Lem perekat untuk pekerjaan pertukangan sehari-hari.', 'buah', null, [
                    ['Rajawali', '', 22000, 40, 10],
                ]],
                ['Lem G', 'Lem cair cepat kering untuk karet, plastik, logam, dan keramik kecil.', 'buah', null, [
                    ['G', '', 8000, 150, 30],
                ]],
                ['Lem Fox', 'Lem putih untuk kayu, triplek, dan kertas.', 'buah', null, [
                    ['Fox', '', 12000, 60, 15],
                ]],
            ],
            'Cat' => [
                ['Cat Tembok 5 kg', 'Cat tembok interior berbahan dasar air, kemasan 5 kg. Tersedia dalam 66 pilihan warna Paragon.', 'kaleng', ['area', 25, 10], $this->paints('Paragon', 135000, 10, 8, [
                    ['P-12', 'Silver White', '#F0F9F7'],
                    ['P-01', 'Vanilla White', '#FCF0E9'],
                    ['PT-MET', 'Putih Metro', '#E4ECF4'],
                    ['349', 'Putih Elite', '#E1E8EA'],
                    ['P-03', 'Diamond White', '#DAEEE7'],
                    ['396', 'Putih Deo', '#D4DCE0'],
                    ['366', 'Unique White', '#D3DBE0'],
                    ['362', 'Marble White', '#D5CFC2'],
                    ['334', 'Silex White', '#C9C7C7'],
                    ['368', 'Silver Grey', '#8F959B'],
                    ['301', 'Cement', '#8B8C8A'],
                    ['364', 'Pastel Grey', '#6A6B71'],
                    ['364A', 'Dark Pastel Grey', '#535658'],
                    ['369', 'Stone Grey', '#363940'],
                    ['329', 'Diva Carrot', '#F88680'],
                    ['307', 'Firework', '#FF764F'],
                    ['374', 'Tile Red', '#783937'],
                    ['397', 'Suede', '#523F3B'],
                    ['P-04', 'Jasmine White', '#FAEDE2'],
                    ['354', 'Paper Moon', '#F2E1CA'],
                    ['311', 'Creamy White', '#F1E6C8'],
                    ['344', 'Apple White', '#EFD4AD'],
                    ['342', 'Orange', '#FDBE98'],
                    ['394', 'Lime Tint', '#ECCEA7'],
                    ['341', 'Blewah', '#E3B39C'],
                    ['347', 'Chiffon', '#F2CA8D'],
                    ['398', 'Durian', '#E7C38D'],
                    ['312', 'Ivory', '#DBC492'],
                    ['353', 'Goby Sand', '#DEA078'],
                    ['350', 'Sugar Cone', '#C6A686'],
                    ['393', 'Cream', '#CCA374'],
                    ['365', 'Orange Lady', '#FFA33B'],
                    ['345', 'Apricot', '#C9724A'],
                    ['313', 'Bright Orange', '#FFAF0D'],
                    ['326', 'Soft Tea', '#C7833C'],
                    ['361', 'Dark Yellow', '#AD8643'],
                    ['339', 'Lime Yellow', '#F4E9AA'],
                    ['310', 'Banana Yellow', '#FEE07B'],
                    ['361X', 'Golden Yellow', '#FFE368'],
                    ['303', 'Golden Eye', '#FCD52F'],
                    ['318', 'Lemonade', '#E8D72C'],
                    ['360', 'Spring Green', '#B0C019'],
                    ['308', 'Leaf Green', '#C9ECB5'],
                    ['317', 'Dream Land', '#C7EEAB'],
                    ['324', 'Hard Green', '#84C460'],
                    ['343', 'Misty Green', '#A7D5A5'],
                    ['304', 'Green Peace', '#3BB62F'],
                    ['382', 'Tropicana', '#5D954C'],
                    ['373', 'Mint', '#E0F6EB'],
                    ['346', 'Soft Blue', '#D5ECDD'],
                    ['333', 'Green Ice', '#BCF7EC'],
                    ['335', 'Light Sky Blue', '#9EE2E9'],
                    ['376', 'Dark Green', '#235D56'],
                    ['336', 'Merlin Blue', '#98CEF3'],
                    ['309', 'Sweet Blue', '#98CAE8'],
                    ['332', 'Ocean Blue', '#78C7F2'],
                    ['377', 'Deep Blue', '#099CEB'],
                    ['358', 'AR Blue', '#0050BC'],
                    ['327', 'Beauty Copalaba', '#D4D2F5'],
                    ['325', 'Lavender Violet', '#845FBD'],
                    ['302', 'Barbie Doll', '#D990A8'],
                    ['330', 'Luna Red', '#B85A76'],
                    ['348', 'Rose Pink', '#FDD0DB'],
                    ['337', 'Light Rose Pink', '#ECD3D6'],
                    ['357', 'Hibiscus', '#D43F4F'],
                    ['359', 'Beauty Fuschia', '#D1324B'],
                ])],
                ['Cat Kayu 1 kg', 'Cat kayu dan besi untuk pintu, kusen, dan pagar, kemasan 1 kg. Tersedia 72 warna Avian dan 88 warna Emco.', 'kaleng', ['area', 5, 10], [
                    ...$this->paints('Avian', 85000, 10, 5, [
                        ['110', 'Natural White', '#EBEBEB'],
                        ['100', 'M White', '#E2E4E9'],
                        ['SW', 'Super White', '#DDDBDE'],
                        ['731', 'Twilight Blue', '#ADAFB4'],
                        ['924', 'Dover Grey', '#ADABA9'],
                        ['9724', 'Industrial Grey', '#8D8E8F'],
                        ['9720', 'Silver Grey', '#828B8F'],
                        ['911', 'Dove Grey', '#808287'],
                        ['915', 'Dark Grey', '#4C4E54'],
                        ['9711', 'Grey Green', '#2E3D32'],
                        ['305', 'Leather', '#392D2D'],
                        ['9725', 'Mid Grey', '#262A2D'],
                        ['306', 'Saddle Brown', '#281B1B'],
                        ['SB', 'Super Black', '#1A1B1C'],
                        ['9723', 'Black', '#181619'],
                        ['160', 'Carrot', '#EC401A'],
                        ['179', 'Pumpkin Orange', '#D44D26'],
                        ['190', 'Flame Orange', '#D2251B'],
                        ['178', 'Chile Red', '#BC1A16'],
                        ['310', 'Mocha', '#942727'],
                        ['335', 'Red Cherrywood', '#923C20'],
                        ['329', 'Golden Brown', '#8F3121'],
                        ['303', 'Suede', '#523934'],
                        ['334', 'Light Mahogany', '#6B1E17'],
                        ['301', 'Candy Brown', '#592E24'],
                        ['330', 'Copra Brown', '#572416'],
                        ['309', 'Cinnamon', '#4D1B16'],
                        ['331', 'Mahogany Brown', '#4B1514'],
                        ['370', 'Broken White', '#EFE6D2'],
                        ['461', 'Pearl White', '#EFDDAB'],
                        ['9721', 'Cream', '#E5BA6F'],
                        ['465', 'Medium Yellow', '#FA8C23'],
                        ['466', 'Golden Yellow', '#EAA224'],
                        ['191', 'Sunrise', '#D65023'],
                        ['199', 'Sunkist', '#D15C1A'],
                        ['328', 'Golden Honey', '#A76735'],
                        ['333', 'Caramel Apple', '#864620'],
                        ['462', 'Lunar Cream', '#ECCF5C'],
                        ['470', 'Banana', '#F8D133'],
                        ['480', 'Lemonade', '#F1C026'],
                        ['660', 'Aloe Vera', '#9ABF15'],
                        ['662', 'Lime Green', '#9ABF04'],
                        ['656', 'Cassandra', '#A4B48D'],
                        ['630', 'Kiwi', '#9EC94B'],
                        ['650', 'Evergreen', '#549E17'],
                        ['671', 'Bud Green', '#4FAE02'],
                        ['670', 'Spring Green', '#339D33'],
                        ['652', 'Pandan Green', '#088E4B'],
                        ['657', 'Laurel', '#1F6338'],
                        ['645', 'Light Green', '#115F4B'],
                        ['737', 'Creation', '#869EA5'],
                        ['631', 'Mint', '#55C5BA'],
                        ['642', 'Cobalt Green', '#1CA98C'],
                        ['9716', 'Green', '#267968'],
                        ['651', 'Salem Green', '#04716E'],
                        ['648', 'Dark Green', '#1B3431'],
                        ['755', 'Bright Blue', '#3CB8F5'],
                        ['9722', 'Light Blue', '#3AA7D4'],
                        ['753', 'Lake Blue', '#0CAFFF'],
                        ['732', 'Diamond Blue', '#28A6DF'],
                        ['752', 'Sea Blue', '#0062C6'],
                        ['750', 'Deep Ocean', '#003FAB'],
                        ['9715', 'Blue', '#195A8F'],
                        ['733', 'Ocean Blue', '#0048A5'],
                        ['739', 'Crystal Blue', '#244378'],
                        ['754', 'Blue Royal', '#013192'],
                        ['197', 'Orchid Violet', '#8981CD'],
                        ['189', 'Grape', '#7B2F71'],
                        ['193', 'Light Pink', '#E590B6'],
                        ['198', 'Candy Pink', '#D54189'],
                        ['192', 'Vermillion', '#991217'],
                        ['194', 'Maroon', '#391015'],
                    ]),
                    ...$this->paints('Emco', 85000, 10, 5, [
                        ['32', 'Lumba-lumba', '#98A8A7'],
                        ['34', 'Aluminium', '#9C978F'],
                        ['45', 'Batu Bulan', '#8E968D'],
                        ['73', 'Abu-abu Granit', '#92958D'],
                        ['80', 'Abu-abu Baja', '#616062'],
                        ['87', 'Coklat Kopi', '#292324'],
                        ['64', 'Hijau Hutan', '#0E1D15'],
                        ['71', 'Hijau Beringin', '#121818'],
                        ['68', 'Jingga Labu', '#FF420F'],
                        ['116', 'Jingga Pepaya', '#F71201'],
                        ['132', 'Merah Cabai', '#CB0000'],
                        ['133', 'Coklat Maple', '#B23515'],
                        ['84', 'Coklat Mahoni', '#761612'],
                        ['131', 'Coklat Hazelnut', '#760E0B'],
                        ['111', 'Bata', '#6A1E17'],
                        ['83', 'Coklat Kopra', '#541C15'],
                        ['42', 'Coklat Gaharu', '#35201E'],
                        ['33', 'Coklat Kakao', '#351E17'],
                        ['39', 'Putih Mutiara', '#F9E1C3'],
                        ['48', 'Kuning Keju', '#EECC8B'],
                        ['51', 'Kuning Kenanga', '#F3C974'],
                        ['113', 'Gading', '#C4AE9B'],
                        ['69', 'Pasir Pantai', '#D7BE86'],
                        ['59', 'Kuning Nenas', '#FFC941'],
                        ['52', 'Blewah', '#FFBD41'],
                        ['65', 'Padi', '#F9B63F'],
                        ['58', 'Abu-abu Marmer', '#A79783'],
                        ['53', 'Kunang-kunang', '#FFC729'],
                        ['79', 'Rotan', '#A49478'],
                        ['61', 'Jingga Senja', '#FF8A15'],
                        ['117', 'Kuning Lemon', '#FFBE01'],
                        ['119', 'Kuning Kenari', '#FFB201'],
                        ['140', 'Kuning Emas', '#FFAD01'],
                        ['118', 'Kuning Telur', '#FFB300'],
                        ['67', 'Welirang', '#FFAC00'],
                        ['110', 'Gurun Pasir', '#937965'],
                        ['91', 'Coklat Madu', '#CA742C'],
                        ['40', 'Sawo Matang', '#B96A3B'],
                        ['55', 'Sagu', '#977F5A'],
                        ['62', 'Coklat Pala', '#6D492A'],
                        ['44', 'Sepia', '#564134'],
                        ['76', 'Kayu Manis', '#583021'],
                        ['108', 'Tembikar', '#584220'],
                        ['37', 'Coklat Batik', '#49321F'],
                        ['36', 'Jeruk Nipis', '#FFFBC4'],
                        ['90', 'Hijau Limau', '#F6E583'],
                        ['63', 'Hijau Kaktus', '#63710B'],
                        ['136', 'Hijau Kiwi', '#7A7100'],
                        ['89', 'Rumput Laut', '#2E2A19'],
                        ['66', 'Hijau Apel', '#285700'],
                        ['120', 'Biru Kutub', '#CEEED5'],
                        ['46', 'Teh Hijau', '#A3E396'],
                        ['35', 'Hijau Tunas', '#005B00'],
                        ['135', 'Hijau Jamrud', '#004806'],
                        ['105', 'Hijau Aurora', '#72F0D0'],
                        ['49', 'Hijau Giok', '#005E36'],
                        ['70', 'Hijau Semanggi', '#0F381F'],
                        ['57', 'Hijau Daun', '#0C2114'],
                        ['107', 'Biru Porselen', '#7ACCD6'],
                        ['93', 'Hijau Kristal', '#3EFBE7'],
                        ['104', 'Hijau Ombak', '#3FCCC0'],
                        ['121', 'Hijau Manik', '#01EEE4'],
                        ['109', 'Biru Awan', '#00B6E2'],
                        ['81', 'Hijau Pelita', '#00D3C2'],
                        ['56', 'Hijau Koral', '#007661'],
                        ['38', 'Hijau Merak', '#004D49'],
                        ['96', 'Biru Intan', '#60D1FF'],
                        ['106', 'Biru Kabut', '#8896A2'],
                        ['88', 'Biru Danau', '#00A8FC'],
                        ['27', 'Biru Bidadari', '#007CDB'],
                        ['99', 'Biru Langit', '#0090D6'],
                        ['102', 'Biru Laut', '#005FCD'],
                        ['28', 'Biru Semeru', '#012E6F'],
                        ['139', 'Ungu Lavender', '#8575CE'],
                        ['128', 'Biru Safir', '#012594'],
                        ['75', 'Biru Samudra', '#081343'],
                        ['82', 'Biru Palung', '#0D0E2F'],
                        ['77', 'Ungu Anggrek', '#9B88AE'],
                        ['86', 'Sakura Pink', '#F2A5D4'],
                        ['127', 'Flamingo', '#E440AF'],
                        ['141', 'Ungu Pansy', '#591036'],
                        ['54', 'Arumanis', '#E9D4D6'],
                        ['78', 'Merah Rubi', '#A1010A'],
                        ['85', 'Merah Ceri', '#8B0105'],
                        ['92', 'Merah Delima', '#6B040B'],
                        ['29', 'Merah Anggur', '#560A10'],
                        ['41', 'Merah Apel', '#55080F'],
                        ['31', 'Coklat Kurma', '#3A1316'],
                    ]),
                ]],
                ['Pernis 1 kg', 'Pernis untuk melapis dan mengilapkan kayu, kemasan 1 kg. Ada versi bening dan 10 warna kayu BOYO.', 'kaleng', ['area', 6, 10], $this->paints('BOYO', 105000, 10, 5, [
                    ['VE', 'Vernis/Transparan', '#F4C166'],
                    ['612', 'Kamper', '#F67F55'],
                    ['615', 'Bengkirai', '#DA5E37'],
                    ['606', 'Anggur', '#E3374D'],
                    ['607', 'Manggis', '#B64221'],
                    ['609', 'Cherry', '#DF5525'],
                    ['603', 'Kurma', '#4F2920'],
                    ['610', 'Walnut', '#7D392C'],
                    ['611', 'Akasia', '#724E3E'],
                    ['601', 'Sawo', '#A06343'],
                    ['600', 'Jati', '#FB7637'],
                ])],
            ],
            'Tiner' => [
                ['Tiner A Special', 'Pengencer cat duco dan NC, hasilnya halus dan cepat kering.', 'botol', null, [
                    ['Srikaya Emas', '1 liter', 40000, 25, 6],
                ]],
                ['Tiner B', 'Pengencer cat sintetis untuk kayu dan besi, juga untuk mencuci kuas.', 'botol', null, [
                    ['Srikaya Emas', '1 liter', 30000, 30, 8],
                    ['Srikaya Emas', '350 ml', 18500, 45, 10],
                ]],
            ],
            'Kuas' => [
                ['Kuas Cat', 'Kuas cat untuk tembok, kayu, dan besi. Tersedia ukuran 2, 3, dan 4 inci.', 'buah', null, [
                    ['Eterna', '2 inci', 9500, 50, 10],
                    ['Eterna', '3 inci', 13000, 40, 10],
                    ['Eterna', '4 inci', 21000, 6, 10],
                ]],
            ],
        ];
    }
}
