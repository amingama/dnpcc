<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\NoticeCategory;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Support\Str;

class NoticeBoardSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Categories
        $categories = [
            [
                'code' => 'anunsiu_ofisial',
                'name' => 'ANÚNSIU OFISIÁL',
                'icon' => 'bi-megaphone-fill',
                'color' => '#0e2238', // Deep Navy
                'description' => 'Anúnsiu ofisiál husi lideransa no gabinete institusionál.',
            ],
            [
                'code' => 'komunikadu',
                'name' => 'KOMUNIKADU',
                'icon' => 'bi-newspaper',
                'color' => '#0d6efd', // Blue
                'description' => 'Komunikadu importante ba públiku no funsionáriu.',
            ],
            [
                'code' => 'avizu',
                'name' => 'AVIZU',
                'icon' => 'bi-exclamation-triangle-fill',
                'color' => '#fd7e14', // Orange
                'description' => 'Avizu no alerta ba funsionáriu no servisu.',
            ],
            [
                'code' => 'reuniaun',
                'name' => 'REUNIAUN',
                'icon' => 'bi-calendar2-week-fill',
                'color' => '#6610f2', // Indigo
                'description' => 'Konvokasaun no ajenda reuniaun koordinasaun.',
            ],
            [
                'code' => 'atividade',
                'name' => 'ATIVIDADE',
                'icon' => 'bi-flag-fill',
                'color' => '#198754', // Green
                'description' => 'Programa no atividade prevensaun konflitu iha teritóriu.',
            ],
            [
                'code' => 'formasaun',
                'name' => 'FORMASAUN',
                'icon' => 'bi-mortarboard-fill',
                'color' => '#0dcaf0', // Cyan
                'description' => 'Oportunidade kapasitasaun no formasaun tékniku.',
            ],
            [
                'code' => 'feriadu',
                'name' => 'FERIADU',
                'icon' => 'bi-sun-fill',
                'color' => '#ffc107', // Amber
                'description' => 'Kalendáriu feriadu nasionál no toleránsia pontu.',
            ],
            [
                'code' => 'informasaun_jeral',
                'name' => 'INFORMASAUN JERÁL',
                'icon' => 'bi-info-circle-fill',
                'color' => '#6c757d', // Gray
                'description' => 'Informasaun seluk ne\'ebé relevante ba servisu jerál.',
            ],
        ];

        foreach ($categories as $cat) {
            NoticeCategory::updateOrCreate(['code' => $cat['code']], $cat);
        }

        // 2. Seed Initial Notices
        $superadmin = User::where('username', 'superadmin')->first() ?: User::first();
        if (!$superadmin) return;

        $anunsiuCat = NoticeCategory::where('code', 'anunsiu_ofisial')->first();
        $reuniaunCat = NoticeCategory::where('code', 'reuniaun')->first();
        $avizuCat = NoticeCategory::where('code', 'avizu')->first();
        $atividadeCat = NoticeCategory::where('code', 'atividade')->first();
        $feriaduCat = NoticeCategory::where('code', 'feriadu')->first();

        $sampleNotices = [
            [
                'category_id' => $anunsiuCat->id,
                'title' => 'Despasu Ministérial: Implementasaun Sistema SIKK Versaun 1.0 iha Teritóriu Nasionál',
                'summary' => 'Ministério do Interior liu husi DNPCC fó sai despasu ofisiál kona-ba utilizasaun obrigatória sistema dijitál SIKK ba rejistu kazu konflitu komunitária.',
                'content' => "<p>Hodi kumpre orientasaun husi S.E. Ministru do Interior, Diresaun Nasionál Prevensaun Konflitus Komunitária (DNPCC) informa ba Diretór Nasionál, Xefe Departamentu, Xefe Sesaun no Ofisiál sira iha Munisípiu 14 katak hahú husi loron 20 Novembru 2026, rejistu kazu konflitu, mediasaun no akordu hotu-hotu tenke submete liu husi plataforma dijitál <strong>SIKK (Sistema Informasaun Konflitus Komunitária)</strong>.</p><p>Ofisiál hotu tenke asegura dadus introdús ho loloos, presizu no la bele liu prazu oras 24 depois de akontesimentu.</p>",
                'priority' => 'kritiku',
                'status' => 'publikadu',
                'author_name' => $superadmin->name,
                'author_position' => $superadmin->position ?: 'Diretór Jerál DNPCC',
                'author_department' => $superadmin->department ?: 'Gabinete Diretór Jerál',
                'published_at' => now()->subHours(2),
                'valid_from' => now()->toDateString(),
                'valid_until' => now()->addMonths(6)->toDateString(),
                'approved_by' => $superadmin->id,
                'approved_at' => now()->subHours(2),
                'views_count' => 45,
            ],
            [
                'category_id' => $reuniaunCat->id,
                'title' => 'Konvokasaun Reuniaun Koordinasaun Trimestrál ho Rede Prevensaun Munisipál',
                'summary' => 'Reuniaun jerál avaliasaun situasaun seguransa komunitária no monitorizasaun akordu iha kada postu administrativu.',
                'content' => "<p>Diresaun Nasionál konvoka estrutura tomak DNPCC, inklui PNTL Komunitária no parseiru rede prevensaun konflitus atu partisipa iha Reuniaun Koordinasaun Trimestrál ne'ebé sei realiza iha:</p><ul><li><strong>Loron/Data:</strong> Sesta, 27 Novembru 2026</li><li><strong>Oras:</strong> 09:00 OTL - 16:30 OTL</li><li><strong>Fatin:</strong> Salaun Konferénsia DNPCC - Ministério do Interior, Caicoli Díli</li></ul><p>Ajenda prinsipál inklui diskusaun relatóriu mediasaun, mapeamentu konflitus foun no planu aksaun 2027.</p>",
                'priority' => 'urjente',
                'status' => 'publikadu',
                'author_name' => 'Diretór Nasionál Prevensaun Konflitu',
                'author_position' => 'Diretór Nasionál',
                'author_department' => 'DNPCC Nasionál',
                'published_at' => now()->subDay(),
                'valid_from' => now()->subDay()->toDateString(),
                'valid_until' => now()->addDays(8)->toDateString(),
                'approved_by' => $superadmin->id,
                'approved_at' => now()->subDay(),
                'views_count' => 68,
            ],
            [
                'category_id' => $avizuCat->id,
                'title' => 'Avizu Seguransa: Kuidadu ho Informasaun Falsu (Hoax) iha Mídia Sosiál',
                'summary' => 'Alerta ba ofisiál sira atu halo verifikasaun rigorozu ba informasaun tensaun komunitária molok foti desizaun mediasaun.',
                'content' => "<p>Relasiona ho númeru informasaun provokativu ne'ebé espalla iha mídia sosiál kona-ba disputa rai no lia-anin grupu arte marsiais, DNPCC husu ba Ofisiál Peskizadór Kampu hotu atu nafatin halo verifikasaun faktu direta ho autoridade lokál (Xefe Suku no Aldeia) no labele partilha dadus kazu konfidensiál ba públiku.</p>",
                'priority' => 'importante',
                'status' => 'publikadu',
                'author_name' => 'Xefe Dept. Operasaun & Kampu',
                'author_position' => 'Xefe Departamentu',
                'author_department' => 'Departamentu Operasaun & Prevensaun',
                'published_at' => now()->subDays(2),
                'valid_from' => now()->subDays(2)->toDateString(),
                'valid_until' => now()->addMonth()->toDateString(),
                'approved_by' => $superadmin->id,
                'approved_at' => now()->subDays(2),
                'views_count' => 32,
            ],
            [
                'category_id' => $feriaduCat->id,
                'title' => 'Informasaun Loron Feriadu Nasionál no Eskalaun Planton Seguransa',
                'summary' => 'Lista loron deskansu ofisiál no eskala pikete kontaktu emerjénsia durante períodu feriadu.',
                'content' => "<p>Hodi hasai sirkulár Governu nian, funsionáriu tomak hetan loron deskansu ofisiál. Maski nune'e, ekipa pikete monitorizasaun emerjénsia konflitu sei nafatin ativu 24/7 iha nivel munisípiu hotu.</p>",
                'priority' => 'normal',
                'status' => 'publikadu',
                'author_name' => 'Xefe Dept. Administrasaun',
                'author_position' => 'Xefe Departamentu',
                'author_department' => 'Departamentu Administrasaun',
                'published_at' => now()->subDays(3),
                'valid_from' => now()->subDays(3)->toDateString(),
                'valid_until' => now()->addDays(15)->toDateString(),
                'approved_by' => $superadmin->id,
                'approved_at' => now()->subDays(3),
                'views_count' => 19,
            ],
        ];

        foreach ($sampleNotices as $nData) {
            $slug = Str::slug($nData['title']) . '-' . Str::random(5);
            $nData['slug'] = $slug;
            $nData['user_id'] = $superadmin->id;

            Notice::firstOrCreate(
                ['title' => $nData['title']],
                $nData
            );
        }
    }
}
