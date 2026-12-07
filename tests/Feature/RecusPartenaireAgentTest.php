<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Debiteur;
use App\Models\Dette;
use App\Models\Partenaire;
use App\Models\Recu;
use Tests\TestCase;

/**
 * GET /api/partenaire/me/recus et GET /api/agent/me/recus — versements des
 * débiteurs, vus par le partenaire créancier et par l'agent qui les suit.
 */
class RecusPartenaireAgentTest extends TestCase
{
    /** @var Partenaire */
    protected $partenaire;

    /** @var Partenaire */
    protected $autrePartenaire;

    /** @var Agent */
    protected $agent;

    /** @var Debiteur */
    protected $suivi;

    /** @var Debiteur */
    protected $nonSuivi;

    /** @var Dette */
    protected $dette;

    protected function setUp(): void
    {
        parent::setUp();

        $this->partenaire = $this->creerPartenaire('ZZ Test Banque');
        $this->autrePartenaire = $this->creerPartenaire('ZZ Autre Banque');

        $this->agent = Agent::create([
            'nom' => 'ZZTest', 'prenom' => 'Agent',
            'email' => 'zz-agent-' . uniqid() . '@test.invalid',
            'telephone' => '000', 'password' => bcrypt('motdepasse'),
        ]);

        $this->suivi = $this->creerDebiteur('ZZ Suivi', (string) $this->agent->_id);
        $this->nonSuivi = $this->creerDebiteur('ZZ Non suivi', null);

        $this->dette = Dette::create([
            'intitule' => 'ZZ Test dette',
            'montant_reclame' => 1000000, 'montant_reconnu' => 1000000,
            'debiteur_id' => (string) $this->suivi->_id,
            'partenaire_id' => (string) $this->partenaire->_id,
        ]);
    }

    protected function tearDown(): void
    {
        Recu::whereIn('debiteur_id', [
            (string) $this->suivi->_id,
            (string) $this->nonSuivi->_id,
        ])->delete();

        $this->dette->delete();
        $this->suivi->delete();
        $this->nonSuivi->delete();
        $this->agent->delete();
        $this->partenaire->delete();
        $this->autrePartenaire->delete();

        parent::tearDown();
    }

    /** @test */
    public function le_partenaire_voit_les_versements_sur_ses_creances_seulement()
    {
        // Rattaché par la dette, sans partenaire_id saisi.
        $this->creerRecu($this->suivi, '2026-07-27', 120000, ['dette_id' => (string) $this->dette->_id]);
        // Rattaché directement au partenaire.
        $this->creerRecu($this->nonSuivi, '2026-05-02', 80000, ['partenaire_id' => (string) $this->partenaire->_id]);
        // Versement du même débiteur à un autre créancier : invisible.
        $this->creerRecu($this->suivi, '2026-07-28', 999000, ['partenaire_id' => (string) $this->autrePartenaire->_id]);

        $reponse = $this->getJson('api/partenaire/me/recus', [
            'Authorization' => 'Bearer ' . auth('partenaire')->login($this->partenaire),
        ]);

        $reponse->assertStatus(200);
        $this->assertSame([120000, 80000], array_column($reponse->json(), 'montant'));
        $this->assertSame((string) $this->suivi->_id, $reponse->json()[0]['debiteur_id']);
    }

    /** @test */
    public function l_agent_voit_les_versements_de_ses_debiteurs_seulement()
    {
        $this->creerRecu($this->suivi, '2026-01-10', 50000);
        $this->creerRecu($this->suivi, '2026-07-27', 120000);
        $this->creerRecu($this->nonSuivi, '2026-07-28', 999000);

        $reponse = $this->getJson('api/agent/me/recus', [
            'Authorization' => 'Bearer ' . auth('agent')->login($this->agent),
        ]);

        $reponse->assertStatus(200);
        $this->assertSame(['2026-07-27', '2026-01-10'], array_column($reponse->json(), 'date'));
    }

    /** @test */
    public function un_debiteur_ne_peut_pas_lire_les_versements_d_un_partenaire()
    {
        $this->getJson('api/partenaire/me/recus', [
            'Authorization' => 'Bearer ' . auth('debiteur')->login($this->suivi),
        ])->assertStatus(403);
    }

    protected function creerPartenaire($nom)
    {
        return Partenaire::create([
            'nom' => $nom, 'ville' => 'Douala', 'telephone' => '000',
            'email' => 'zz-partenaire-' . uniqid() . '@test.invalid',
            'password' => bcrypt('motdepasse'),
        ]);
    }

    protected function creerDebiteur($societe, $agentId)
    {
        return Debiteur::create([
            'societe_debitrice' => $societe, 'gerant' => 'Test',
            'ville' => 'Douala', 'localisation' => 'Akwa', 'telephone' => '000',
            'email' => 'zz-' . uniqid() . '@test.invalid',
            'password' => bcrypt('motdepasse'),
            'agent_id' => $agentId,
        ]);
    }

    protected function creerRecu(Debiteur $debiteur, $date, $montant, array $extra = [])
    {
        return Recu::create(array_merge([
            'debiteur_id' => (string) $debiteur->_id,
            'date' => $date,
            'montant' => $montant,
            'mode' => 'Chèque',
        ], $extra));
    }
}
