<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterStatus;
use App\Models\MasterConflictType;
use App\Models\MasterConflictLevel;
use App\Models\MasterConflictSource;
use App\Models\MasterConflictCause;
use App\Models\MasterConflictConsequence;
use App\Models\MasterCrimeType;
use App\Models\MasterOccupation;
use App\Models\MasterVulnerability;
use App\Models\MasterReferral;
use App\Models\MasterMediationEntity;

class MasterCategorySeeder extends Seeder
{
    public function run(): void
    {
        // 1. Status Master
        $statuses = [
            ['name' => 'Ativu', 'badge_class' => 'badge-danger', 'marker_color' => '#dc3545', 'description' => 'Konflitu ativu ne’ebé presiza atensaun'],
            ['name' => 'Iha Mediasaun', 'badge_class' => 'badge-warning', 'marker_color' => '#ffc107', 'description' => 'Konflitu iha hela prosesu mediasaun'],
            ['name' => 'Rezolvidu', 'badge_class' => 'badge-success', 'marker_color' => '#28a745', 'description' => 'Konflitu hetan ona akordu ka solusaun'],
            ['name' => 'Pending', 'badge_class' => 'badge-info', 'marker_color' => '#17a2b8', 'description' => 'Konflitu hein hela dokumentu ka partisipasaun'],
            ['name' => 'Arkivadu', 'badge_class' => 'badge-secondary', 'marker_color' => '#6c757d', 'description' => 'Kazu arkiva ona tanba razaun legál ka liu prazu'],
        ];
        foreach ($statuses as $s) {
            MasterStatus::updateOrCreate(['name' => $s['name']], $s);
        }

        // 2. Tipu Konflitu
        $conflictTypes = [
            'Kestaun Familia',
            'Kestaun Rai Rekursu Naturál',
            'Kestaun Negósiu ka Relasaun Traballu',
            'Relasaun Interpesoál',
            'Entre Aldeia',
            'Entre Suco',
            'Juventude',
            'Politika',
            'Kultura',
            'Relijiaun',
            'Seluk',
        ];
        foreach ($conflictTypes as $t) {
            MasterConflictType::firstOrCreate(['name' => $t]);
        }

        // 3. Nivel Konflitu
        $levels = [
            ['name' => "Ki'ik", 'badge_class' => 'badge-info'],
            ['name' => 'Naton', 'badge_class' => 'badge-primary'],
            ['name' => "Bo'ot", 'badge_class' => 'badge-warning'],
            ['name' => 'Grave', 'badge_class' => 'badge-danger'],
        ];
        foreach ($levels as $l) {
            MasterConflictLevel::firstOrCreate(['name' => $l['name']], $l);
        }

        // 4. Fonte Informasaun
        $sources = [
            'Pedidu hosi Disputante',
            'Membru Governu',
            'DNPKK Nasionál',
            'Lideransa Komunitáriu',
            'Autoridade/Administradór Munisipál',
            'Mídia',
            'Organizasaun sosiedade sivil',
            'Vitima',
            'PNTL',
            'F-FDTL',
            'Seluk',
        ];
        foreach ($sources as $src) {
            MasterConflictSource::firstOrCreate(['name' => $src]);
        }

        // 5. Abut Konflitu
        $causes = [
            'Violénsia Hasoru Feto',
            'Violénsia Hasoru Labaik',
            'Adultériu',
            'Fahe Malu',
            'Eransa ka Patrimóniu Família',
            'Asesu ba Patrimóniu Família',
            'La Responsabiliza ba Família/Labarik',
            'Lisan Família',
            'Konflitu Rai',
            'Asesu Dalan',
            'Disputa Fronteira Komunitária',
            'Kestaun Finanseiru',
            'Seluk',
        ];
        foreach ($causes as $c) {
            MasterConflictCause::firstOrCreate(['name' => $c]);
        }

        // 6. Konsekuensia Konflitu
        $consequences = [
            'Eransa ka Patrimóniu Família',
            'Violénsia Hasoru Feto',
            'Estragus ba Propriedade',
            'Trauma Psicolójiku',
            'Kanek Fíziku',
            'Deslokasaun Ema',
            'Hamate Malu',
            'Perturbasaun Pás Komunitária',
            'Seluk',
        ];
        foreach ($consequences as $cq) {
            MasterConflictConsequence::firstOrCreate(['name' => $cq]);
        }

        // 7. Tipu Krime Publiku
        $publicCrimes = [
            'Violénsia Doméstika',
            'Violénsia Seksuál',
            'Agresaun Fízika Sériu',
            'Oho Malu',
            'Infantisídiu',
            'Prostituisaun Labarik',
            'Pornografia Labarik',
            'Armas Brancas',
            'Korupsaun',
            'Na’ok Sasán Folin Bo’ot',
            'Seluk',
        ];
        foreach ($publicCrimes as $pc) {
            MasterCrimeType::firstOrCreate(['category' => 'Publiku', 'name' => $pc]);
        }

        // Tipu Krime Semi-Publiku
        $semiPublicCrimes = [
            'Devasa',
            'Ezibisionizmu seksuál',
            'Denúnsia Kalunioza',
            'Agresaun Fízika Kama’an',
            'Ameasa',
            'Violasaun Segredu ka Korespondénsia',
            'Violasaun Domisílu',
            'Na’ok Sasán Folin Ki’ik',
            'Impedimentu ka Perturbasaun ba Korteju, Serimónia ka Kultu',
            'Profanasaun ba Objetu ka Fatin ba Kultu ka Venerasaun',
            'Seluk',
        ];
        foreach ($semiPublicCrimes as $spc) {
            MasterCrimeType::firstOrCreate(['category' => 'Semi Publiku', 'name' => $spc]);
        }

        // 8. Okupasaun
        $occupations = [
            'Serbisu Uma Laran',
            'To’os Na’in',
            'Empregu Formál (Privadu)',
            'Empregu Naun Formál',
            'Funsionarius Publiku',
            'PNTL',
            'F-FDTL',
            'Estudante',
            'Desempregadu',
            'Seluk',
        ];
        foreach ($occupations as $occ) {
            MasterOccupation::firstOrCreate(['name' => $occ]);
        }

        // 9. Vulnerabilidade
        $vulnerabilities = [
            'La iha',
            'Idozu',
            'Labarik',
            'Feto',
            'Ema ho Defisiénsia',
            'Ekonomia Vulnerável',
            'Analfabetu',
            'La hatene Tetum',
            'Seluk',
        ];
        foreach ($vulnerabilities as $v) {
            MasterVulnerability::firstOrCreate(['name' => $v]);
        }

        // 10. Tipu Referal
        $referrals = [
            'La Referal',
            'Rede Violénsia Bazeia ba Jéneru',
            'Rede Protesaun Labarik',
            'Asisténsia Sosial MSSI',
            'Defensoria públika',
            'Komisaun Direitus Umanus',
            'Seluk',
        ];
        foreach ($referrals as $ref) {
            MasterReferral::firstOrCreate(['name' => $ref]);
        }

        // 11. Entidade Halo Mediasaun
        $entities = [
            'Xefe Suku',
            'Xefe Aldeia',
            'KPK',
            'Clínica Acesso Justiça',
            'MSSI',
            'OPS',
            'Lia Nain',
            'Familia',
            'DNPCC / DNPKK',
            'Seluk',
        ];
        foreach ($entities as $ent) {
            MasterMediationEntity::firstOrCreate(['name' => $ent]);
        }
    }
}
